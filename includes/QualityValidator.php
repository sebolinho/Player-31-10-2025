<?php
/**
 * Validador de Qualidade e Mapeador de Hosts - Dinâmico e Robusto
 * CINE HAX Play - Carrega configurações do SettingsManager
 */
require_once __DIR__ . '/../config/SettingsManager.php';

class QualityValidator {
    private $settingsManager;
    private $gdPlayerHosts;
    private $hostMapping;
    private $hostSuffixes = ['scr', 'src', 'hd', 'cam', 'sd', 'pro', 'new', 'alt', 'backup', 'mirror', 'v2', 'v3'];

    public function __construct() {
        $this->settingsManager = SettingsManager::getInstance();
        $this->gdPlayerHosts = $this->settingsManager->getGdplayerHosts();
        $this->hostMapping = $this->settingsManager->getHostMappings();
        
        // Verify we have the essential configurations
        if (empty($this->hostMapping) || empty($this->gdPlayerHosts)) {
            error_log("QualityValidator: Warning - Empty host mapping or GDPlayer hosts from database. Please check your Setup.php configuration.");
        }
    }
    
    /**
     * Extrai e formata os idiomas e servidores de uma resposta de API, usando um perfil de parser dinâmico.
     */
    public function extractLanguagesFromApiData($apiData, $apiVersion) {
        $apiConfig = $this->settingsManager->getApiConfigByVersion($apiVersion);
        
        // Se houver um perfil de parser definido, use-o
        if ($apiConfig && !empty($apiConfig['response_parser_profile'])) {
            $profile = json_decode($apiConfig['response_parser_profile'], true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $languages = $this->parseDataWithProfile($apiData, $profile);
                
                // Handle special case for coming soon return
                if ($languages === 'COMING_SOON') {
                    return 'COMING_SOON';
                }
                
                return $this->normalizeLanguages($languages);
            } else {
                error_log("Erro no JSON do perfil da API $apiVersion. Usando detecção automática.");
            }
        }
        
        // Fallback para detecção automática se não houver perfil ou se o perfil for inválido
        return $this->detectAndNormalize($apiData);
    }
    
    /**
     * Mapeia um host da API para o nome de host do GDPlayer.
     */
    public function mapHostForGDPlayer($hostKey) {
        $cleanHost = $this->removeHostSuffixes(strtolower(trim($hostKey)));
        
        if (isset($this->hostMapping[$cleanHost])) return $this->hostMapping[$cleanHost];
        if (isset($this->hostMapping[$hostKey])) return $this->hostMapping[$hostKey];

        foreach ($this->hostMapping as $apiKey => $gdplayerHost) {
            if (strpos($cleanHost, $apiKey) !== false) return $gdplayerHost;
        }
        
        return $cleanHost;
    }

    /**
     * Verifica se um host é compatível com o GDPlayer.
     */
    public function isGDPlayerCompatible($host) {
        return in_array(strtolower($host), $this->gdPlayerHosts);
    }

