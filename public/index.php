<?php
/**
 * Main Router
 * Handles all incoming requests and routes to appropriate controllers
 */

// Load configuration
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/Helpers/Database.php';
require_once __DIR__ . '/../src/Helpers/Auth.php';
require_once __DIR__ . '/../src/Helpers/Email.php';
require_once __DIR__ . '/../src/Helpers/Template.php';

// Load controllers
require_once __DIR__ . '/../src/Controllers/AuthController.php';
require_once __DIR__ . '/../src/Controllers/ProductController.php';
require_once __DIR__ . '/../src/Controllers/CartController.php';
require_once __DIR__ . '/../src/Controllers/OrderController.php';
require_once __DIR__ . '/../src/Controllers/AdminController.php';
require_once __DIR__ . '/../src/Controllers/PageController.php';

class Router {
    private $requestUri;
    private $requestMethod;
    
    public function __construct() {
        $this->requestUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        $this->requestMethod = $_SERVER['REQUEST_METHOD'];
        
        // Handle CORS preflight
        if ($this->requestMethod === 'OPTIONS') {
            $this->handleCorsPreflight();
        }
    }
    
    /**
     * Route the request
     */
    public function route() {
        // Remove trailing slash
        $uri = rtrim($this->requestUri, '/');
        if (empty($uri)) {
            $uri = '/';
        }
        
        // Route matching
        $routes = [
            // Web Routes (HTML Pages)
            ['GET', '/', 'PageController', 'home'],
            ['GET', '/shop', 'PageController', 'shop'],
            ['GET', '/product/{id}', 'PageController', 'productDetail'],
            ['GET', '/cart', 'PageController', 'cart'],
            ['GET', '/checkout', 'PageController', 'checkout'],
            ['POST', '/checkout', 'PageController', 'checkout'],
            ['GET', '/orders', 'PageController', 'orders'],
            ['GET', '/order/{id}', 'PageController', 'orderDetail'],
            ['GET', '/orders/{id}/payment', 'PageController', 'orderPayment'],
            ['GET', '/orders/{id}/bobpay', 'PageController', 'bobpayPayment'],
            ['GET', '/profile', 'PageController', 'profileSettings'],
            ['POST', '/profile', 'PageController', 'profileSettings'],
            ['GET', '/auth', 'PageController', 'auth'],
            ['POST', '/auth', 'AuthController', 'login'],
            ['GET', '/auth/forgot-password', 'PageController', 'passwordResetRequest'],
            ['POST', '/auth/forgot-password', 'PageController', 'passwordResetRequest'],
            ['GET', '/logout', 'AuthController', 'logout'],
            ['GET', '/create-superuser', 'PageController', 'createSuperuser'],
            ['GET', '/admin/login', 'PageController', 'adminLogin'],

            // Admin Web Routes
            ['GET', '/admin', 'PageController', 'adminDashboard'],
            ['GET', '/admin/products', 'PageController', 'adminProducts'],
            ['GET', '/admin/products/create', 'PageController', 'createProduct'],
            ['POST', '/admin/products/create', 'PageController', 'createProduct'],
            ['GET', '/admin/products/{id}/edit', 'PageController', 'editProduct'],
            ['POST', '/admin/products/{id}/edit', 'PageController', 'editProduct'],
            ['GET', '/admin/users', 'PageController', 'adminUsers'],
            ['GET', '/admin/orders', 'PageController', 'adminOrders'],
            ['GET', '/admin/cart', 'PageController', 'adminCart'],
            ['GET', '/admin/categories', 'PageController', 'adminCategories'],
            ['GET', '/admin/contact', 'PageController', 'editContactInfo'],
            ['POST', '/admin/contact', 'PageController', 'editContactInfo'],
            ['GET', '/admin/banking', 'PageController', 'editBankingDetails'],
            ['POST', '/admin/banking', 'PageController', 'editBankingDetails'],
            ['GET', '/admin/developer-payment', 'PageController', 'developerPayment'],
            ['POST', '/admin/developer-payment', 'PageController', 'developerPayment'],
            
            // API Routes - Auth
            ['POST', '/api/auth/token', 'AuthController', 'login'],
            ['POST', '/api/auth/signup', 'AuthController', 'signup'],
            ['POST', '/api/auth/logout', 'AuthController', 'logout'],
            ['GET', '/api/auth/me', 'AuthController', 'me'],
            ['POST', '/api/auth/token/refresh', 'AuthController', 'refreshToken'],
            ['POST', '/api/auth/password/reset', 'AuthController', 'requestPasswordReset'],
            ['POST', '/api/auth/password/reset/confirm', 'AuthController', 'resetPassword'],

            // API Routes - Product
            ['GET', '/api/products', 'ProductController', 'index'],
            ['GET', '/api/products/{id}', 'ProductController', 'show'],
            ['GET', '/api/categories', 'ProductController', 'categories'],
            ['GET', '/api/categories/{id}/products', 'ProductController', 'productsByCategory'],

            // API Routes - Cart
            ['GET', '/api/cart', 'CartController', 'index'],
            ['POST', '/api/cart/add', 'CartController', 'add'],
            ['PUT', '/api/cart/{id}/update', 'CartController', 'update'],
            ['POST', '/api/cart/{id}/delete', 'CartController', 'remove'],

            // API Routes - Order
            ['GET', '/api/orders', 'OrderController', 'index'],
            ['GET', '/api/orders/{id}', 'OrderController', 'show'],
            ['POST', '/api/orders/create', 'OrderController', 'create'],

            // API Routes - Admin
            ['GET', '/api/admin/dashboard', 'AdminController', 'dashboard'],
            ['GET', '/api/admin/users', 'AdminController', 'manageUsers'],
            ['POST', '/api/admin/users/{id}/toggle', 'AdminController', 'toggleUserActive'],
            ['GET', '/api/admin/products', 'AdminController', 'manageProducts'],
            ['POST', '/api/admin/products', 'AdminController', 'saveProduct'],
            ['POST', '/api/admin/products/{id}', 'AdminController', 'saveProduct'],
            ['DELETE', '/api/admin/products/{id}', 'AdminController', 'deleteProduct'],
            ['GET', '/api/admin/categories', 'AdminController', 'manageCategories'],
            ['POST', '/api/admin/categories', 'AdminController', 'saveCategory'],
            ['POST', '/api/admin/categories/{id}', 'AdminController', 'saveCategory'],
            ['GET', '/api/admin/orders', 'AdminController', 'manageOrders'],
            ['POST', '/api/admin/orders/{id}/update', 'AdminController', 'updateOrderStatus'],
            ['DELETE', '/api/admin/orders/{id}', 'AdminController', 'deleteOrder'],
            ['GET', '/api/admin/contact-info', 'AdminController', 'getContactInfo'],
            ['POST', '/api/admin/contact-info', 'AdminController', 'updateContactInfo'],
            ['GET', '/api/admin/banking-details', 'AdminController', 'getBankingDetails'],
            ['POST', '/api/admin/banking-details', 'AdminController', 'updateBankingDetails'],
            ['GET', '/api/admin/proofs/pending', 'AdminController', 'getPendingProofs'],
            ['POST', '/api/admin/proofs/{id}/update', 'AdminController', 'updateProofStatus'],
            ['GET', '/api/admin/developer-payment', 'AdminController', 'getDeveloperPaymentInfo'],
        ];
        
        foreach ($routes as $route) {
            [$method, $pattern, $controller, $action] = $route;
            
            if ($this->matchRoute($uri, $pattern, $method)) {
                $params = $this->extractParams($uri, $pattern);
                $this->handleController($controller, $action, $params);
                return;
            }
        }
        
        // Handle file uploads for proof of payment
        if ($uri === '/api/proof-of-payment/upload' && $this->requestMethod === 'POST') {
            $this->handleProofUpload();
            return;
        }
        
        // Static files and fallback
        $this->handleStaticOrFallback();
    }
    
