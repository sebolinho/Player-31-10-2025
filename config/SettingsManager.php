<?php
/**
 * Gerenciador de Configurações Centralizado e Dinâmico com suporte a Perfis de Site
 * Carrega e gerencia todas as configurações do sistema a partir do banco de dados.
 */

require_once __DIR__ . '/database.php';

class SettingsManager {
    private static $instance = null;
    private $db;
    private $dbAvailable = null;

    // Cache de configurações globais
    private $apiConfigs = [];
    private $hostMappings = [];
    private $hostMappingsDetailed = []; // Full host mapping details including is_gdplayer_compatible
    private $scoringRules = [];
    private $generalSettings = [];
    private $allPlayerTexts = [];
    private $gdplayerHosts = [];

    // Configurações do perfil ativo
    private $currentProfile = null;
    private $playerTexts = [];

    private function __construct() {
        // Don't initialize database connection immediately
        // Use lazy loading to handle cases where DB is not available
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Check if database is available and initialize connection if needed
     * 
     * @return bool
     */
    private function initializeDatabase() {
        if ($this->dbAvailable !== null) {
            return $this->dbAvailable;
        }
        
        try {
            if (!$this->db) {
                $this->db = DatabaseConfig::getInstance()->getConnection();
            }
            $this->loadAllSettings();
            $this->dbAvailable = true;
            return true;
        } catch (Exception $e) {
            error_log("Database initialization failed in SettingsManager: " . $e->getMessage());
            $this->dbAvailable = false;
            return false;
        }
    }

    public function loadAllSettings() {
        $this->loadApiConfigs();
        $this->loadHostMappings();
        $this->loadScoringRules();
        $this->loadGeneralSettings();
        $this->loadAllPlayerTexts();
    }
    
    public function loadProfile($profile_key) {
        if (!$this->initializeDatabase()) {
            // If database is not available, use default profile
            $this->currentProfile = $this->getDefaultProfile($profile_key);
            return;
        }
        
        $stmt = $this->db->prepare("SELECT * FROM tb_site_profiles WHERE profile_key = ?");
        $stmt->execute([$profile_key]);
        $profile = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$profile) {
            // Se o perfil não existe, carrega um perfil padrão para evitar erros
            $this->currentProfile = $this->getDefaultProfile($profile_key);
        } else {
            // Decodifica os campos JSON
            $profile['active_apis'] = json_decode($profile['active_apis'] ?? '[]', true);
            $profile['active_languages'] = json_decode($profile['active_languages'] ?? '[]', true);
            $profile['multi_api_enabled'] = (bool)($profile['multi_api_enabled'] ?? false);
            $profile['multi_api_versions'] = json_decode($profile['multi_api_versions'] ?? '[]', true);
            $this->currentProfile = $profile;
        }
        
        // Carrega os textos do player para o idioma do perfil
        $this->playerTexts = $this->allPlayerTexts[$this->currentProfile['text_language']] ?? $this->getDefaultPlayerTexts();
    }