    /**
     * Extrai o ID do conteúdo da URL do host.
     * Para hosts como 'direct' e 'acteia', retorna a URL completa.
     */
    public function extractHostId($url, $host) {
        // Hosts que devem armazenar a URL completa ao invés de apenas o ID
        $fullUrlHosts = ['firevideoplayer', 'direct', 'acteia'];
        
        if (in_array(strtolower($host), $fullUrlHosts)) {
            return $url;
        }

        // Para outros hosts, tenta extrair apenas o ID
        $patterns = [
            '/\/e\/([^\/\?\&]+)/', '/\/d\/([^\/\?\&]+)/', '/\/f\/([^\/\?\&]+)/',
            '/\/v\/([^\/\?\&]+)/', '/\/w\/([^\/\?\&]+)/', '/\/file\/([^\/\?\&]+)/',
            '/embed\.php\?id=([^\&]+)/', '/watch\?v=([^\&]+)/',
            '/([a-zA-Z0-9_-]{8,})$/'
        ];
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $url, $matches)) return $matches[1];
        }
        return basename(parse_url($url, PHP_URL_PATH));
    }

    private function parseDataWithProfile($apiData, $profile) {
        switch ($profile['type'] ?? 'unknown') {
            case 'simple_map':
                return $this->getValueFromPath($apiData, $profile['path'] ?? '');
            case 'array_map':
                $languages = [];
                $dataArray = $this->getValueFromPath($apiData, $profile['path'] ?? '');
                if (!is_array($dataArray)) return [];
                foreach ($dataArray as $item) {
                    $lang = $this->normalizeLanguageCode($item[$profile['lang_key']] ?? 'unknown');
                    $servers = $item[$profile['servers_key']] ?? [];
                    if (!isset($languages[$lang])) $languages[$lang] = [];
                    foreach ($servers as $server_item) {
                        $name = $server_item[$profile['server_name_key']] ?? null;
                        $url = $server_item[$profile['server_url_key']] ?? null;
                        if ($name && $url) $languages[$lang][$name] = $url;
                    }
                }
                return $languages;
            case 'nested_map':
                $data = $this->getValueFromPath($apiData, $profile['path'] ?? '');
                if (!is_array($data)) return [];
                
                // Handle v3 API format: data.sources.{language}.{provider}.original_url
                $languages = [];
                foreach ($data as $lang => $providers) {
                    if (is_array($providers)) {
                        $normalizedLang = $this->normalizeLanguageCode($lang);
                        $languages[$normalizedLang] = [];
                        
                        foreach ($providers as $providerKey => $providerData) {
                            if (is_array($providerData) && isset($providerData['original_url'])) {
                                $languages[$normalizedLang][$providerKey] = $providerData['original_url'];
                            }
                        }
                    }
                }
                return $languages;
            case 'error_handler':
                // Special handler for v2 API that should show "coming soon" on errors
                if (isset($apiData['error']) && isset($profile['coming_soon_on_error']) && $profile['coming_soon_on_error']) {
                    return 'COMING_SOON';
                }
                return [];
            default:
                return [];
        }
    }

    private function getValueFromPath($data, $path) {
        if (empty($path)) return $data;
        $keys = explode('.', $path);
        foreach ($keys as $key) {
            if (!is_array($data) || !isset($data[$key])) return null;
            $data = $data[$key];
        }
        return $data;
    }

    private function detectAndNormalize($apiData) {
        $languages = [];
        if (isset($apiData['languages']) && is_array($apiData['languages'])) {
            $languages = $apiData['languages'];
        } elseif (isset($apiData['data']['sources']) && is_array($apiData['data']['sources'])) {
            $languages = $apiData['data']['sources'];
        } elseif (isset($apiData['embeds']) && is_array($apiData['embeds'])) { // New V2 format
            $languages = $apiData['embeds'];
        } elseif (isset($apiData[0]['video_language']) && isset($apiData[0]['sortedEmbeds'])) { // Old V2 format
            foreach ($apiData as $item) {
                $lang = $this->normalizeLanguageCode($item['video_language']);
                if (!isset($languages[$lang])) $languages[$lang] = [];
                foreach($item['sortedEmbeds'] as $embed) {
                    if (isset($embed['server']) && isset($embed['link'])) {
                        $languages[$lang][$embed['server']] = $embed['link'];
                    }
                }
            }
        } elseif (is_array($apiData)) {
            foreach ($apiData as $key => $value) {
                if (is_array($value) && !is_numeric($key) && $key[0] !== '_') {
                     $languages[$key] = $value;
                }
            }
        }
        return $this->normalizeLanguages($languages);
    }
    
    private function normalizeLanguages($languages) {
        if (!is_array($languages)) return [];
        $normalized = [];
        foreach ($languages as $lang => $servers) {
             // Ignora chaves que começam com _ (como _debug)
            if (is_string($lang) && $lang[0] === '_') {
                continue;
            }
            if (is_array($servers)) {
                 $normalized[$this->normalizeLanguageCode($lang)] = $servers;
            }
        }
        return $normalized;
    }

    public function normalizeLanguageCode($code) {
        $code = strtolower(trim($code));
        $map = [
            'lat' => 'latino', 'latin' => 'latino', 'latino' => 'latino',
            'esp' => 'español', 'espanol' => 'español', 'castellano' => 'español', 'es' => 'español', 'español' => 'español',
            'sub' => 'subtitulado', 'subs' => 'subtitulado', 'subtitulados' => 'subtitulado', 'subtitulado' => 'subtitulado',
            'en' => 'ingles', 'eng' => 'ingles', 'english' => 'ingles', 'ingles' => 'ingles',
            'pt' => 'portugues', 'por' => 'portugues', 'portuguese' => 'portugues', 'portugues' => 'portugues', 'português' => 'portugues',
            'jap' => 'japones', 'japanese' => 'japones', 'japones' => 'japones'
        ];
        return $map[$code] ?? $code;
    }

    private function removeHostSuffixes($hostKey) {
        $cleanHost = strtolower(trim($hostKey));
        foreach ($this->hostSuffixes as $suffix) {
            if (str_ends_with($cleanHost, $suffix)) {
                return rtrim(substr($cleanHost, 0, -strlen($suffix)), '-_. ');
            }
        }
        return $cleanHost;
    }
}