    /**
     * Match route pattern
     */
    private function matchRoute($uri, $pattern, $method) {
        if ($method !== $this->requestMethod) {
            return false;
        }
        
        // Convert pattern to regex
        $regex = str_replace('{id}', '([0-9]+)', $pattern);
        $regex = str_replace('{proof_id}', '([0-9]+)', $regex);
        $regex = '#^' . $regex . '$#';
        
        return preg_match($regex, $uri);
    }
    
    /**
     * Extract parameters from URI
     */
    private function extractParams($uri, $pattern) {
        $params = [];
        
        preg_match_all('/\{([^}]+)\}/', $pattern, $matches);
        $paramNames = $matches[1];
        
        $regex = str_replace('{id}', '([0-9]+)', $pattern);
        $regex = str_replace('{proof_id}', '([0-9]+)', $regex);
        $regex = '#^' . $regex . '$#';
        
        if (preg_match($regex, $uri, $uriMatches)) {
            array_shift($uriMatches); // Remove full match
            foreach ($paramNames as $index => $name) {
                $params[$name] = $uriMatches[$index] ?? null;
            }
        }
        
        return $params;
    }
    
    /**
     * Handle controller action
     */
    private function handleController($controllerName, $action, $params = []) {
        // Start output buffering for API requests
        if (strpos($this->requestUri, '/api/') === 0) {
            ob_start();
            ini_set('display_errors', 0);
        }

        $controller = new $controllerName();

        if (method_exists($controller, $action)) {
            // Use array_values to convert associative array to positional array
            // This prevents PHP 8+ from trying to use named parameters
            call_user_func_array([$controller, $action], array_values($params));
        } else {
            jsonResponse(['error' => 'Action not found'], 404);
        }
    }
    
