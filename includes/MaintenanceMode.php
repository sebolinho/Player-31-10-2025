<?php
/**
 * Maintenance Mode Handler
 * CINE HAX Play - System Maintenance
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/SettingsManager.php';
require_once __DIR__ . '/../config/EnvironmentConfig.php';
require_once __DIR__ . '/../config/TextConfig.php';
require_once __DIR__ . '/../config/StyleConfig.php';
require_once __DIR__ . '/Auth.php';

class MaintenanceMode {
    private static $instance = null;
    private $db;
    private $settingsManager;
    private $dbAvailable = null;
    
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
            if (!$this->settingsManager) {
                $this->settingsManager = SettingsManager::getInstance();
            }
            $this->dbAvailable = true;
            return true;
        } catch (Exception $e) {
            error_log("Database initialization failed in MaintenanceMode: " . $e->getMessage());
            $this->dbAvailable = false;
            return false;
        }
    }
    
    /**
     * Check if maintenance mode is enabled
     * 
     * @return bool
     */
    public function isEnabled() {
        try {
            // If database is not available, assume maintenance mode is disabled
            if (!$this->initializeDatabase()) {
                return false;
            }
            
            $maintenanceEnabled = $this->settingsManager->getSetting('maintenance_mode_enabled', false);
            return (bool) $maintenanceEnabled;
        } catch (Exception $e) {
            error_log("Error checking maintenance mode: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Enable maintenance mode
     * 
     * @param string $message Custom maintenance message
     * @return bool
     */
    public function enable($message = null) {
        try {
            if (!$this->initializeDatabase()) {
                error_log("Cannot enable maintenance mode: Database not available");
                return false;
            }
            
            $this->settingsManager->setSetting('maintenance_mode_enabled', 1);
            
            if ($message) {
                $this->settingsManager->setSetting('maintenance_mode_message', $message);
            }
            
            return true;
        } catch (Exception $e) {
            error_log("Error enabling maintenance mode: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Disable maintenance mode
     * 
     * @return bool
     */
    public function disable() {
        try {
            if (!$this->initializeDatabase()) {
                error_log("Cannot disable maintenance mode: Database not available");
                return false;
            }
            
            $this->settingsManager->setSetting('maintenance_mode_enabled', 0);
            return true;
        } catch (Exception $e) {
            error_log("Error disabling maintenance mode: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get maintenance message
     * 
     * @return string
     */
    public function getMessage() {
        try {
            if (!$this->initializeDatabase()) {
                return 'System is under maintenance. Please try again later.';
            }
            
            return $this->settingsManager->getSetting('maintenance_mode_message', 'System is under maintenance. Please try again later.');
        } catch (Exception $e) {
            error_log("Error getting maintenance message: " . $e->getMessage());
            return 'System is under maintenance. Please try again later.';
        }
    }
    
    /**
     * Check if user is exempt from maintenance mode (admin users)
     * 
     * @return bool
     */
    public function isUserExempt() {
        try {
            $auth = Auth::getInstance();
            return $auth->isLoggedIn();
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Show maintenance page and exit
     */
    public function showMaintenancePage() {
        $env = EnvironmentConfig::getInstance();
        $textConfig = TextConfig::getInstance();
        $styleConfig = StyleConfig::getInstance();
        $message = $this->getMessage();
        
        http_response_code(503);
        header('Retry-After: 3600'); // Suggest retry after 1 hour
        
        ?>
        <!DOCTYPE html>
        <html lang="<?= htmlspecialchars($env->get('DEFAULT_UI_LANGUAGE', 'pt-BR')) ?>">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Maintenance - <?= htmlspecialchars($textConfig->get('site_title', 'en-US', 'CineHax Play')) ?></title>
            <script src="https://cdn.tailwindcss.com"></script>
            <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
            <style>
                body {
                    background: <?= $styleConfig->get('colors.primary_gradient') ?>;
                    font-family: <?= $styleConfig->get('typography.font_family') ?>;
                }
            </style>
        </head>
        <body class="min-h-screen flex items-center justify-center">
            <div class="max-w-md w-full mx-4 p-8 bg-white rounded-lg shadow-lg text-center">
                <div class="mb-6">
                    <i class="fas fa-tools text-6xl text-yellow-500 mb-4"></i>
                    <h1 class="text-3xl font-bold text-gray-800 mb-2">Under Maintenance</h1>
                    <p class="text-gray-600"><?= htmlspecialchars($message) ?></p>
                </div>
                
                <div class="bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded mb-4">
                    <p class="text-sm">We're working hard to improve your experience. Please check back soon!</p>
                </div>
                
                <div class="text-sm text-gray-500">
                    <p>Expected downtime: Minimal</p>
                    <p class="mt-2">
                        <i class="fas fa-clock mr-1"></i>
                        Last updated: <?= date('Y-m-d H:i:s') ?>
                    </p>
                </div>
                
                <script>
                    // Auto-refresh every 5 minutes
                    setTimeout(function() {
                        window.location.reload();
                    }, 300000);
                </script>
            </div>
        </body>
        </html>
        <?php
        exit;
    }
    
    /**
     * Middleware to check maintenance mode before processing requests
     */
    public function checkMaintenanceMode() {
        if ($this->isEnabled() && !$this->isUserExempt()) {
            $this->showMaintenancePage();
        }
    }
}