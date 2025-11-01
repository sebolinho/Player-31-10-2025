<?php
/**
 * Configuração de Base de Dados e Lógica de Debug
 * CineHax Play - Database Configuration & Debug Helper
 */

require_once __DIR__ . '/EnvironmentConfig.php';

// =====================================================
// LÓGICA DE DEBUG CENTRALIZADA
// =====================================================
$env = EnvironmentConfig::getInstance();
$debugMode = isset($_GET['debug']) || $env->getBool('DEBUG_MODE', false);

if ($debugMode) {
    if(!defined('DEBUG_MODE')) define('DEBUG_MODE', true);
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    if(!defined('DEBUG_MODE')) define('DEBUG_MODE', false);
    error_reporting(0);
    ini_set('display_errors', 0);
}


class DatabaseConfig {
    private static $instance = null;
    private $pdo;
    private $config;
    
    private function __construct() {
        try {
            // Carrega configurações do ambiente
            $env = EnvironmentConfig::getInstance();
            
            // Valida configurações obrigatórias
            $env->validate();
            
            $this->config = [
                'host' => $env->get('DB_HOST', 'localhost'),
                'name' => $env->get('DB_NAME'),
                'user' => $env->get('DB_USER'),
                'pass' => $env->get('DB_PASS'),
                'charset' => $env->get('DB_CHARSET', 'utf8mb4'),
                'timeout' => $env->getInt('DB_TIMEOUT', 10)
            ];

            $dsn = "mysql:host={$this->config['host']};dbname={$this->config['name']};charset={$this->config['charset']}";
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_PERSISTENT => $env->getBool('DB_PERSISTENT', true),
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES {$this->config['charset']}",
                PDO::ATTR_TIMEOUT => $this->config['timeout']
            ];
            
            $this->pdo = new PDO($dsn, $this->config['user'], $this->config['pass'], $options);
            
        } catch (PDOException $e) {
            $this->logDatabaseError($e);
            throw new Exception("Erro fatal ao conectar com o banco de dados. Verifique as configurações de ambiente.");
        } catch (Exception $e) {
            error_log("Erro de configuração do banco: " . $e->getMessage());
            throw $e;
        }
    }
    
    private function logDatabaseError(PDOException $e) {
        $message = "Erro de conexão com o Banco de Dados: " . $e->getMessage();
        $message .= "\nHost: " . ($this->config['host'] ?? 'não definido');
        $message .= "\nDatabase: " . ($this->config['name'] ?? 'não definido');
        $message .= "\nUser: " . ($this->config['user'] ?? 'não definido');
        error_log($message);
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->pdo;
    }
    
    /**
     * Obtém informações de configuração (sem dados sensíveis)
     */
    public function getConnectionInfo() {
        return [
            'host' => $this->config['host'],
            'database' => $this->config['name'],
            'charset' => $this->config['charset'],
            'timeout' => $this->config['timeout']
        ];
    }
}

