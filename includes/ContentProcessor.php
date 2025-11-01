<?php
/**
 * Processador de Conteúdo - Lógica de Agregação com Perfis de Site
 * CINE HAX Play - Content Processing System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/ApiManager.php';
require_once __DIR__ . '/QualityValidator.php';
require_once __DIR__ . '/DatabaseOperations.php';
require_once __DIR__ . '/LinkValidator.php';
require_once __DIR__ . '/QualityScoreSystem.php';
require_once __DIR__ . '/../config/SettingsManager.php';

class ContentProcessor {
    private $apiManager;
    private $qualityValidator;
    private $dbOps;
    private $linkValidator;
    private $settingsManager;
    private $siteProfile;
    private $qualityScoreSystem;

    public function __construct($site_key, $apiManager = null, $settingsManager = null, $dbConfig = null) {
        // Use dependency injection if provided, otherwise fall back to direct instantiation
        $this->settingsManager = $settingsManager ?: SettingsManager::getInstance();
        $this->settingsManager->loadProfile($site_key);
        $this->siteProfile = $this->settingsManager->getCurrentProfile();

        $this->apiManager = $apiManager ?: new ApiManager($site_key);
        $this->qualityValidator = new QualityValidator();
        $this->dbOps = new DatabaseOperations();
        $this->linkValidator = new LinkValidator();
        $this->qualityScoreSystem = new QualityScoreSystem();
    }
    
    /**
     * Fluxo principal com agregação, fallback e priorização de idioma.
     */
    public function processContent($tmdbId, $type, $season = null, $episode = null, $preferredLanguages = []) {
        $debugId = uniqid('DEBUG_');
        error_log("[$debugId] INICIANDO processamento para o site '{$this->siteProfile['profile_key']}' - TMDB ID: $tmdbId");
        error_log("[$debugId] Parâmetros: type=$type, season=$season, episode=$episode, preferredLanguages=" . json_encode($preferredLanguages));
        error_log("[$debugId] Perfil ativo: " . json_encode($this->siteProfile));

        // Log content processing start
        $this->logAnalytics('content_processing_start', $tmdbId, $type, $season, $episode, null, null);

        $existingContent = $this->dbOps->checkExistingContent($tmdbId, $type, $season, $episode);
        error_log("[$debugId] Conteúdo existente encontrado: " . count($existingContent) . " registros");
        
        $finalLanguages = [];

        // Adiciona conteúdo existente à lista final para não ser sobrescrito por APIs de menor prioridade
        foreach($existingContent as $item) {
            // Apenas adiciona se o idioma estiver ativo no perfil do site
            if (in_array($item['language'], $this->siteProfile['active_languages'])) {
                $finalLanguages[$item['language']] = $item;
                error_log("[$debugId] Conteúdo existente adicionado: idioma='{$item['language']}', embed_url='{$item['embed_url']}'");
            } else {
                error_log("[$debugId] Conteúdo existente ignorado: idioma='{$item['language']}' não está ativo no perfil");
            }
        }

        // Check if multi-API is enabled for this profile
        if ($this->siteProfile['multi_api_enabled'] && !empty($this->siteProfile['multi_api_versions'])) {
            error_log("[$debugId] Multi-API ativado com APIs: " . implode(', ', $this->siteProfile['multi_api_versions']));
            return $this->processMultiApiContent($debugId, $tmdbId, $type, $season, $episode, $preferredLanguages, $finalLanguages);
        } else {
            error_log("[$debugId] Modo single-API (tradicional)");
            return $this->processSingleApiContent($debugId, $tmdbId, $type, $season, $episode, $preferredLanguages, $finalLanguages);
        }
    }

    /**
     * Processa conteúdo de múltiplas APIs simultaneamente e ordena por qualidade
     */
    private function processMultiApiContent($debugId, $tmdbId, $type, $season, $episode, $preferredLanguages, $finalLanguages) {
        $multiApiContent = [];
        $allApiData = [];

        // Get only the APIs specified for multi-API
        $multiApis = array_filter($this->apiManager->getActiveApis(), function($api) {
            return in_array($api['version'], $this->siteProfile['multi_api_versions']);
        });

        error_log("[$debugId] Coletando dados de " . count($multiApis) . " APIs para multi-API");

        // Collect data from all specified APIs
        foreach ($multiApis as $api) {
            error_log("[$debugId] --- Coletando dados da API: {$api['version']}");
            
            $result = $this->apiManager->fetchFromApi($api['version'], $type, $tmdbId, $season, $episode);
            if (!$result['success']) {
                $errorMessage = $result['error'] ?? 'Erro desconhecido';
                error_log("[$debugId] API {$api['version']} falhou: " . $errorMessage);
                $this->logAnalytics('api_request_failed', $tmdbId, $type, $season, $episode, $api['version'], null, false, $errorMessage, $result['error_details'] ?? []);
                continue;
            }

            error_log("[$debugId] API {$api['version']} respondeu com sucesso");
            $this->logAnalytics('api_request_success', $tmdbId, $type, $season, $episode, $api['version'], null);

            $apiLanguages = $this->qualityValidator->extractLanguagesFromApiData($result['data'], $api['version']);
            
            // Handle special case for "coming soon" content (especially for v2 API)
            if ($apiLanguages === 'COMING_SOON') {
                error_log("[$debugId] API {$api['version']} indicou conteúdo 'em breve' no modo multi-API");
                $this->logAnalytics('api_coming_soon', $tmdbId, $type, $season, $episode, $api['version'], null);
                
                // Return a special response indicating content is coming soon
                return [
                    'success' => false, 
                    'error' => 'Conteúdo em breve! Este título estará disponível em breve.',
                    'coming_soon' => true,
                    'debug_id' => $debugId,
                    'search_details' => [
                        'debug_id' => $debugId,
                        'tmdb_id' => $tmdbId,
                        'content_type' => $type,
                        'season' => $season,
                        'episode' => $episode,
                        'api_indicated_coming_soon' => $api['version'],
                        'timestamp' => date('Y-m-d H:i:s')
                    ]
                ];
            }
            
            if (empty($apiLanguages)) {
                error_log("[$debugId] Nenhum idioma válido encontrado na API {$api['version']}.");
                continue;
            }

            error_log("[$debugId] API {$api['version']} extraiu idiomas: " . implode(', ', array_keys($apiLanguages)));
            $allApiData[$api['version']] = $apiLanguages;
        }

        if (empty($allApiData)) {
            error_log("[$debugId] Nenhuma API retornou dados válidos no modo multi-API");
            return ['success' => false, 'error' => 'Nenhuma API retornou dados válidos', 'no_content_found' => true, 'debug_id' => $debugId];
        }

        // Use QualityScoreSystem to evaluate and rank all content
        $scoredContent = $this->qualityScoreSystem->evaluateMultiApiContent($allApiData, $preferredLanguages);
        error_log("[$debugId] Conteúdo ranqueado por qualidade: " . count($scoredContent) . " itens");

        // Group servers by language from all APIs to combine them
        $languageServers = [];
        foreach ($scoredContent as $contentItem) {
            $language = $contentItem['language'];
            $normalizedLang = $this->qualityValidator->normalizeLanguageCode($language);
            
            // Skip if not in active languages
            if (!in_array($normalizedLang, $this->siteProfile['active_languages'])) {
                continue;
            }

            // Initialize language servers if not exists
            if (!isset($languageServers[$normalizedLang])) {
                $languageServers[$normalizedLang] = [];
            }

            // Add all servers from this API to the language group
            foreach ($contentItem['servers'] as $hostKey => $url) {
                // Prefix host key with API version to avoid conflicts
                $uniqueHostKey = $contentItem['api_version'] . '_' . $hostKey;
                $languageServers[$normalizedLang][$uniqueHostKey] = [
                    'url' => $url,
                    'api_version' => $contentItem['api_version'],
                    'original_host_key' => $hostKey,
                    'quality_score' => $contentItem['quality_score']
                ];
            }
        }

        // Process each language with combined servers from all APIs
        foreach ($languageServers as $normalizedLang => $allServers) {
            // Skip if we already have this language from existing content
            if (isset($finalLanguages[$normalizedLang])) {
                continue;
            }

            error_log("[$debugId] Processando idioma '$normalizedLang' com " . count($allServers) . " servidores de múltiplas APIs");

            // Extract URLs for validation
            $serverUrls = array_column($allServers, 'url');
            $urlToServerMap = [];
            foreach ($allServers as $uniqueKey => $serverInfo) {
                $urlToServerMap[$serverInfo['url']] = [
                    'unique_key' => $uniqueKey,
                    'api_version' => $serverInfo['api_version'],
                    'original_host_key' => $serverInfo['original_host_key']
                ];
            }

            // Validate links
            $trustedApiVersions = $this->settingsManager->getTrustedApiVersions();
            $hasAnyTrustedApi = false;
            foreach ($allServers as $serverInfo) {
                if (in_array($serverInfo['api_version'], $trustedApiVersions)) {
                    $hasAnyTrustedApi = true;
                    break;
                }
            }
            
            $bypassValidation = $hasAnyTrustedApi && $this->settingsManager->shouldBypassValidationForTrustedApis();
            $validationOptions = ['bypass_validation' => $bypassValidation];
            
            $validatedUrls = $this->linkValidator->validateLinks($serverUrls, $validationOptions);
            if (empty($validatedUrls)) {
                error_log("[$debugId] Nenhum link válido para '$normalizedLang' nas APIs multi-API.");
                continue;
            }

            // Rebuild servers array with validated URLs, maintaining API version info
            $validatedServers = [];
            foreach ($validatedUrls as $url) {
                if (isset($urlToServerMap[$url])) {
                    $serverInfo = $urlToServerMap[$url];
                    $validatedServers[$serverInfo['original_host_key']] = $url;
                }
            }

            // Choose the API version with the highest scoring server for this language
            $bestApiVersion = 'v1'; // default fallback
            $highestScore = 0;
            foreach ($allServers as $serverInfo) {
                if (in_array($serverInfo['url'], $validatedUrls) && $serverInfo['quality_score'] > $highestScore) {
                    $highestScore = $serverInfo['quality_score'];
                    $bestApiVersion = $serverInfo['api_version'];
                }
            }

            // Insert content using quality-based server prioritization
            // Use "MultiAPI" as the source name in multi-API mode
            $insertResult = $this->insertContentWithQualityPriority(
                $tmdbId, $type, 'MultiAPI', 
                $normalizedLang, $validatedServers, 
                $season, $episode, $debugId
            );

            if ($insertResult['success'] && !empty($insertResult['data'])) {
                error_log("[$debugId] Idioma '$normalizedLang' inserido com sucesso com servidores de múltiplas APIs (melhor API: $bestApiVersion)");
                $finalLanguages[$normalizedLang] = $insertResult['data'][0];
                // Override source to be MultiAPI
                $finalLanguages[$normalizedLang]['source'] = 'MultiAPI';
            }
        }

        return $this->finalizeFinalLanguages($debugId, $finalLanguages, $preferredLanguages, $tmdbId, $type, $season, $episode);
    }

    /**
     * Processa conteúdo no modo single-API tradicional
     */
    private function processSingleApiContent($debugId, $tmdbId, $type, $season, $episode, $preferredLanguages, $finalLanguages) {

        $apis = $this->apiManager->getActiveApis();
        error_log("[$debugId] APIs ativas encontradas: " . count($apis) . " (" . implode(', ', array_column($apis, 'version')) . ")");

        // Use parallel processing if we have multiple APIs
        if (count($apis) > 1) {
            error_log("[$debugId] Usando processamento paralelo para " . count($apis) . " APIs");
            return $this->processSingleApiContentParallel($debugId, $tmdbId, $type, $season, $episode, $preferredLanguages, $finalLanguages, $apis);
        }

        // Fallback to sequential processing for single API
        foreach ($apis as $api) {
            $languagesToFetch = array_diff($this->siteProfile['active_languages'], array_keys($finalLanguages));
            if (empty($languagesToFetch)) {
                error_log("[$debugId] Todos os idiomas desejados já foram encontrados. Parando a busca.");
                break; 
            }

            error_log("[$debugId] --- Tentando API: {$api['version']} para idiomas faltantes: " . implode(', ', $languagesToFetch));
            
            $result = $this->apiManager->fetchFromApi($api['version'], $type, $tmdbId, $season, $episode);
            if (!$result['success']) {
                $errorMessage = $result['error'] ?? 'Erro desconhecido';
                error_log("[$debugId] API {$api['version']} falhou: " . $errorMessage);
                
                // Log detailed API failure with enhanced information
                $errorDetails = $result['error_details'] ?? [];
                $this->logAnalytics('api_request_failed', $tmdbId, $type, $season, $episode, $api['version'], null, false, $errorMessage, $errorDetails);
                continue;
            }

            // Log successful API request
            error_log("[$debugId] API {$api['version']} respondeu com sucesso");
            $this->logAnalytics('api_request_success', $tmdbId, $type, $season, $episode, $api['version'], null);

            $apiLanguages = $this->qualityValidator->extractLanguagesFromApiData($result['data'], $api['version']);
            
            // Handle special case for "coming soon" content (especially for v2 API)
            if ($apiLanguages === 'COMING_SOON') {
                error_log("[$debugId] API {$api['version']} indicou conteúdo 'em breve'");
                $this->logAnalytics('api_coming_soon', $tmdbId, $type, $season, $episode, $api['version'], null);
                
                // Return a special response indicating content is coming soon
                return [
                    'success' => false, 
                    'error' => 'Conteúdo em breve! Este título estará disponível em breve.',
                    'coming_soon' => true,
                    'debug_id' => $debugId,
                    'search_details' => [
                        'debug_id' => $debugId,
                        'tmdb_id' => $tmdbId,
                        'content_type' => $type,
                        'season' => $season,
                        'episode' => $episode,
                        'api_indicated_coming_soon' => $api['version'],
                        'timestamp' => date('Y-m-d H:i:s')
                    ]
                ];
            }
            
            if (empty($apiLanguages)) {
                error_log("[$debugId] Nenhum idioma válido encontrado na API {$api['version']}.");
                continue;
            }

            error_log("[$debugId] API {$api['version']} extraiu idiomas: " . implode(', ', array_keys($apiLanguages)));

            foreach ($apiLanguages as $lang => $servers) {
                $normalizedLang = $this->qualityValidator->normalizeLanguageCode($lang);

                if (in_array($normalizedLang, $languagesToFetch) && !isset($finalLanguages[$normalizedLang])) {
                    error_log("[$debugId] Processando idioma '{$normalizedLang}' da API {$api['version']} com " . count($servers) . " servidores");
                    
                    // Check if validation should be bypassed for trusted APIs using SettingsManager
                    $trustedApiVersions = $this->settingsManager->getTrustedApiVersions();
                    $bypassValidation = (in_array($api['version'], $trustedApiVersions) || $this->isTrustedApiResponse($result)) 
                                      && $this->settingsManager->shouldBypassValidationForTrustedApis();
                    $validationOptions = ['bypass_validation' => $bypassValidation];
                    
                    if ($bypassValidation) {
                        error_log("[$debugId] Usando validação de bypass para API {$api['version']} (API confiável)");
                    }
                    
                    $validatedServers = $this->linkValidator->validateLinks($servers, $validationOptions);
                    if (empty($validatedServers)) {
                        error_log("[$debugId] Nenhum link válido para '{$normalizedLang}' na API {$api['version']}.");
                        continue;
                    }
                    
                    error_log("[$debugId] Links validados para '$normalizedLang': " . count($validatedServers) . " de " . count($servers));
                    
                    // Use quality-based server prioritization for single-API mode too
                    $insertResult = $this->insertContentWithQualityPriority(
                        $tmdbId, $type, $api['version'], 
                        $normalizedLang, $validatedServers, 
                        $season, $episode, $debugId
                    );

                    if ($insertResult['success'] && !empty($insertResult['data'])) {
                        error_log("[$debugId] Idioma '{$normalizedLang}' inserido com sucesso a partir da API {$api['version']}.");
                        $finalLanguages[$normalizedLang] = $insertResult['data'][0];
                    } else {
                        error_log("[$debugId] FALHA ao inserir idioma '{$normalizedLang}' da API {$api['version']}: " . ($insertResult['error'] ?? 'erro desconhecido'));
                    }
                } else {
                    error_log("[$debugId] Idioma '$normalizedLang' da API {$api['version']} não está na lista de busca ou já foi encontrado");
                }
            }
        }
        
        return $this->finalizeFinalLanguagesForSingleApi($debugId, $finalLanguages, $preferredLanguages, $tmdbId, $type, $season, $episode, $apis);
    }
    
    /**
     * Processa conteúdo de múltiplas APIs em paralelo (modo single-API otimizado)
     */
    private function processSingleApiContentParallel($debugId, $tmdbId, $type, $season, $episode, $preferredLanguages, $finalLanguages, $apis) {
        $existingContent = $this->dbOps->checkExistingContent($tmdbId, $type, $season, $episode);
        
        // Dispara todas as requisições em paralelo
        $apiVersions = array_column($apis, 'version');
        $startTime = microtime(true);
        $apiResults = $this->apiManager->fetchFromMultipleApisInParallel($apiVersions, $type, $tmdbId, $season, $episode);
        $totalParallelTime = microtime(true) - $startTime;
        
        error_log("[$debugId] Requisições paralelas concluídas em " . round($totalParallelTime, 3) . " segundos");
        
        // Processa os resultados de cada API em ordem de prioridade
        foreach ($apis as $api) {
            $languagesToFetch = array_diff($this->siteProfile['active_languages'], array_keys($finalLanguages));
            if (empty($languagesToFetch)) {
                error_log("[$debugId] Todos os idiomas desejados já foram encontrados. Parando a busca.");
                break; 
            }
            
            $version = $api['version'];
            if (!isset($apiResults[$version])) {
                error_log("[$debugId] Nenhum resultado encontrado para API {$version}");
                continue;
            }
            
            $result = $apiResults[$version];
            
            if (!$result['success']) {
                $errorMessage = $result['error'] ?? 'Erro desconhecido';
                error_log("[$debugId] API {$version} falhou: " . $errorMessage);
                
                // Log detailed API failure with enhanced information
                $errorDetails = $result['error_details'] ?? [];
                $this->logAnalytics('api_request_failed', $tmdbId, $type, $season, $episode, $version, null, false, $errorMessage, $errorDetails);
                continue;
            }

            // Log successful API request
            error_log("[$debugId] API {$version} respondeu com sucesso (em paralelo)");
            $this->logAnalytics('api_request_success', $tmdbId, $type, $season, $episode, $version, null);

            $apiLanguages = $this->qualityValidator->extractLanguagesFromApiData($result['data'], $version);
            
            // Handle special case for "coming soon" content
            if ($apiLanguages === 'COMING_SOON') {
                error_log("[$debugId] API {$version} indicou conteúdo 'em breve'");
                $this->logAnalytics('api_coming_soon', $tmdbId, $type, $season, $episode, $version, null);
                
                // Return a special response indicating content is coming soon
                return [
                    'success' => false, 
                    'error' => 'Conteúdo em breve! Este título estará disponível em breve.',
                    'coming_soon' => true,
                    'debug_id' => $debugId,
                    'search_details' => [
                        'debug_id' => $debugId,
                        'tmdb_id' => $tmdbId,
                        'content_type' => $type,
                        'season' => $season,
                        'episode' => $episode,
                        'api_indicated_coming_soon' => $version,
                        'timestamp' => date('Y-m-d H:i:s')
                    ]
                ];
            }
            
            if (empty($apiLanguages)) {
                error_log("[$debugId] Nenhum idioma válido encontrado na API {$version}.");
                continue;
            }

            error_log("[$debugId] API {$version} extraiu idiomas: " . implode(', ', array_keys($apiLanguages)));

            foreach ($apiLanguages as $lang => $servers) {
                $normalizedLang = $this->qualityValidator->normalizeLanguageCode($lang);

                if (in_array($normalizedLang, $languagesToFetch) && !isset($finalLanguages[$normalizedLang])) {
                    error_log("[$debugId] Processando idioma '{$normalizedLang}' da API {$version} com " . count($servers) . " servidores");
                    
                    // Check if validation should be bypassed for trusted APIs
                    $trustedApiVersions = $this->settingsManager->getTrustedApiVersions();
                    $bypassValidation = (in_array($version, $trustedApiVersions) || $this->isTrustedApiResponse($result)) 
                                      && $this->settingsManager->shouldBypassValidationForTrustedApis();
                    $validationOptions = ['bypass_validation' => $bypassValidation];
                    
                    if ($bypassValidation) {
                        error_log("[$debugId] Usando validação de bypass para API {$version} (API confiável)");
                    }
                    
                    $validatedServers = $this->linkValidator->validateLinks($servers, $validationOptions);
                    if (empty($validatedServers)) {
                        error_log("[$debugId] Nenhum link válido para '{$normalizedLang}' na API {$version}.");
                        continue;
                    }
                    
                    error_log("[$debugId] Links validados para '$normalizedLang': " . count($validatedServers) . " de " . count($servers));
                    
                    // Use quality-based server prioritization
                    $insertResult = $this->insertContentWithQualityPriority(
                        $tmdbId, $type, $version, 
                        $normalizedLang, $validatedServers, 
                        $season, $episode, $debugId
                    );

                    if ($insertResult['success'] && !empty($insertResult['data'])) {
                        error_log("[$debugId] Idioma '{$normalizedLang}' inserido com sucesso a partir da API {$version}.");
                        $finalLanguages[$normalizedLang] = $insertResult['data'][0];
                    } else {
                        error_log("[$debugId] FALHA ao inserir idioma '{$normalizedLang}' da API {$version}: " . ($insertResult['error'] ?? 'erro desconhecido'));
                    }
                } else {
                    error_log("[$debugId] Idioma '$normalizedLang' da API {$version} não está na lista de busca ou já foi encontrado");
                }
            }
        }
        
        return $this->finalizeFinalLanguagesForSingleApi($debugId, $finalLanguages, $preferredLanguages, $tmdbId, $type, $season, $episode, $apis);
    }
    
    /**
     * Finaliza o resultado de processamento single-API
     */
    private function finalizeFinalLanguagesForSingleApi($debugId, $finalLanguages, $preferredLanguages, $tmdbId, $type, $season, $episode, $apis) {
        $existingContent = $this->dbOps->checkExistingContent($tmdbId, $type, $season, $episode);
        
        if (empty($finalLanguages)) {
            // Enhanced content not found logging with detailed information
            error_log("[$debugId] CONTEÚDO NÃO ENCONTRADO - Nenhum idioma válido foi obtido");
            error_log("[$debugId] Idiomas solicitados: " . implode(', ', $this->siteProfile['active_languages']));
            error_log("[$debugId] APIs testadas: " . implode(', ', array_column($apis, 'version')));
            
            $errorMessage = 'No content found from any source';
            $searchDetails = [
                'debug_id' => $debugId,
                'tmdb_id' => $tmdbId,
                'content_type' => $type,
                'season' => $season,
                'episode' => $episode,
                'requested_languages' => $this->siteProfile['active_languages'],
                'apis_tried' => array_column($apis, 'version'),
                'existing_content_count' => count($existingContent),
                'site_profile' => $this->siteProfile['profile_key'],
                'timestamp' => date('Y-m-d H:i:s')
            ];
            
            $detailedError = "[$debugId] Conteúdo não encontrado em " . date('d/m H:i') . 
                           "\nTMDB ID: {$tmdbId} ({$type})" .
                           ($type === 'tv' ? "\nTemporada: {$season}, Episódio: {$episode}" : "") .
                           "\nIdiomas buscados: " . implode(', ', $this->siteProfile['active_languages']) .
                           "\nAPIs testadas: " . implode(', ', array_column($apis, 'version')) .
                           "\nConteúdo existente: " . count($existingContent) . " registros" .
                           "\nPerfil do site: {$this->siteProfile['profile_key']}" .
                           "\nDebug ID: {$debugId}";
            
            $this->logAnalytics('content_not_found', $tmdbId, $type, $season, $episode, null, null, false, $detailedError, $searchDetails);
            return ['success' => false, 'error' => $detailedError, 'no_content_found' => true, 'search_details' => $searchDetails, 'debug_id' => $debugId];
        }

        $sortedContent = $this->dbOps->sortLanguagesByPriority(array_values($finalLanguages), $preferredLanguages, $this->siteProfile['default_language']);
        
        // Adiciona informações de tema a cada item
        $apiConfigs = $this->settingsManager->getApiConfigs();
        $apiThemes = array_column($apiConfigs, null, 'version');
        
        // Get StyleConfig for MultiAPI theme
        require_once __DIR__ . '/../config/StyleConfig.php';
        $styleConfig = StyleConfig::getInstance();
        
        foreach ($sortedContent as &$item) {
            $sourceApi = $item['source'] ?? null;
            
            // Special theme for MultiAPI mode
            if ($sourceApi === 'MultiAPI') {
                // Use profile-specific Multi-API theme if available, otherwise fallback to global theme
                if (!empty($this->siteProfile['multi_api_theme_color']) || !empty($this->siteProfile['multi_api_theme_text'])) {
                    $item['theme'] = [
                        'color' => $this->siteProfile['multi_api_theme_color'] ?: $styleConfig->getApiTheme('MultiAPI')['color'],
                        'text' => $this->siteProfile['multi_api_theme_text'] ?: $styleConfig->getApiTheme('MultiAPI')['text'],
                    ];
                } else {
                    // Fallback to global MultiAPI theme from StyleConfig
                    $multiApiTheme = $styleConfig->getApiTheme('MultiAPI');
                    $item['theme'] = [
                        'color' => $multiApiTheme['color'],
                        'text' => $multiApiTheme['text'],
                    ];
                }
            } elseif ($sourceApi && isset($apiThemes[$sourceApi])) {
                $item['theme'] = [
                    'color' => $apiThemes[$sourceApi]['theme_color'],
                    'text' => $apiThemes[$sourceApi]['theme_text'],
                ];
            }
        }

        // Log successful content processing completion
        $foundLanguages = array_keys($finalLanguages);
        error_log("[$debugId] PROCESSAMENTO CONCLUÍDO COM SUCESSO");
        error_log("[$debugId] Idiomas encontrados: " . implode(', ', $foundLanguages));
        error_log("[$debugId] Total de conteúdos retornados: " . count($sortedContent));
        $this->logAnalytics('content_processing_complete', $tmdbId, $type, $season, $episode, null, implode(',', $foundLanguages));

        return ['success' => true, 'message' => 'Conteúdo processado com sucesso.', 'data' => $sortedContent, 'debug_id' => $debugId];
    }
    
    /**
     * Insert content with quality-based server prioritization
     */
    private function insertContentWithQualityPriority($tmdbId, $type, $apiVersion, $language, $servers, $season, $episode, $debugId) {
        // Use QualityScoreSystem to prioritize servers by quality
        $prioritizedServers = $this->qualityScoreSystem->prioritizeServersByQuality($servers, $apiVersion);
        
        // Rebuild servers array with prioritized order
        $orderedServers = [];
        foreach ($prioritizedServers as $serverInfo) {
            $orderedServers[$serverInfo['host_key']] = $serverInfo['url'];
        }

        error_log("[$debugId] Servidores reordenados por qualidade para '$language': " . implode(', ', array_keys($orderedServers)));

        return $this->dbOps->insertContentFromAPI(
            $tmdbId, $type, $apiVersion, 
            [$language => $orderedServers], 
            $season, $episode
        );
    }

    /**
     * Finalize and return the final languages result
     */
    private function finalizeFinalLanguages($debugId, $finalLanguages, $preferredLanguages, $tmdbId, $type, $season, $episode) {
        if (empty($finalLanguages)) {
            error_log("[$debugId] CONTEÚDO NÃO ENCONTRADO - Nenhum idioma válido foi obtido");
            error_log("[$debugId] Idiomas solicitados: " . implode(', ', $this->siteProfile['active_languages']));
            
            $errorMessage = 'No content found from any source';
            $searchDetails = [
                'debug_id' => $debugId,
                'tmdb_id' => $tmdbId,
                'content_type' => $type,
                'season' => $season,
                'episode' => $episode,
                'requested_languages' => $this->siteProfile['active_languages'],
                'site_profile' => $this->siteProfile['profile_key'],
                'timestamp' => date('Y-m-d H:i:s')
            ];
            
            $detailedError = "[$debugId] Conteúdo não encontrado em " . date('d/m H:i') . 
                           "\nTMDB ID: {$tmdbId} ({$type})" .
                           ($type === 'tv' ? "\nTemporada: {$season}, Episódio: {$episode}" : "") .
                           "\nIdiomas buscados: " . implode(', ', $this->siteProfile['active_languages']) .
                           "\nPerfil do site: {$this->siteProfile['profile_key']}" .
                           "\nDebug ID: {$debugId}";
            
            $this->logAnalytics('content_not_found', $tmdbId, $type, $season, $episode, null, null, false, $detailedError, $searchDetails);
            return ['success' => false, 'error' => $detailedError, 'no_content_found' => true, 'search_details' => $searchDetails, 'debug_id' => $debugId];
        }

        $sortedContent = $this->dbOps->sortLanguagesByPriority(array_values($finalLanguages), $preferredLanguages, $this->siteProfile['default_language']);
        
        // Adiciona informações de tema a cada item
        $apiConfigs = $this->settingsManager->getApiConfigs();
        $apiThemes = array_column($apiConfigs, null, 'version');
        
        // Get StyleConfig for MultiAPI theme
        require_once __DIR__ . '/../config/StyleConfig.php';
        $styleConfig = StyleConfig::getInstance();
        
        foreach ($sortedContent as &$item) {
            $sourceApi = $item['source'] ?? null;
            
            // Special theme for MultiAPI mode
            if ($sourceApi === 'MultiAPI') {
                // Use profile-specific Multi-API theme if available, otherwise fallback to global theme
                if (!empty($this->siteProfile['multi_api_theme_color']) || !empty($this->siteProfile['multi_api_theme_text'])) {
                    $item['theme'] = [
                        'color' => $this->siteProfile['multi_api_theme_color'] ?: $styleConfig->getApiTheme('MultiAPI')['color'],
                        'text' => $this->siteProfile['multi_api_theme_text'] ?: $styleConfig->getApiTheme('MultiAPI')['text'],
                    ];
                } else {
                    // Fallback to global MultiAPI theme from StyleConfig
                    $multiApiTheme = $styleConfig->getApiTheme('MultiAPI');
                    $item['theme'] = [
                        'color' => $multiApiTheme['color'],
                        'text' => $multiApiTheme['text'],
                    ];
                }
            } elseif ($sourceApi && isset($apiThemes[$sourceApi])) {
                $item['theme'] = [
                    'color' => $apiThemes[$sourceApi]['theme_color'],
                    'text' => $apiThemes[$sourceApi]['theme_text'],
                ];
            }
        }

        error_log("[$debugId] PROCESSAMENTO CONCLUÍDO - Idiomas finais: " . implode(', ', array_keys($finalLanguages)));
        $this->logAnalytics('content_processing_success', $tmdbId, $type, $season, $episode, null, implode(',', array_keys($finalLanguages)), true);

        return ['success' => true, 'message' => 'Conteúdo processado com sucesso.', 'data' => $sortedContent, 'debug_id' => $debugId];
    }
    
    /**
     * Log analytics events for monitoring and insights with enhanced error details
     */
    private function logAnalytics($eventType, $tmdbId, $contentType, $season = null, $episode = null, $apiUsed = null, $language = null, $success = true, $errorMessage = null, $errorDetails = null) {
        try {
            $db = DatabaseConfig::getInstance()->getConnection();
            
            // Store detailed error information as JSON if provided
            $errorDetailsJson = $errorDetails ? json_encode($errorDetails, JSON_UNESCAPED_UNICODE) : null;
            
            $stmt = $db->prepare("
                INSERT INTO tb_analytics_log 
                (event_type, tmdb_id, content_type, season, episode, api_used, language, site_profile, success, error_message, error_details, ip_address, user_agent, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            
            $stmt->execute([
                $eventType,
                $tmdbId,
                $contentType,
                $season,
                $episode,
                $apiUsed,
                $language,
                $this->siteProfile['profile_key'],
                $success ? 1 : 0,
                $errorMessage,
                $errorDetailsJson,
                $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
            ]);
            
            // Also log to error_log for immediate debugging
            if (!$success && $errorMessage) {
                $logEntry = "Analytics Error [{$eventType}] TMDB:{$tmdbId} API:{$apiUsed} - {$errorMessage}";
                if ($errorDetails) {
                    $logEntry .= " | Details: " . json_encode($errorDetails, JSON_UNESCAPED_UNICODE);
                }
                error_log($logEntry);
            }
        } catch (Exception $e) {
            error_log("Failed to log analytics: " . $e->getMessage());
        }
    }
    
    /**
     * Check if an API response is from a trusted source that should bypass strict validation
     * 
     * @param array $apiResponse
     * @return bool
     */
    private function isTrustedApiResponse($apiResponse) {
        // Check for specific trusted API response patterns
        if (isset($apiResponse['data']['success']) && $apiResponse['data']['success'] === true) {
            return true;
        }
        
        // Check for well-formed API responses with domain information
        if (isset($apiResponse['data']['domain_used']) || isset($apiResponse['data']['superflix_url'])) {
            return true;
        }
        
        // Check for responses with performance metrics (usually indicates a professional API)
        if (isset($apiResponse['data']['performance']) || isset($apiResponse['data']['debug_info'])) {
            return true;
        }
        
        return false;
    }
}

