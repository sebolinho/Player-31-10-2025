<?php
/**
 * Advanced Analytics System - Enhanced metrics and reporting
 * CINE HAX Play - Advanced Analytics Dashboard
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/SettingsManager.php';

class AdvancedAnalytics {
    private $db;
    private $settingsManager;
    
    public function __construct() {
        $this->db = DatabaseConfig::getInstance()->getConnection();
        $this->settingsManager = SettingsManager::getInstance();
    }
    
    /**
     * Get system performance metrics
     */
    public function getSystemMetrics() {
        $metrics = [];
        
        // Database metrics
        $stmt = $this->db->query("
            SELECT 
                table_name,
                table_rows,
                ROUND(((data_length + index_length) / 1024 / 1024), 2) AS 'size_mb'
            FROM information_schema.tables 
            WHERE table_schema = DATABASE()
            ORDER BY (data_length + index_length) DESC
        ");
        $metrics['database_tables'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Content statistics
        $stmt = $this->db->query("
            SELECT 
                type,
                COUNT(*) as count,
                COUNT(DISTINCT tmdb_id) as unique_content
            FROM tb_video_id 
            GROUP BY type
        ");
        $metrics['content_stats'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Language distribution
        $stmt = $this->db->query("
            SELECT 
                language,
                COUNT(*) as count,
                ROUND((COUNT(*) * 100.0 / (SELECT COUNT(*) FROM tb_video_id)), 2) as percentage
            FROM tb_video_id 
            GROUP BY language 
            ORDER BY count DESC
        ");
        $metrics['language_distribution'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Quality score analysis
        $stmt = $this->db->query("
            SELECT 
                AVG(CASE WHEN fuente = 'v5' THEN 85 WHEN fuente = 'v4' THEN 70 ELSE 50 END) as avg_quality_score,
                COUNT(CASE WHEN fuente = 'v5' THEN 1 END) as v5_count,
                COUNT(CASE WHEN fuente = 'v4' THEN 1 END) as v4_count,
                COUNT(CASE WHEN fuente NOT IN ('v4', 'v5') THEN 1 END) as other_count
            FROM tb_video_id
        ");
        $metrics['quality_analysis'] = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return $metrics;
    }
    
    /**
     * Get API performance metrics with time ranges
     */
    public function getApiPerformanceMetrics($days = 7) {
        $stmt = $this->db->prepare("
            SELECT 
                api_used,
                COUNT(*) as total_requests,
                SUM(CASE WHEN success = 1 THEN 1 ELSE 0 END) as successful_requests,
                ROUND((SUM(CASE WHEN success = 1 THEN 1 ELSE 0 END) / COUNT(*)) * 100, 2) as success_rate,
                AVG(CASE WHEN success = 0 THEN 1 ELSE 0 END) as error_rate,
                DATE(created_at) as date
            FROM tb_analytics_log 
            WHERE event_type LIKE 'api_request%' 
                AND created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
                AND api_used IS NOT NULL
            GROUP BY api_used, DATE(created_at)
            ORDER BY date DESC, success_rate DESC
        ");
        $stmt->execute([$days]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get content popularity metrics
     */
    public function getContentPopularityMetrics($days = 30) {
        $stmt = $this->db->prepare("
            SELECT 
                a.tmdb_id,
                a.content_type,
                COUNT(*) as total_views,
                COUNT(DISTINCT DATE(a.created_at)) as active_days,
                MAX(a.created_at) as last_viewed,
                v.language,
                v.fuente as source
            FROM tb_analytics_log a
            LEFT JOIN tb_video_id v ON a.tmdb_id = v.tmdb_id AND a.content_type = v.type
            WHERE a.event_type IN ('content_processing_start', 'content_view') 
                AND a.created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
                AND a.tmdb_id IS NOT NULL
            GROUP BY a.tmdb_id, a.content_type
            ORDER BY total_views DESC, active_days DESC
            LIMIT 20
        ");
        $stmt->execute([$days]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get site profile usage statistics
     */
    public function getSiteProfileMetrics($days = 30) {
        $stmt = $this->db->prepare("
            SELECT 
                site_profile,
                COUNT(*) as total_requests,
                COUNT(DISTINCT tmdb_id) as unique_content,
                COUNT(DISTINCT DATE(created_at)) as active_days,
                SUM(CASE WHEN success = 1 THEN 1 ELSE 0 END) as successful_requests
            FROM tb_analytics_log 
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
                AND site_profile IS NOT NULL
            GROUP BY site_profile
            ORDER BY total_requests DESC
        ");
        $stmt->execute([$days]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get error analysis with enhanced details
     */
    public function getErrorAnalysis($days = 7) {
        $stmt = $this->db->prepare("
            SELECT 
                event_type,
                error_message,
                error_details,
                COUNT(*) as error_count,
                api_used,
                site_profile,
                MAX(created_at) as last_occurrence,
                MIN(created_at) as first_occurrence
            FROM tb_analytics_log 
            WHERE success = 0 
                AND created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
                AND error_message IS NOT NULL
            GROUP BY event_type, error_message, api_used, site_profile
            ORDER BY error_count DESC, last_occurrence DESC
            LIMIT 50
        ");
        $stmt->execute([$days]);
        $errors = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Parse and enhance error details for display
        foreach ($errors as &$error) {
            if ($error['error_details']) {
                $error['parsed_details'] = json_decode($error['error_details'], true);
            }
        }
        
        return $errors;
    }
    
    /**
     * Get hourly activity patterns
     */
    public function getHourlyActivityPattern($days = 7) {
        $stmt = $this->db->prepare("
            SELECT 
                HOUR(created_at) as hour,
                COUNT(*) as activity_count,
                COUNT(DISTINCT tmdb_id) as unique_content,
                SUM(CASE WHEN success = 1 THEN 1 ELSE 0 END) as successful_count
            FROM tb_analytics_log 
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
            GROUP BY HOUR(created_at)
            ORDER BY hour
        ");
        $stmt->execute([$days]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get server/host statistics
     */
    public function getServerStatistics() {
        $stmt = $this->db->query("
            SELECT 
                host,
                COUNT(*) as content_count,
                COUNT(DISTINCT uid) as unique_ids,
                MAX(updated) as last_updated
            FROM tb_videos 
            GROUP BY host
            ORDER BY content_count DESC
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get real-time dashboard summary
     */
    public function getDashboardSummary() {
        $summary = [];
        
        // Total content
        $stmt = $this->db->query("SELECT COUNT(*) as total FROM tb_video_id");
        $summary['total_content'] = $stmt->fetchColumn();
        
        // Today's activity
        $stmt = $this->db->query("
            SELECT COUNT(*) as today_activity 
            FROM tb_analytics_log 
            WHERE DATE(created_at) = CURDATE()
        ");
        $summary['today_activity'] = $stmt->fetchColumn();
        
        // Active APIs
        $stmt = $this->db->query("
            SELECT COUNT(*) as active_apis 
            FROM tb_api_config 
            WHERE is_active = 1
        ");
        $summary['active_apis'] = $stmt->fetchColumn();
        
        // Site profiles
        $stmt = $this->db->query("SELECT COUNT(*) as total FROM tb_site_profiles");
        $summary['total_profiles'] = $stmt->fetchColumn();
        
        // Recent success rate
        $stmt = $this->db->query("
            SELECT 
                ROUND((SUM(CASE WHEN success = 1 THEN 1 ELSE 0 END) / COUNT(*)) * 100, 2) as success_rate
            FROM tb_analytics_log 
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
        ");
        $summary['recent_success_rate'] = $stmt->fetchColumn() ?: 0;
        
        return $summary;
    }
    
    /**
     * Export analytics data to CSV format
     */
    public function exportToCsv($type = 'full', $days = 30) {
        $data = [];
        
        switch ($type) {
            case 'api_performance':
                $data = $this->getApiPerformanceMetrics($days);
                break;
            case 'content_popularity':
                $data = $this->getContentPopularityMetrics($days);
                break;
            case 'errors':
                $data = $this->getErrorAnalysis($days);
                break;
            default:
                $stmt = $this->db->prepare("
                    SELECT * FROM tb_analytics_log 
                    WHERE created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
                    ORDER BY created_at DESC
                ");
                $stmt->execute([$days]);
                $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        
        return $data;
    }
    
    /**
     * Reset/Clear statistics data
     * @param string $type Type of data to reset: 'all', 'analytics', 'videos', 'errors'
     * @return array Result of the operation
     */
    public function resetStatistics($type = 'analytics') {
        try {
            $this->db->beginTransaction();
            
            switch ($type) {
                case 'all':
                    // Reset all statistics data
                    $this->db->exec("DELETE FROM tb_analytics_log");
                    $this->db->exec("DELETE FROM tb_videos WHERE 1=1");
                    $this->db->exec("DELETE FROM tb_video_id WHERE 1=1");
                    $message = "Todas as estatísticas foram resetadas com sucesso.";
                    break;
                    
                case 'analytics':
                    // Reset only analytics logs
                    $this->db->exec("DELETE FROM tb_analytics_log");
                    $message = "Logs de analytics foram resetados com sucesso.";
                    break;
                    
                case 'videos':
                    // Reset video data
                    $this->db->exec("DELETE FROM tb_videos WHERE 1=1");
                    $this->db->exec("DELETE FROM tb_video_id WHERE 1=1");
                    $message = "Dados de vídeos foram resetados com sucesso.";
                    break;
                    
                case 'errors':
                    // Reset only error logs
                    $this->db->exec("DELETE FROM tb_analytics_log WHERE success = 0 OR error_message IS NOT NULL");
                    $message = "Logs de erros foram resetados com sucesso.";
                    break;
                    
                default:
                    throw new Exception("Tipo de reset inválido: $type");
            }
            
            $this->db->commit();
            
            return [
                'success' => true,
                'message' => $message,
                'type' => $type,
                'timestamp' => date('Y-m-d H:i:s')
            ];
            
        } catch (Exception $e) {
            $this->db->rollBack();
            return [
                'success' => false,
                'message' => "Erro ao resetar estatísticas: " . $e->getMessage(),
                'type' => $type,
                'timestamp' => date('Y-m-d H:i:s')
            ];
        }
    }
    
    /**
     * Get statistics counts before reset (for confirmation)
     */
    public function getStatisticsCounts() {
        $counts = [];
        
        try {
            // Analytics logs count
            $stmt = $this->db->query("SELECT COUNT(*) FROM tb_analytics_log");
            $counts['analytics_logs'] = $stmt->fetchColumn();
            
            // Video data count
            $stmt = $this->db->query("SELECT COUNT(*) FROM tb_video_id");
            $counts['video_data'] = $stmt->fetchColumn();
            
            // Videos count
            $stmt = $this->db->query("SELECT COUNT(*) FROM tb_videos");
            $counts['videos'] = $stmt->fetchColumn();
            
            // Error logs count
            $stmt = $this->db->query("SELECT COUNT(*) FROM tb_analytics_log WHERE success = 0 OR error_message IS NOT NULL");
            $counts['error_logs'] = $stmt->fetchColumn();
            
            // Date range
            $stmt = $this->db->query("SELECT MIN(created_at) as oldest, MAX(created_at) as newest FROM tb_analytics_log");
            $dateRange = $stmt->fetch(PDO::FETCH_ASSOC);
            $counts['date_range'] = $dateRange;
            
        } catch (Exception $e) {
            error_log("Error getting statistics counts: " . $e->getMessage());
        }
        
        return $counts;
    }
}