    private function loadApiConfigs() {
        $stmt = $this->db->query("SELECT * FROM tb_api_config ORDER BY priority ASC, version ASC");
        $this->apiConfigs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function loadHostMappings() {
        $stmt = $this->db->query("SELECT * FROM tb_host_mappings");
        $mappings = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $this->hostMappings = [];
        $this->hostMappingsDetailed = [];
        $gdplayerHosts = [];
        foreach ($mappings as $map) {
            $this->hostMappings[$map['api_host_key']] = $map['gdplayer_host'];
            $this->hostMappingsDetailed[$map['api_host_key']] = [
                'gdplayer_host' => $map['gdplayer_host'],
                'is_gdplayer_compatible' => (bool)$map['is_gdplayer_compatible'],
                'url_pattern' => $map['url_pattern']
            ];
            if ($map['is_gdplayer_compatible']) {
                $gdplayerHosts[] = $map['gdplayer_host'];
            }
        }
        $this->gdplayerHosts = array_unique($gdplayerHosts);
    }

    private function loadScoringRules() {
        $stmt = $this->db->query("SELECT rule_type, rule_key, score FROM tb_scoring_rules");
        $rules = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $this->scoringRules = [];
        foreach ($rules as $rule) {
            $this->scoringRules[$rule['rule_type']][$rule['rule_key']] = (int)$rule['score'];
        }
    }

    private function loadGeneralSettings() {
        $stmt = $this->db->query("SELECT setting_key, setting_value FROM tb_general_settings");
        $this->generalSettings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    }
    
    private function loadAllPlayerTexts() {
        $stmt = $this->db->query("SELECT text_key, text_value, language_code FROM tb_player_texts");
        $textsByLang = [];
        foreach($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $textsByLang[$row['language_code']][$row['text_key']] = $row['text_value'];
        }
        $this->allPlayerTexts = $textsByLang;
    }

    // --- MÉTODOS PÚBLICOS DE ACESSO ---

    // Acessa configurações do PERFIL ATIVO
    public function getCurrentProfile() { return $this->currentProfile; }
    public function getPlayerTexts() { return $this->playerTexts; }
    public function getTmdbLanguage() { return $this->currentProfile['tmdb_language'] ?? 'pt-BR'; }

    // Acessa configurações GLOBAIS
    public function getApiConfigs($onlyActive = false) {
        // Ensure database is initialized before returning API configs
        if (empty($this->apiConfigs)) {
            $this->initializeDatabase();
        }
        
        if ($onlyActive) {
            return array_filter($this->apiConfigs, fn($api) => $api['is_active'] == 1);
        }
        return $this->apiConfigs;
    }

    public function getApiConfigByVersion($version) {
        // Ensure database is initialized
        if (empty($this->apiConfigs)) {
            $this->initializeDatabase();
        }
        
        foreach($this->apiConfigs as $api) {
            if ($api['version'] === $version) {
                return $api;
            }
        }
        return null;
    }

    public function getHostMappings() {
        // Ensure database is initialized
        if (empty($this->hostMappings)) {
            $this->initializeDatabase();
        }
        return $this->hostMappings;
    }
    
    public function getHostMappingsDetailed() {
        // Ensure database is initialized
        if (empty($this->hostMappingsDetailed)) {
            $this->initializeDatabase();
        }
        return $this->hostMappingsDetailed;
    }
    
    public function isHostGdplayerCompatible($hostKey) {
        // Ensure database is initialized
        if (empty($this->hostMappingsDetailed)) {
            $this->initializeDatabase();
        }
        return isset($this->hostMappingsDetailed[$hostKey]) && $this->hostMappingsDetailed[$hostKey]['is_gdplayer_compatible'];
    }
    
    public function getGdplayerHosts() {
        // Ensure database is initialized
        if (empty($this->gdplayerHosts)) {
            $this->initializeDatabase();
        }
        return $this->gdplayerHosts;
    }
    public function getScoringRules() {
        // Ensure database is initialized
        if (empty($this->scoringRules)) {
            $this->initializeDatabase();
        }
        return $this->scoringRules;
    }
    public function getScore($type, $key, $default = 0) {
        // Ensure database is initialized
        if (empty($this->scoringRules)) {
            $this->initializeDatabase();
        }
        return $this->scoringRules[$type][$key] ?? $default;
    }
    public function getSetting($key, $default = null) { 
        // If database is not available, return fallback default values for critical settings
        if (!$this->initializeDatabase()) {
            return $this->getFallbackSetting($key, $default);
        }
        return $this->generalSettings[$key] ?? $default; 
    }

    /**
     * Set a general setting value
     * 
     * @param string $key
     * @param mixed $value
     * @return bool
     */
    public function setSetting($key, $value) {
        try {
            if (!$this->initializeDatabase()) {
                error_log("Cannot set setting '{$key}': Database not available");
                return false;
            }
            
            $stmt = $this->db->prepare("INSERT INTO tb_general_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
            $result = $stmt->execute([$key, $value]);
            
            if ($result) {
                // Update the cached value
                $this->generalSettings[$key] = $value;
                return true;
            }
            
            return false;
        } catch (Exception $e) {
            error_log("Error setting '{$key}': " . $e->getMessage());
            return false;
        }
    }
    /**
     * Get fallback settings when database is not available
     * 
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    private function getFallbackSetting($key, $default = null) {
        $fallbackSettings = [
            'default_site_profile' => 'default',
            'maintenance_mode_enabled' => false,
            'maintenance_mode_message' => 'System is under maintenance. Please try again later.',
            'trusted_hosts' => json_encode([
                'servidor_premium',
                'firevideoplayer', 
                'superflix',
                'llanfairpwllgwyngyll.com'
            ]),
            'streaming_url_patterns' => json_encode([
                '/\/video\/[a-f0-9]{32}/',
                '/\/e\/[a-zA-Z0-9]+/',
                '/\/d\/[a-zA-Z0-9]+/',
                '/\/f\/[a-zA-Z0-9]+/',
            ]),
            'trusted_api_versions' => json_encode(['v5', 'v1']),
            'bypass_validation_for_trusted_apis' => 1,
        ];
        
        return $fallbackSettings[$key] ?? $default;
    }

    public function getAllGeneralSettings() { return $this->generalSettings; }
    public function getAllPlayerTextsByLanguage() { return $this->allPlayerTexts; }
    
    public function getDefaultPlayerTexts() {
        return $this->allPlayerTexts['pt-BR'] ?? (reset($this->allPlayerTexts) ?: []);
    }

    /**
     * Override the player texts language (useful for URL parameter support)
     */
    public function setPlayerTextsLanguage($language_code) {
        if (isset($this->allPlayerTexts[$language_code])) {
            $this->playerTexts = $this->allPlayerTexts[$language_code];
            return true;
        }
        return false;
    }

    /**
     * Get available text languages
     */
    public function getAvailableTextLanguages() {
        return array_keys($this->allPlayerTexts);
    }

    /**
     * Get trusted hosts for link validation bypass
     * 
     * @return array
     */
    public function getTrustedHosts() {
        $trustedHostsJson = $this->getSetting('trusted_hosts', '[]');
        return json_decode($trustedHostsJson, true) ?: [];
    }

    /**
     * Get streaming URL patterns for validation
     * 
     * @return array
     */
    public function getStreamingUrlPatterns() {
        $patternsJson = $this->getSetting('streaming_url_patterns', '[]');
        return json_decode($patternsJson, true) ?: [];
    }

    /**
     * Get trusted API versions that should bypass validation
     * 
     * @return array
     */
    public function getTrustedApiVersions() {
        $versionsJson = $this->getSetting('trusted_api_versions', '[]');
        return json_decode($versionsJson, true) ?: [];
    }

    /**
     * Check if validation bypass is enabled for trusted APIs
     * 
     * @return bool
     */
    public function shouldBypassValidationForTrustedApis() {
        return (bool)$this->getSetting('bypass_validation_for_trusted_apis', 1);
    }

    private function getDefaultProfile($key = 'default') {
        return [
            'profile_key' => $key, 'profile_name' => 'Perfil Padrão (Fallback)',
            'active_apis' => array_column($this->getApiConfigs(true), 'version'),
            'active_languages' => ['portugues', 'latino', 'español', 'subtitulado'],
            'tmdb_language' => 'pt-BR', 'text_language' => 'pt-BR',
            'multi_api_enabled' => false, 'multi_api_versions' => []
        ];
    }
}

