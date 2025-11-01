<?php
/**
 * HTTP Request Utility with cURL for better error handling
 * CINE HAX Play - Network Enhancement
 */

class HttpClient {
    private static $instance = null;
    
    private function __construct() {}
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Perform HTTP GET request with cURL
     * 
     * @param string $url The URL to request
     * @param array $options Additional cURL options
     * @return array Response with success status, data, and error information
     */
    public function get($url, $options = []) {
        $defaultOptions = [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_USERAGENT => 'CineHax-Play/1.0 (HTTP Client)',
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_ENCODING => '', // Enable compression
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
                'Accept-Encoding: gzip, deflate',
                'Cache-Control: no-cache'
            ]
        ];
        
        // Properly merge options, handling HTTPHEADER specially
        $mergedOptions = $defaultOptions;
        foreach ($options as $key => $value) {
            if ($key === CURLOPT_HTTPHEADER && isset($mergedOptions[CURLOPT_HTTPHEADER])) {
                // Merge headers instead of replacing
                $mergedOptions[CURLOPT_HTTPHEADER] = array_merge($mergedOptions[CURLOPT_HTTPHEADER], $value);
            } else {
                $mergedOptions[$key] = $value;
            }
        }
        
        $ch = curl_init();
        curl_setopt_array($ch, $mergedOptions);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
        $curlError = curl_error($ch);
        $curlErrno = curl_errno($ch);
        $info = curl_getinfo($ch);
        curl_close($ch);
        
        $result = [
            'success' => false,
            'data' => null,
            'raw_response' => $response,
            'http_code' => $httpCode,
            'content_type' => $contentType,
            'curl_errno' => $curlErrno,
            'curl_error' => $curlError,
            'url' => $url,
            'info' => $info
        ];
        
        if ($response === false || $curlErrno !== 0) {
            $result['error'] = "Connection error: {$curlError}";
            return $result;
        }
        
        if ($httpCode >= 400) {
            $result['error'] = "HTTP error {$httpCode}";
            return $result;
        }
        
        // Try to decode as JSON if content type suggests it
        if (strpos($contentType, 'application/json') !== false || $this->isJsonString($response)) {
            $decodedData = json_decode($response, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $result['data'] = $decodedData;
                $result['success'] = true;
            } else {
                $result['error'] = "Invalid JSON response: " . json_last_error_msg();
            }
        } else {
            // Return raw response for non-JSON content
            $result['data'] = $response;
            $result['success'] = true;
        }
        
        return $result;
    }
    
    /**
     * Get TMDB data with caching support
     * 
     * @param string $url TMDB API URL
     * @param int $timeout Request timeout in seconds
     * @return array Response array
     */
    public function getTmdbData($url, $timeout = 15) {
        return $this->get($url, [
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_USERAGENT => 'CineHax-Play/1.0 TMDB Client',
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
                'Accept-Encoding: gzip, deflate'
            ]
        ]);
    }
    
    /**
     * Check if string is valid JSON
     * 
     * @param string $string
     * @return bool
     */
    private function isJsonString($string) {
        if (!is_string($string)) return false;
        json_decode($string);
        return json_last_error() === JSON_ERROR_NONE;
    }
    
    /**
     * Log HTTP request for analytics
     * 
     * @param string $url
     * @param array $result
     * @param string $context
     */
    public function logRequest($url, $result, $context = 'general') {
        try {
            $db = DatabaseConfig::getInstance()->getConnection();
            $stmt = $db->prepare("
                INSERT INTO tb_analytics_log 
                (event_type, api_used, success, error_message, ip_address, user_agent, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, NOW())
            ");
            
            $stmt->execute([
                'http_request_' . $context,
                parse_url($url, PHP_URL_HOST),
                $result['success'] ? 1 : 0,
                $result['error'] ?? null,
                $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
            ]);
        } catch (Exception $e) {
            error_log("Failed to log HTTP request: " . $e->getMessage());
        }
    }
}