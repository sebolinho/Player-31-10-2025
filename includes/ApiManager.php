<?php
/**
 * Gestor de APIs - Refatorado para usar Perfis de Site
 * CINE HAX Play - API Management System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/SettingsManager.php';

class ApiManager {
    private $db;
    private $settingsManager;
    private $siteProfile;
    private $dbAvailable = null;
    
    public function __construct($site_key, $dbConfig = null, $settingsManager = null) {
        // Use dependency injection if provided, otherwise fall back to singletons
        // Don't initialize database connection immediately
        $this->settingsManager = $settingsManager ?: SettingsManager::getInstance();
        $this->settingsManager->loadProfile($site_key);
        $this->siteProfile = $this->settingsManager->getCurrentProfile();
        
        if ($dbConfig) {
            $this->db = $dbConfig->getConnection();
            $this->dbAvailable = true;
        }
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
            $this->dbAvailable = true;
            return true;
        } catch (Exception $e) {
            error_log("Database initialization failed in ApiManager: " . $e->getMessage());
            $this->dbAvailable = false;
            return false;
        }
    }
    
    /**
     * Retorna todas as APIs ativas para o perfil atual, ordenadas por prioridade.
     */
    public function getActiveApis() {
        $allApis = $this->settingsManager->getApiConfigs(true);
        $profileActiveVersions = $this->siteProfile['active_apis'];

        $activeApisForProfile = array_filter($allApis, function($api) use ($profileActiveVersions) {
            return in_array($api['version'], $profileActiveVersions);
        });

        // Re-ordena por prioridade, pois o filtro pode bagunçar
        usort($activeApisForProfile, fn($a, $b) => $a['priority'] <=> $b['priority']);
        
        return $activeApisForProfile;
    }
    
    /**
     * Retorna a configuração de uma API específica pela versão.
     */
    public function getApi($version) {
        return $this->settingsManager->getApiConfigByVersion($version);
    }
    
    /**
     * Constrói a URL completa para uma chamada de API.
     */
    public function buildApiUrl($version, $type, $tmdb_id, $season = null, $episode = null) {
        $api = $this->getApi($version);
        if (!$api) return null;
        
        $endpoint = ($type === 'movie') ? $api['movie_endpoint'] : $api['tv_endpoint'];
        $url = rtrim($api['base_url'], '/') . $endpoint;
        $url = str_replace('{tmdb_id}', $tmdb_id, $url);
        
        if ($type === 'tv') {
            $url = str_replace('{season}', $season, $url);
            $url = str_replace('{episode}', $episode, $url);
        }
        
        return $url;
    }
    
    /**
     * Realiza requisições paralelas a múltiplas APIs simultaneamente.
     * Retorna um array com os resultados de cada API.
     */
    public function fetchFromMultipleApisInParallel($apiVersions, $type, $tmdb_id, $season = null, $episode = null) {
        $debugId = uniqid('PARALLEL_');
        error_log("[$debugId] Iniciando requisições paralelas para " . count($apiVersions) . " APIs: " . implode(', ', $apiVersions));
        
        $multiHandle = curl_multi_init();
        $curlHandles = [];
        $apiConfigs = [];
        $results = [];
        
        // Prepara todas as requisições cURL
        foreach ($apiVersions as $version) {
            $api = $this->getApi($version);
            if (!$api) {
                error_log("[$debugId] API {$version} não encontrada na configuração");
                $results[$version] = ['success' => false, 'error' => "API {$version} não encontrada.", 'debug_id' => $debugId];
                continue;
            }
            
            if (!$api['is_active']) {
                error_log("[$debugId] API {$version} está inativa globalmente");
                $results[$version] = ['success' => false, 'error' => "API {$version} está inativa globalmente.", 'debug_id' => $debugId];
                continue;
            }
            
            $url = $this->buildApiUrl($version, $type, $tmdb_id, $season, $episode);
            error_log("[$debugId] Preparando requisição para API {$version}: $url");
            
            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL => $url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => $api['timeout'],
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_USERAGENT => $api['user_agent'],
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 3,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => false,
                CURLOPT_ENCODING => '',
                CURLOPT_HTTPHEADER => [
                    'Accept: application/json',
                    'Accept-Encoding: gzip, deflate'
                ]
            ]);
            
            curl_multi_add_handle($multiHandle, $ch);
            $curlHandles[$version] = $ch;
            $apiConfigs[$version] = ['api' => $api, 'url' => $url];
        }
        
        // Executa todas as requisições em paralelo
        $startTime = microtime(true);
        $running = null;
        do {
            curl_multi_exec($multiHandle, $running);
            curl_multi_select($multiHandle);
        } while ($running > 0);
        $totalTime = microtime(true) - $startTime;
        
        error_log("[$debugId] Todas as requisições paralelas concluídas em " . round($totalTime, 3) . " segundos");
        
        // Processa os resultados de cada API
        foreach ($curlHandles as $version => $ch) {
            $response = curl_multi_getcontent($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            $curlErrno = curl_errno($ch);
            $transferTime = curl_getinfo($ch, CURLINFO_TOTAL_TIME);
            
            $url = $apiConfigs[$version]['url'];
            $api = $apiConfigs[$version]['api'];
            
            if ($response === false || $curlErrno !== 0) {
                $errorDetails = [
                    'debug_id' => $debugId,
                    'timestamp' => date('Y-m-d H:i:s'),
                    'api_version' => $version,
                    'request_url' => $url,
                    'curl_error' => $curlError,
                    'curl_errno' => $curlErrno,
                    'timeout' => $api['timeout'],
                    'user_agent' => $api['user_agent'],
                    'transfer_time' => $transferTime
                ];
                $detailedError = "[$debugId] Erro de conexão com API {$version} em " . date('d/m H:i') . 
                               "\nURL: {$url}" . 
                               "\nErro cURL: {$curlError} (código: {$curlErrno})" .
                               "\nTimeout: {$api['timeout']}s";
                
                error_log("[$debugId] API {$version} falhou: {$curlError} ({$curlErrno}) após " . round($transferTime, 3) . "s");
                $results[$version] = ['success' => false, 'error' => $detailedError, 'error_details' => $errorDetails, 'debug_id' => $debugId];
                curl_multi_remove_handle($multiHandle, $ch);
                curl_close($ch);
                continue;
            }
            
            if ($httpCode >= 400) {
                $errorDetails = [
                    'debug_id' => $debugId,
                    'timestamp' => date('Y-m-d H:i:s'),
                    'api_version' => $version,
                    'request_url' => $url,
                    'http_code' => $httpCode,
                    'response_size' => strlen($response),
                    'timeout' => $api['timeout'],
                    'user_agent' => $api['user_agent'],
                    'transfer_time' => $transferTime,
                    'request_params' => [
                        'tmdb_id' => $tmdb_id,
                        'type' => $type,
                        'season' => $season,
                        'episode' => $episode
                    ]
                ];
                $detailedError = "[$debugId] API {$version} retornou erro HTTP {$httpCode} em " . date('d/m H:i') . 
                               "\nURL que falhou: {$url}" . 
                               "\nParâmetros: TMDB ID {$tmdb_id}, Tipo: {$type}" .
                               ($type === 'tv' ? ", S{$season}E{$episode}" : "") .
                               "\nTamanho da resposta: " . strlen($response) . " bytes";
                
                error_log("[$debugId] API {$version} retornou HTTP {$httpCode} após " . round($transferTime, 3) . "s");
                $results[$version] = ['success' => false, 'error' => $detailedError, 'error_details' => $errorDetails, 'debug_id' => $debugId];
                curl_multi_remove_handle($multiHandle, $ch);
                curl_close($ch);
                continue;
            }
            
            $data = json_decode($response, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                $errorDetails = [
                    'debug_id' => $debugId,
                    'timestamp' => date('Y-m-d H:i:s'),
                    'api_version' => $version,
                    'request_url' => $url,
                    'json_error' => json_last_error_msg(),
                    'json_error_code' => json_last_error(),
                    'response_preview' => substr($response, 0, 200),
                    'response_size' => strlen($response),
                    'transfer_time' => $transferTime
                ];
                $detailedError = "[$debugId] Resposta inválida da API {$version} em " . date('d/m H:i') . 
                               "\nURL: {$url}" . 
                               "\nErro JSON: " . json_last_error_msg() . 
                               "\nPrimeiros 200 chars da resposta: " . substr($response, 0, 200);
                
                error_log("[$debugId] API {$version} resposta JSON inválida: " . json_last_error_msg());
                $results[$version] = ['success' => false, 'error' => $detailedError, 'error_details' => $errorDetails, 'debug_id' => $debugId];
                curl_multi_remove_handle($multiHandle, $ch);
                curl_close($ch);
                continue;
            }
            
            if (empty($data)) {
                $errorDetails = [
                    'debug_id' => $debugId,
                    'timestamp' => date('Y-m-d H:i:s'),
                    'api_version' => $version,
                    'request_url' => $url,
                    'response_size' => strlen($response),
                    'response_content' => $response,
                    'transfer_time' => $transferTime
                ];
                $detailedError = "[$debugId] Resposta vazia da API {$version} em " . date('d/m H:i') . 
                               "\nURL: {$url}" . 
                               "\nTamanho da resposta: " . strlen($response) . " bytes" .
                               "\nConteúdo: " . ($response ?: '(vazio)');
                
                error_log("[$debugId] API {$version} retornou dados vazios");
                $results[$version] = ['success' => false, 'error' => $detailedError, 'error_details' => $errorDetails, 'debug_id' => $debugId];
                curl_multi_remove_handle($multiHandle, $ch);
                curl_close($ch);
                continue;
            }
            
            error_log("[$debugId] API {$version} respondeu com sucesso, " . strlen($response) . " bytes, HTTP {$httpCode}, tempo: " . round($transferTime, 3) . "s");
            $results[$version] = [
                'success' => true, 
                'data' => $data, 
                'version' => $version, 
                'url' => $url, 
                'debug_id' => $debugId, 
                'response_details' => [
                    'timestamp' => date('Y-m-d H:i:s'),
                    'response_size' => strlen($response),
                    'http_code' => $httpCode,
                    'transfer_time' => round($transferTime, 3)
                ]
            ];
            
            curl_multi_remove_handle($multiHandle, $ch);
            curl_close($ch);
        }
        
        curl_multi_close($multiHandle);
        
        $successCount = count(array_filter($results, fn($r) => $r['success']));
        error_log("[$debugId] Processamento paralelo concluído: {$successCount} de " . count($results) . " APIs bem-sucedidas");
        
        return $results;
    }
    
    /**
     * Realiza uma requisição a uma API específica.
     */
    public function fetchFromApi($version, $type, $tmdb_id, $season = null, $episode = null) {
        $debugId = uniqid('API_');
        $api = $this->getApi($version);
        if (!$api) {
            error_log("[$debugId] API {$version} não encontrada na configuração");
            return ['success' => false, 'error' => "API {$version} não encontrada.", 'debug_id' => $debugId];
        }
        
        if (!$api['is_active']) {
            error_log("[$debugId] API {$version} está inativa globalmente");
            return ['success' => false, 'error' => "API {$version} está inativa globalmente.", 'debug_id' => $debugId];
        }
        
        $url = $this->buildApiUrl($version, $type, $tmdb_id, $season, $episode);
        error_log("[$debugId] Requisitando API {$version}: $url");
        
        // Use cURL instead of file_get_contents for better error handling
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $api['timeout'],
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_USERAGENT => $api['user_agent'],
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_ENCODING => '', // Enable compression
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
                'Accept-Encoding: gzip, deflate'
            ]
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        $curlErrno = curl_errno($ch);
        curl_close($ch);
        
        if ($response === false || $curlErrno !== 0) {
            $errorDetails = [
                'debug_id' => $debugId,
                'timestamp' => date('Y-m-d H:i:s'),
                'api_version' => $version,
                'request_url' => $url,
                'curl_error' => $curlError,
                'curl_errno' => $curlErrno,
                'timeout' => $api['timeout'],
                'user_agent' => $api['user_agent']
            ];
            $detailedError = "[$debugId] Erro de conexão com API {$version} em " . date('d/m H:i') . 
                           "\nURL: {$url}" . 
                           "\nErro cURL: {$curlError} (código: {$curlErrno})" .
                           "\nTimeout: {$api['timeout']}s";
            
            error_log("[$debugId] Erro de conexão com API {$version}: {$curlError} ({$curlErrno})");
            return ['success' => false, 'error' => $detailedError, 'error_details' => $errorDetails, 'debug_id' => $debugId];
        }
        
        if ($httpCode >= 400) {
            $errorDetails = [
                'debug_id' => $debugId,
                'timestamp' => date('Y-m-d H:i:s'),
                'api_version' => $version,
                'request_url' => $url,
                'http_code' => $httpCode,
                'response_size' => strlen($response),
                'timeout' => $api['timeout'],
                'user_agent' => $api['user_agent'],
                'request_params' => [
                    'tmdb_id' => $tmdb_id,
                    'type' => $type,
                    'season' => $season,
                    'episode' => $episode
                ]
            ];
            $detailedError = "[$debugId] API {$version} retornou erro HTTP {$httpCode} em " . date('d/m H:i') . 
                           "\nURL que falhou: {$url}" . 
                           "\nParâmetros: TMDB ID {$tmdb_id}, Tipo: {$type}" .
                           ($type === 'tv' ? ", S{$season}E{$episode}" : "") .
                           "\nTamanho da resposta: " . strlen($response) . " bytes";
            
            error_log("[$debugId] API {$version} retornou HTTP {$httpCode}, resposta: " . substr($response, 0, 200));
            return ['success' => false, 'error' => $detailedError, 'error_details' => $errorDetails, 'debug_id' => $debugId];
        }
        
        $data = json_decode($response, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            $errorDetails = [
                'debug_id' => $debugId,
                'timestamp' => date('Y-m-d H:i:s'),
                'api_version' => $version,
                'request_url' => $url,
                'json_error' => json_last_error_msg(),
                'json_error_code' => json_last_error(),
                'response_preview' => substr($response, 0, 200),
                'response_size' => strlen($response)
            ];
            $detailedError = "[$debugId] Resposta inválida da API {$version} em " . date('d/m H:i') . 
                           "\nURL: {$url}" . 
                           "\nErro JSON: " . json_last_error_msg() . 
                           "\nPrimeiros 200 chars da resposta: " . substr($response, 0, 200);
            
            error_log("[$debugId] API {$version} resposta JSON inválida: " . json_last_error_msg());
            return ['success' => false, 'error' => $detailedError, 'error_details' => $errorDetails, 'debug_id' => $debugId];
        }
        
        if (empty($data)) {
            $errorDetails = [
                'debug_id' => $debugId,
                'timestamp' => date('Y-m-d H:i:s'),
                'api_version' => $version,
                'request_url' => $url,
                'response_size' => strlen($response),
                'response_content' => $response
            ];
            $detailedError = "[$debugId] Resposta vazia da API {$version} em " . date('d/m H:i') . 
                           "\nURL: {$url}" . 
                           "\nTamanho da resposta: " . strlen($response) . " bytes" .
                           "\nConteúdo: " . ($response ?: '(vazio)');
            
            error_log("[$debugId] API {$version} retornou dados vazios");
            return ['success' => false, 'error' => $detailedError, 'error_details' => $errorDetails, 'debug_id' => $debugId];
        }
        
        error_log("[$debugId] API {$version} respondeu com sucesso, " . strlen($response) . " bytes, HTTP {$httpCode}");
        return ['success' => true, 'data' => $data, 'version' => $version, 'url' => $url, 'debug_id' => $debugId, 'response_details' => [
            'timestamp' => date('Y-m-d H:i:s'),
            'response_size' => strlen($response),
            'http_code' => $httpCode
        ]];
    }
    
    // Funções de CRUD (não precisam de site_key pois são globais)
    public function addApi($data) {
        if (!$this->initializeDatabase()) {
            throw new Exception("Database connection not available");
        }
        $stmt = $this->db->prepare("INSERT INTO tb_api_config (version, name, base_url, movie_endpoint, tv_endpoint, priority, timeout, response_parser_profile, theme_color, theme_text) VALUES (:version, :name, :base_url, :movie_endpoint, :tv_endpoint, :priority, :timeout, :parser_profile, :theme_color, :theme_text)");
        return $stmt->execute([
            ':version' => $data['version'], ':name' => $data['name'], ':base_url' => $data['base_url'],
            ':movie_endpoint' => $data['movie_endpoint'], ':tv_endpoint' => $data['tv_endpoint'],
            ':priority' => (int)$data['priority'], ':timeout' => (int)$data['timeout'],
            ':parser_profile' => $data['response_parser_profile'],
            ':theme_color' => $data['theme_color'], ':theme_text' => $data['theme_text']
        ]);
    }
    
    public function updateApi($id, $data) {
        if (!$this->initializeDatabase()) {
            throw new Exception("Database connection not available");
        }
        $stmt = $this->db->prepare("UPDATE tb_api_config SET name = :name, base_url = :base_url, movie_endpoint = :movie_endpoint, tv_endpoint = :tv_endpoint, priority = :priority, timeout = :timeout, response_parser_profile = :parser_profile, theme_color = :theme_color, theme_text = :theme_text WHERE id = :id");
        return $stmt->execute([
            ':name' => $data['name'], ':base_url' => $data['base_url'], ':movie_endpoint' => $data['movie_endpoint'],
            ':tv_endpoint' => $data['tv_endpoint'], ':priority' => (int)$data['priority'], ':timeout' => (int)$data['timeout'],
            ':parser_profile' => $data['response_parser_profile'], ':theme_color' => $data['theme_color'],
            ':theme_text' => $data['theme_text'], ':id' => $id
        ]);
    }
    
    public function deleteApi($id) {
        if (!$this->initializeDatabase()) {
            throw new Exception("Database connection not available");
        }
        $stmt = $this->db->prepare("DELETE FROM tb_api_config WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function toggleApi($id) {
        if (!$this->initializeDatabase()) {
            throw new Exception("Database connection not available");
        }
        $stmt = $this->db->prepare("UPDATE tb_api_config SET is_active = NOT is_active WHERE id = ?");
        return $stmt->execute([$id]);
    }
}

