<?php
/**
 * Service Provider for Dependency Registration
 * CINE HAX Play - Service Provider
 */

require_once __DIR__ . '/Container.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/SettingsManager.php';
require_once __DIR__ . '/../config/EnvironmentConfig.php';
require_once __DIR__ . '/../config/UrlConfig.php';
require_once __DIR__ . '/../config/TextConfig.php';
require_once __DIR__ . '/../config/StyleConfig.php';

class ServiceProvider {
    private $container;
    
    public function __construct(Container $container) {
        $this->container = $container;
    }
    
    /**
     * Register all services with the container
     */
    public function register() {
        // Register config singletons
        $this->container->singleton('EnvironmentConfig', function() {
            return EnvironmentConfig::getInstance();
        });
        
        $this->container->singleton('UrlConfig', function() {
            return UrlConfig::getInstance();
        });
        
        $this->container->singleton('TextConfig', function() {
            return TextConfig::getInstance();
        });
        
        $this->container->singleton('StyleConfig', function() {
            return StyleConfig::getInstance();
        });
        
        $this->container->singleton('SettingsManager', function() {
            return SettingsManager::getInstance();
        });
        
        $this->container->singleton('DatabaseConfig', function() {
            return DatabaseConfig::getInstance();
        });
        
        // Register HTTP client
        $this->container->singleton('HttpClient', function() {
            return HttpClient::getInstance();
        });
        
        // Register auth service
        $this->container->singleton('Auth', function() {
            return Auth::getInstance();
        });
        
        // Register ApiManager with dependency injection
        $this->container->bind('ApiManager', function($container) {
            $dbConfig = $container->make('DatabaseConfig');
            $settingsManager = $container->make('SettingsManager');
            return new ApiManager('default', $dbConfig, $settingsManager);
        });
        
        // Register ContentProcessor with dependency injection
        $this->container->bind('ContentProcessor', function($container) {
            $apiManager = $container->make('ApiManager');
            $settingsManager = $container->make('SettingsManager');
            $dbConfig = $container->make('DatabaseConfig');
            return new ContentProcessor('default', $apiManager, $settingsManager, $dbConfig);
        });
    }
    
    /**
     * Bootstrap the application services
     */
    public static function bootstrap() {
        $container = Container::getInstance();
        $provider = new self($container);
        $provider->register();
        return $container;
    }
}