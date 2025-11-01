<?php
/**
 * Sistema de Pontuação de Qualidade - Dinâmico e com Priorização de Idioma
 * CINE HAX Play - Carrega regras de pontuação do SettingsManager
 */

require_once __DIR__ . '/../config/SettingsManager.php';

class QualityScoreSystem {
    private $settingsManager;

    public function __construct() {
        $this->settingsManager = SettingsManager::getInstance();
    }
    
    /**
     * Função principal: Avalia a qualidade total de um conteúdo.
     */
    public function evaluateContentQuality($languagesData, $apiVersion, $additionalInfo = [], $preferredLanguages = []) {
        $totalScore = 0;
        $factors = [];
        
        // 1. Pontuação base por API
        $apiScore = $this->settingsManager->getScore('api', $apiVersion, 5);
        $totalScore += $apiScore;
        $factors['api_score'] = $apiScore;
        
        // 2. Keyword scoring removed as requested
        // $qualityKeywordScore = $this->evaluateQualityKeywords($additionalInfo);
        // $totalScore += $qualityKeywordScore;
        // $factors['quality_keywords'] = $qualityKeywordScore;
        
        // 3. Qualidade dos servidores
        $serverScore = $this->evaluateServerQuality($languagesData);
        $totalScore += $serverScore;
        $factors['server_quality'] = $serverScore;
        
        // 4. Quantidade de servidores
        $serverCount = array_sum(array_map('count', $languagesData));
        $serverCountScore = min($serverCount * 1.5, 15);
        $totalScore += $serverCountScore;
        $factors['server_count'] = $serverCountScore;
        
        // 5. Diversidade e prioridade de idiomas
        $languageEvaluation = $this->evaluateLanguages(array_keys($languagesData), $preferredLanguages);
        $totalScore += $languageEvaluation['score'];
        $factors = array_merge($factors, $languageEvaluation['factors']);
        
        // Bônus especiais
        $isV5 = $apiVersion === 'v5' && $this->settingsManager->getSetting('prioritize_v5_premium', true);
        if ($isV5) {
            $totalScore += 25;
            $factors['v5_premium_bonus'] = 25;
        }

        return [
            'total_score' => round($totalScore, 2),
            'factors' => $factors,
            'quality_level' => $this->getQualityLevel($totalScore),
            'is_v5_premium' => $isV5
        ];
    }
    
    /**
     * Avalia a qualidade do conteúdo já existente no banco de dados.
     */
    public function evaluateExistingContentQuality($existingContent) {
        $languages = [];
        $apiSources = [];
        foreach ($existingContent as $item) {
            $languages[$item['language']][] = $item['fuente'];
            if (!empty($item['fuente'])) $apiSources[] = $item['fuente'];
        }
        
        $avgApiVersion = 'unknown';
        if (!empty($apiSources)) {
            $counts = array_count_values($apiSources);
            arsort($counts);
            $avgApiVersion = key($counts);
        }
        
        return $this->evaluateContentQuality($languages, $avgApiVersion, []);
    }
    
    /**
     * Decide se o conteúdo novo deve substituir o antigo.
     */
    public function shouldUpdateContent($existingScore, $newScore) {
        $improvement = $newScore['total_score'] - $existingScore['total_score'];
        if ($newScore['is_v5_premium'] && !$existingScore['is_v5_premium'] && $improvement > 0) return true;
        if ($improvement >= 15) return true;
        if ($existingScore['total_score'] < 20 && $newScore['total_score'] > 40) return true;
        return false;
    }
    
    /**
     * Extrai pistas de qualidade dos dados da API.
     * Keyword scoring has been removed as requested.
     */
    public function analyzeApiDataForQuality($apiData, $apiVersion) {
        $hints = [];
        if ($apiVersion === 'v5') $hints[] = 'v5_premium_quality';
        
        // Keyword scoring removed - no longer analyzing data for quality keywords
        return array_unique($hints);
    }
    
    /**
     * Keyword scoring system removed as requested.
     * This method now always returns 0.
     */
    private function evaluateQualityKeywords($info) {
        // Keyword scoring has been completely removed
        return 0;
    }

    private function evaluateServerQuality($languagesData) {
        $totalScore = 0; $serverCount = 0;
        $serverRules = $this->settingsManager->getScoringRules()['server'] ?? [];
        
        foreach ($languagesData as $servers) {
            foreach (array_keys($servers) as $serverKey) {
                $mappedHost = $this->settingsManager->getHostMappings()[$serverKey] ?? $serverKey;
                $totalScore += $serverRules[$mappedHost] ?? 0;
                $serverCount++;
            }
        }
        return $serverCount > 0 ? round($totalScore / $serverCount) : 0;
    }
    
