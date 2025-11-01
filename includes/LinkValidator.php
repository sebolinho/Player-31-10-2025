<?php
/**
 * Validador de Links - Verificação de conectividade de servidores
 * SuperFlix V5 Play - Link Validation System
 */

require_once __DIR__ . '/../config/SettingsManager.php';

class LinkValidator {
    private $cache = [];
    private $cacheLifetime = 300; // 5 minutos de cache
    private $maxConcurrentChecks = 5;
    private $defaultTimeout = 5;
    private $settingsManager;
    
    public function __construct() {
        $this->settingsManager = SettingsManager::getInstance();
    }
    
    public function validateLinks($links, $options = []) {
        $maxChecks = $options['max_checks'] ?? 3;
        $timeout = $options['timeout'] ?? $this->defaultTimeout;
        $useCache = $options['use_cache'] ?? true;
        $bypassValidation = $options['bypass_validation'] ?? false;
        
        $validLinks = [];
        $checkedCount = 0;
        $batch = [];
        
        // Get trusted hosts from SettingsManager instead of hardcoded values
        $trustedHosts = $this->settingsManager->getTrustedHosts();
        
        foreach ($links as $hostKey => $url) {
            // Check if this is a trusted host or if validation should be bypassed
            if ($bypassValidation || $this->isTrustedHost($hostKey, $url, $trustedHosts)) {
                $validLinks[$hostKey] = $url;
                error_log("LinkValidator: Bypassing validation for trusted host '$hostKey'");
                continue;
            }
            
            if ($checkedCount >= $maxChecks) {
                $validLinks[$hostKey] = $url;
                continue;
            }
            if ($useCache && $this->isLinkCached($url)) {
                if ($this->getCachedResult($url)) {
                    $validLinks[$hostKey] = $url;
                }
                $checkedCount++;
                continue;
            }
            $batch[$hostKey] = $url;
            $checkedCount++;
            
            if (count($batch) >= $this->maxConcurrentChecks) {
                $batchResults = $this->validateBatch($batch, $timeout);
                foreach ($batchResults as $key => $isValid) {
                    if ($isValid) $validLinks[$key] = $batch[$key];
                    if ($useCache) $this->cacheResult($batch[$key], $isValid);
                }
                $batch = [];
            }
        }
        
        if (!empty($batch)) {
            $batchResults = $this->validateBatch($batch, $timeout);
            foreach ($batchResults as $key => $isValid) {
                if ($isValid) $validLinks[$key] = $batch[$key];
                if ($useCache) $this->cacheResult($batch[$key], $isValid);
            }
        }
        return $validLinks;
    }
    
    private function validateBatch($links, $timeout) {
        if (empty($links)) return [];
        $results = [];
        $multiHandle = curl_multi_init();
        $curlHandles = [];
        
        foreach ($links as $key => $url) {
            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL => $url, CURLOPT_RETURNTRANSFER => false, CURLOPT_NOBODY => true,
                CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 3, CURLOPT_TIMEOUT => $timeout,
                CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
                CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => false
            ]);
            curl_multi_add_handle($multiHandle, $ch);
            $curlHandles[$key] = $ch;
        }
        
        $running = null;
        do {
            curl_multi_exec($multiHandle, $running);
            curl_multi_select($multiHandle);
        } while ($running > 0);
        
        foreach ($curlHandles as $key => $ch) {
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $results[$key] = ($httpCode >= 200 && $httpCode < 400);
            curl_multi_remove_handle($multiHandle, $ch);
            curl_close($ch);
        }
        curl_multi_close($multiHandle);
        return $results;
    }
    
    private function isLinkCached($url) {
        $hash = md5($url);
        if (!isset($this->cache[$hash])) return false;
        return (time() - $this->cache[$hash]['timestamp']) < $this->cacheLifetime;
    }
    
    private function getCachedResult($url) {
        return $this->cache[md5($url)]['result'] ?? false;
    }
    
    private function cacheResult($url, $result) {
        $this->cache[md5($url)] = ['result' => $result, 'timestamp' => time()];
        if (count($this->cache) > 200) {
            $this->cleanOldCache();
        }
    }
    
    private function cleanOldCache() {
        foreach ($this->cache as $hash => $entry) {
            if ((time() - $entry['timestamp']) >= $this->cacheLifetime) {
                unset($this->cache[$hash]);
            }
        }
    }
    
    /**
     * Check if a host/URL should be trusted and bypass validation
     * 
     * @param string $hostKey
     * @param string $url
     * @param array $trustedHosts
     * @return bool
     */
    private function isTrustedHost($hostKey, $url, $trustedHosts) {
        // Check if the host key is in the trusted list
        if (in_array($hostKey, $trustedHosts)) {
            return true;
        }
        
        // Check if the URL contains any trusted domains
        $parsedUrl = parse_url($url);
        $domain = $parsedUrl['host'] ?? '';
        
        foreach ($trustedHosts as $trustedHost) {
            if (strpos($domain, $trustedHost) !== false) {
                return true;
            }
        }
        
        // Check for specific patterns that indicate valid streaming URLs
        if (preg_match('/\.(mp4|m3u8|mkv|avi|webm)(\?|$)/i', $url)) {
            return true;
        }
        
        // Check for common streaming service patterns from SettingsManager
        $streamingPatterns = $this->settingsManager->getStreamingUrlPatterns();
        
        foreach ($streamingPatterns as $pattern) {
            if (preg_match($pattern, $url)) {
                return true;
            }
        }
        
        return false;
    }
    
    public function setOptions($options) {
        if (isset($options['cache_lifetime'])) $this->cacheLifetime = $options['cache_lifetime'];
        if (isset($options['max_concurrent'])) $this->maxConcurrentChecks = $options['max_concurrent'];
        if (isset($options['timeout'])) $this->defaultTimeout = $options['timeout'];
    }
    
    public function getCacheInfo() {
        return ['total_entries' => count($this->cache), 'cache_lifetime' => $this->cacheLifetime];
    }
}

