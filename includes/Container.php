<?php
/**
 * Simple Dependency Injection Container
 * CINE HAX Play - Architecture Enhancement
 */

class Container {
    private static $instance = null;
    private $bindings = [];
    private $instances = [];
    
    private function __construct() {}
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Bind a service to the container
     * 
     * @param string $abstract
     * @param callable|string $concrete
     * @param bool $singleton
     */
    public function bind($abstract, $concrete = null, $singleton = false) {
        if ($concrete === null) {
            $concrete = $abstract;
        }
        
        $this->bindings[$abstract] = [
            'concrete' => $concrete,
            'singleton' => $singleton
        ];
    }
    
    /**
     * Bind a singleton service to the container
     * 
     * @param string $abstract
     * @param callable|string $concrete
     */
    public function singleton($abstract, $concrete = null) {
        $this->bind($abstract, $concrete, true);
    }
    
    /**
     * Resolve a service from the container
     * 
     * @param string $abstract
     * @return mixed
     */
    public function make($abstract) {
        // If it's a singleton and already instantiated, return the instance
        if (isset($this->instances[$abstract])) {
            return $this->instances[$abstract];
        }
        
        // If no binding exists, try to auto-resolve
        if (!isset($this->bindings[$abstract])) {
            return $this->autoResolve($abstract);
        }
        
        $binding = $this->bindings[$abstract];
        $concrete = $binding['concrete'];
        
        // If concrete is a closure, call it
        if (is_callable($concrete)) {
            $instance = $concrete($this);
        } else {
            // Otherwise, auto-resolve the concrete class
            $instance = $this->autoResolve($concrete);
        }
        
        // Store singleton instances
        if ($binding['singleton']) {
            $this->instances[$abstract] = $instance;
        }
        
        return $instance;
    }
    
    /**
     * Auto-resolve a class with its dependencies
     * 
     * @param string $class
     * @return object
     */
    private function autoResolve($class) {
        try {
            $reflector = new ReflectionClass($class);
            
            if (!$reflector->isInstantiable()) {
                throw new Exception("Class {$class} is not instantiable");
            }
            
            $constructor = $reflector->getConstructor();
            
            if ($constructor === null) {
                return new $class;
            }
            
            $parameters = $constructor->getParameters();
            $dependencies = [];
            
            foreach ($parameters as $parameter) {
                $type = $parameter->getType();
                
                if ($type === null || $type->isBuiltin()) {
                    // Try to get default value or throw exception
                    if ($parameter->isDefaultValueAvailable()) {
                        $dependencies[] = $parameter->getDefaultValue();
                    } else {
                        throw new Exception("Cannot resolve parameter {$parameter->getName()} for class {$class}");
                    }
                } else {
                    // Recursively resolve the dependency
                    $dependencies[] = $this->make($type->getName());
                }
            }
            
            return $reflector->newInstanceArgs($dependencies);
        } catch (ReflectionException $e) {
            throw new Exception("Error resolving class {$class}: " . $e->getMessage());
        }
    }
    
    /**
     * Get a service instance (alias for make)
     * 
     * @param string $abstract
     * @return mixed
     */
    public function get($abstract) {
        return $this->make($abstract);
    }
    
    /**
     * Set a pre-instantiated object in the container
     * 
     * @param string $abstract
     * @param mixed $instance
     */
    public function instance($abstract, $instance) {
        $this->instances[$abstract] = $instance;
    }
    
    /**
     * Check if a service is bound
     * 
     * @param string $abstract
     * @return bool
     */
    public function bound($abstract) {
        return isset($this->bindings[$abstract]) || isset($this->instances[$abstract]);
    }
}