<?php
/**
 * Carregador de Configuração de Ambiente
 * Sistema de gerenciamento de variáveis de ambiente para o CineHax Play
 */

class EnvironmentConfig
{
    private static $instance = null;
    private static $config = [];
    private static $loaded = false;

    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
            self::load();
        }
        return self::$instance;
    }

    /**
     * Carrega as variáveis de ambiente do arquivo .env
     */
    public static function load($envFile = null)
    {
        if (self::$loaded) {
            return;
        }

        // Define o arquivo .env padrão
        if ($envFile === null) {
            $envFile = __DIR__ . '/../.env';
        }

        // Se o arquivo .env não existir, usa variáveis do sistema
        if (!file_exists($envFile)) {
            error_log("Arquivo .env não encontrado. Usando variáveis de ambiente do sistema ou valores padrão.");
            self::$loaded = true;
            return;
        }

        // Lê e processa o arquivo .env
        $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            // Ignora comentários
            if (strpos(trim($line), '#') === 0) {
                continue;
            }

            // Processa linha com formato KEY=VALUE
            if (strpos($line, '=') !== false) {
                list($key, $value) = explode('=', $line, 2);
                $key = trim($key);
                $value = trim($value);

                // Remove aspas se existirem
                if (preg_match('/^"(.*)"$/', $value, $matches)) {
                    $value = $matches[1];
                } elseif (preg_match("/^'(.*)'$/", $value, $matches)) {
                    $value = $matches[1];
                }

                // Define a variável de ambiente se não existir
                if (!isset($_ENV[$key]) && !getenv($key)) {
                    putenv("$key=$value");
                    $_ENV[$key] = $value;
                }

                self::$config[$key] = $value;
            }
        }

        self::$loaded = true;
    }

    /**
     * Obtém uma variável de ambiente com valor padrão
     */
    public static function get($key, $default = null)
    {
        self::load();

        // Prioridade: $_ENV > getenv() > self::$config > default
        return $_ENV[$key] ?? getenv($key) ?: (self::$config[$key] ?? $default);
    }

    /**
     * Obtém uma variável de ambiente como boolean
     */
    public static function getBool($key, $default = false)
    {
        $value = self::get($key, $default);
        
        if (is_bool($value)) {
            return $value;
        }

        $value = strtolower(trim($value));
        return in_array($value, ['true', '1', 'yes', 'on']);
    }

    /**
     * Obtém uma variável de ambiente como integer
     */
    public static function getInt($key, $default = 0)
    {
        return (int) self::get($key, $default);
    }

    /**
     * Verifica se uma chave está definida
     */
    public static function has($key)
    {
        self::load();
        return isset($_ENV[$key]) || getenv($key) !== false || isset(self::$config[$key]);
    }

    /**
     * Valida se todas as configurações obrigatórias estão presentes
     */
    public static function validate()
    {
        $required = [
            'DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASS',
            'TMDB_API_KEY'
        ];

        $missing = [];
        foreach ($required as $key) {
            if (!self::has($key) || empty(self::get($key))) {
                $missing[] = $key;
            }
        }

        if (!empty($missing)) {
            throw new Exception(
                "Configurações obrigatórias não encontradas: " . implode(', ', $missing) . 
                ". Verifique o arquivo .env ou as variáveis de ambiente do sistema."
            );
        }

        return true;
    }

    /**
     * Obtém todas as configurações carregadas (para debug)
     */
    public static function getAll()
    {
        self::load();
        return array_merge(self::$config, $_ENV);
    }
}