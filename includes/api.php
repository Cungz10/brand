<?php
if (!defined('APP_PATH')) {
    die('Direct access not permitted');
}

class APIMiddleware {
    private static $redis;
    private static $routes = [];
    
    public static function init() {
        self::$redis = new Redis();
        self::$redis->connect('127.0.0.1', 6379);
    }
    
    public static function registerRoute($path, $methods, $handler, $config = []) {
        self::$routes[$path] = [
            'methods' => (array)$methods,
            'handler' => $handler,
            'config' => array_merge([
                'requireAuth' => true,
                'rateLimit' => [
                    'requests' => 60,
                    'window' => 60
                ]
            ], $config)
        ];
    }
    
    public static function handleRequest($path) {
        try {
            if (!isset(self::$routes[$path])) {
                Response::notFound('Endpoint not found');
            }
            
            $route = self::$routes[$path];
            
            // Method validation
            if (!in_array($_SERVER['REQUEST_METHOD'], $route['methods'])) {
                Response::error('Method not allowed', 405);
            }
            
            // Auth check
            if ($route['config']['requireAuth']) {
                SecurityMiddleware::requireAuth();
            }
            
            // Rate limiting
            if ($route['config']['rateLimit']) {
                self::checkRateLimit(
                    $path,
                    $route['config']['rateLimit']['requests'],
                    $route['config']['rateLimit']['window']
                );
            }
            
            // Input validation
            $input = SecurityMiddleware::validateRequest();
            
            // Execute handler
            return $route['handler']($input);
            
        } catch (Exception $e) {
            error_log("API Error: " . $e->getMessage());
            Response::error($e->getMessage());
        }
    }
    
    private static function checkRateLimit($path, $maxRequests, $window) {
        $ip = $_SERVER['REMOTE_ADDR'];
        $userId = $_SESSION['user_id'] ?? 'anonymous';
        $key = "rate_limit:{$path}:{$userId}:{$ip}";
        
        try {
            $requests = self::$redis->incr($key);
            if ($requests === 1) {
                self::$redis->expire($key, $window);
            }
            
            if ($requests > $maxRequests) {
                $ttl = self::$redis->ttl($key);
                Response::tooManyRequests("Rate limit exceeded. Try again in {$ttl} seconds.");
            }
            
        } catch (Exception $e) {
            error_log("Rate limit error: " . $e->getMessage());
            // Fail open if Redis is down
            return true;
        }
    }
}

// Initialize API routes
APIMiddleware::init();

// Register routes
APIMiddleware::registerRoute('/api/products', ['GET'], function($input) {
    $productService = new ProductService($GLOBALS['conn']);
    $page = intval($input['page'] ?? 1);
    return $productService->getAllProducts($page);
}, ['requireAuth' => false]);

APIMiddleware::registerRoute('/api/products/search', ['GET'], function($input) {
    $productService = new ProductService($GLOBALS['conn']);
    $query = $input['q'] ?? '';
    $page = intval($input['page'] ?? 1);
    return $productService->searchProducts($query, $page);
}, ['requireAuth' => false]);

APIMiddleware::registerRoute('/api/orders', ['POST'], function($input) {
    $orderService = new OrderService($GLOBALS['conn']);
    return $orderService->createOrder($_SESSION['user_id'], $input);
}, [
    'rateLimit' => [
        'requests' => 10,
        'window' => 300
    ]
]);

APIMiddleware::registerRoute('/api/orders/{id}/items/{itemId}', ['PUT'], function($input) {
    $orderService = new OrderService($GLOBALS['conn']);
    return $orderService->updateOrderItem(
        $input['orderId'],
        $input['itemId'],
        $input['quantity'],
        $_SESSION['user_id']
    );
});