    private function evaluateLanguages($availableLanguages, $preferredLanguages) {
        $score = 0;
        $factors = [];
        $languageRules = $this->settingsManager->getScoringRules()['language'] ?? [];

        // Pontuação base pela diversidade
        foreach ($availableLanguages as $lang) {
            $score += $languageRules[$lang] ?? 0;
        }
        if (count($availableLanguages) >= 3) $score += 10;
        $factors['language_diversity_score'] = $score;

        // Bônus por idiomas preferenciais
        $preferredLanguageBonus = 0;
        $bonusPerMatch = 50; // Bônus alto para garantir prioridade
        if (!empty($preferredLanguages)) {
            $matchedLanguages = array_intersect($availableLanguages, $preferredLanguages);
            if (!empty($matchedLanguages)) {
                $preferredLanguageBonus = $bonusPerMatch * count($matchedLanguages);
                $score += $preferredLanguageBonus;
            }
        }
        $factors['preferred_language_bonus'] = $preferredLanguageBonus;
        
        return ['score' => $score, 'factors' => $factors];
    }

    private function getQualityLevel($score) {
        if ($score >= 90) return 'PREMIUM';
        if ($score >= 70) return 'EXCELENTE';
        if ($score >= 50) return 'BOM';
        if ($score >= 30) return 'REGULAR';
        if ($score >= 10) return 'BAIXO';
        return 'MUITO BAIXO (CAM)';
    }

    /**
     * Avalia e compara conteudo de múltiplas APIs para determinar prioridade
     * Retorna array ordenado por qualidade (melhor primeiro)
     */
    public function evaluateMultiApiContent($multiApiContent, $preferredLanguages = []) {
        $scoredContent = [];
        
        foreach ($multiApiContent as $apiVersion => $languagesData) {
            foreach ($languagesData as $language => $servers) {
                $evaluation = $this->evaluateContentQuality(
                    [$language => $servers], 
                    $apiVersion, 
                    [], 
                    $preferredLanguages
                );
                
                $scoredContent[] = [
                    'api_version' => $apiVersion,
                    'language' => $language,
                    'servers' => $servers,
                    'quality_score' => $evaluation['total_score'],
                    'quality_factors' => $evaluation['factors'],
                    'quality_level' => $evaluation['quality_level']
                ];
            }
        }
        
        // Ordena por pontuação (maior primeiro)
        usort($scoredContent, function($a, $b) {
            return $b['quality_score'] <=> $a['quality_score'];
        });
        
        return $scoredContent;
    }
    
    /**
     * Determina qual servidor deve ser principal e quais alternativos com base na qualidade
     */
    public function prioritizeServersByQuality($servers, $apiVersion) {
        $scoredServers = [];
        
        foreach ($servers as $hostKey => $url) {
            // Map the host key using host mappings (consistent with evaluateServerQuality)
            $mappedHost = $this->settingsManager->getHostMappings()[$hostKey] ?? $hostKey;
            
            // Check if host is gdplayer compatible
            $isGdplayerCompatible = $this->settingsManager->isHostGdplayerCompatible($hostKey);
            
            // Get server score using mapped host key
            $serverScore = $this->settingsManager->getScore('server', $mappedHost, 0);
            
            // Bônus por API
            $apiScore = $this->settingsManager->getScore('api', $apiVersion, 5);
            
            // If server score is explicitly set to 0, treat it as disabled/low priority
            // Don't add API bonus to prevent it from ranking high despite being disabled
            if ($serverScore === 0) {
                $totalScore = 0; // Force low priority for disabled servers
            } else {
                $totalScore = $serverScore + $apiScore;
            }
            
            $scoredServers[] = [
                'host_key' => $hostKey,
                'url' => $url,
                'score' => $totalScore,
                'mapped_host' => $mappedHost,
                'server_score' => $serverScore,
                'api_score' => $apiScore,
                'is_gdplayer_compatible' => $isGdplayerCompatible
            ];
        }
        
        // Separate servers into gdplayer-compatible and non-compatible groups
        $gdplayerCompatible = [];
        $nonGdplayerCompatible = [];
        
        foreach ($scoredServers as $server) {
            if ($server['is_gdplayer_compatible']) {
                $gdplayerCompatible[] = $server;
            } else {
                $nonGdplayerCompatible[] = $server;
            }
        }
        
        // Sort each group by score (higher first)
        usort($gdplayerCompatible, function($a, $b) {
            return $b['score'] <=> $a['score'];
        });
        
        usort($nonGdplayerCompatible, function($a, $b) {
            return $b['score'] <=> $a['score'];
        });
        
        // Combine: gdplayer-compatible hosts first, then non-compatible hosts
        $sortedServers = array_merge($gdplayerCompatible, $nonGdplayerCompatible);
        
        // Debug logging to help troubleshoot scoring issues
        if (defined('DEBUG_MODE') && DEBUG_MODE) {
            error_log("Server prioritization for API $apiVersion:");
            foreach ($sortedServers as $server) {
                $compatFlag = $server['is_gdplayer_compatible'] ? '[GDPLAYER]' : '[NON-GDPLAYER]';
                error_log("  {$compatFlag} {$server['host_key']} (mapped: {$server['mapped_host']}) = {$server['score']} (server: {$server['server_score']}, api: {$server['api_score']})");
            }
        }
        
        return $sortedServers;
    }
}