    /**
     * Handle proof of payment upload
     */
    private function handleProofUpload() {
        requireAuth();
        $user = getCurrentUser();
        
        $orderId = $_POST['order_id'] ?? null;
        
        if (!$orderId) {
            jsonResponse(['error' => 'Order ID required'], 400);
        }
        
        if (!isset($_FILES['proof']) || $_FILES['proof']['error'] !== UPLOAD_ERR_OK) {
            jsonResponse(['error' => 'No file uploaded or upload error'], 400);
        }
        
        $file = $_FILES['proof'];
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx'];
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        if (!in_array($extension, $allowedExtensions)) {
            jsonResponse(['error' => 'Invalid file type'], 400);
        }
        
        if ($file['size'] > MAX_UPLOAD_SIZE) {
            jsonResponse(['error' => 'File too large'], 400);
        }
        
        $filename = uniqid() . '.' . $extension;
        $destination = UPLOAD_DIR . 'proof_of_payment/' . $filename;
        
        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            jsonResponse(['error' => 'Failed to save file'], 500);
        }
        
        $proofModel = new ProofOfPayment();
        $proofPath = 'proof_of_payment/' . $filename;
        
        $isImage = in_array($extension, ['jpg', 'jpeg', 'png']);
        
        $proofId = $proofModel->createProof(
            $orderId,
            $user['id'],
            $isImage ? $proofPath : null,
            !$isImage ? $proofPath : null
        );
        
        // Send confirmation email
        sendProofOfPaymentConfirmation($user['email'], $orderId, $file['name']);
        
        jsonResponse(['success' => true, 'proof_id' => $proofId], 200);
    }
    
    /**
     * Handle static files or show 404
     */
    private function handleStaticOrFallback() {
        $uri = $this->requestUri;

        // Check for uploaded files
        if (strpos($uri, '/uploads/') === 0) {
            $filePath = __DIR__ . '/..' . $uri;
            if (file_exists($filePath)) {
                $this->serveStaticFile($filePath);
            }
        }

        // Check for static assets
        if (strpos($uri, '/assets/') === 0) {
            $filePath = __DIR__ . '/../public' . $uri;
            if (file_exists($filePath)) {
                $this->serveStaticFile($filePath);
            }
        }
        
        // API 404
        if (strpos($uri, '/api/') === 0) {
            jsonResponse(['error' => 'Endpoint not found'], 404);
        }
        
        // Serve main HTML for SPA
        $indexPath = __DIR__ . '/../public/index.html';
        if (file_exists($indexPath)) {
            $this->serveStaticFile($indexPath, 'text/html');
        } else {
            jsonResponse(['error' => 'Not found'], 404);
        }
    }
    
    /**
     * Serve static file
     */
    private function serveStaticFile($filePath, $contentType = null) {
        if (!file_exists($filePath)) {
            http_response_code(404);
            echo 'File not found';
            exit;
        }
        
        if ($contentType) {
            header('Content-Type: ' . $contentType);
        } else {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $contentType = finfo_file($finfo, $filePath);
            finfo_close($finfo);
            header('Content-Type: ' . $contentType);
        }
        
        readfile($filePath);
        exit;
    }
    
    /**
     * Handle CORS preflight
     */
    private function handleCorsPreflight() {
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
        if (in_array($origin, CORS_ALLOWED_ORIGINS)) {
            header("Access-Control-Allow-Origin: $origin");
            header('Access-Control-Allow-Credentials: true');
            header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
            header('Access-Control-Allow-Headers: Content-Type, Authorization');
        }
        exit;
    }
}

// Run the router
$router = new Router();
$router->route();
