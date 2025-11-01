<?php
/**
 * Configuração de URLs e Endpoints Externos
 * Centraliza todas as URLs usadas no sistema
 */

require_once __DIR__ . '/EnvironmentConfig.php';

class UrlConfig
{
    private static $instance = null;
    private $config = [];

    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct()
    {
        $this->loadConfiguration();
    }

    private function loadConfiguration()
    {
        $env = EnvironmentConfig::getInstance();

        $this->config = [
            // TMDB Configuration
            'tmdb' => [
                'api_key' => $env->get('TMDB_API_KEY'),
                'base_url' => $env->get('TMDB_BASE_URL', 'https://api.themoviedb.org/3'),
                'image_base_url' => $env->get('TMDB_IMAGE_BASE_URL', 'https://image.tmdb.org/t/p'),
                'endpoints' => [
                    'movie' => $env->get('TMDB_MOVIE_ENDPOINT', '/{type}/{tmdb_id}'),
                    'tv' => $env->get('TMDB_TV_ENDPOINT', '/{type}/{tmdb_id}'),
                    'append_to_response' => $env->get('TMDB_APPEND_TO_RESPONSE', 'images')
                ]
            ],

            // External API Configuration
            'external_apis' => [
                'primary_base_url' => $env->get('PRIMARY_API_BASE_URL', 'https://peliplay.lat/api/api.php'),
                'fallback_base_url' => $env->get('FALLBACK_API_BASE_URL', ''),
                'timeout' => $env->getInt('DEFAULT_API_TIMEOUT', 30)
            ],

            // CDN and Static Resources
            'cdn' => [
                'flags_base_url' => $env->get('FLAGS_BASE_URL', 'https://flagcdn.com'),
                'tailwind_css' => $env->get('TAILWIND_CSS_URL', 'https://cdn.tailwindcss.com'),
                'fontawesome_css' => $env->get('FONTAWESOME_CSS_URL', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css'),
                'google_fonts' => $env->get('GOOGLE_FONTS_URL', 'https://fonts.googleapis.com/css2'),
                'lordicon' => $env->get('LORDICON_JS_URL', 'https://cdn.lordicon.com/lordicon.js')
            ],

            // Streaming Services URLs (for host mappings)
            'streaming_services' => [
                'dood' => $env->get('DOOD_BASE_URL', 'https://dood.to/e/%s'),
                'filemoon' => $env->get('FILEMOON_BASE_URL', 'https://filemoon.to/d/%s'),
                'mixdrop' => $env->get('MIXDROP_BASE_URL', 'https://mixdrop.ag/f/%s'),
                'streamtape' => $env->get('STREAMTAPE_BASE_URL', 'https://stapadblockuser.xyz/e/%s'),
                'streamhg' => $env->get('STREAMHG_BASE_URL', 'https://hglink.to/%s'),
                'earnvids' => $env->get('EARNVIDS_BASE_URL', 'https://movearnpre.com/file/%s'),
                'voe' => $env->get('VOE_BASE_URL', 'https://voe.sx/%s'),
                'netu' => $env->get('NETU_BASE_URL', 'https://waaw.to/f/%s')
            ]
        ];
    }

    /**
     * Obtém uma configuração de URL
     */
    public function get($path, $default = null)
    {
        $keys = explode('.', $path);
        $value = $this->config;

        foreach ($keys as $key) {
            if (isset($value[$key])) {
                $value = $value[$key];
            } else {
                return $default;
            }
        }

        return $value;
    }

    /**
     * Constrói URL completa do TMDB
     */
    public function getTmdbUrl($type, $tmdbId, $appendToResponse = null)
    {
        $baseUrl = $this->get('tmdb.base_url');
        $endpoint = str_replace(
            ['{type}', '{tmdb_id}'],
            [$type, $tmdbId],
            $this->get('tmdb.endpoints.' . $type, $this->get('tmdb.endpoints.movie'))
        );

        $url = $baseUrl . $endpoint . '?api_key=' . $this->get('tmdb.api_key');

        if ($appendToResponse || $this->get('tmdb.endpoints.append_to_response')) {
            $append = $appendToResponse ?: $this->get('tmdb.endpoints.append_to_response');
            $url .= '&append_to_response=' . $append;
        }

        return $url;
    }

    /**
     * Constrói URL de imagem do TMDB
     */
    public function getTmdbImageUrl($imagePath, $size = 'w500')
    {
        if (empty($imagePath)) {
            return '';
        }

        return $this->get('tmdb.image_base_url') . '/' . $size . $imagePath;
    }

    /**
     * Constrói URL de bandeira de país
     */
    public function getFlagUrl($countryCode, $size = 'w40')
    {
        return $this->get('cdn.flags_base_url') . '/' . $size . '/' . strtolower($countryCode) . '.png';
    }

    /**
     * Constrói URL de streaming service
     */
    public function getStreamingUrl($service, $id)
    {
        $pattern = $this->get('streaming_services.' . strtolower($service));
        if ($pattern) {
            return sprintf($pattern, $id);
        }
        return '';
    }

    /**
     * Obtém todas as configurações
     */
    public function getAll()
    {
        return $this->config;
    }
}