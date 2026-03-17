<?php
/**
 * Cart Controller
 */

require_once __DIR__ . '/../Models/CartItem.php';
require_once __DIR__ . '/../Models/Product.php';

class CartController {
    private $cartItemModel;
    private $productModel;
    
    public function __construct() {
        $this->cartItemModel = new CartItem();
        $this->productModel = new Product();
    }
    
    /**
     * Get user's cart
     */
    public function index() {
        requireAuth();
        $user = getCurrentUser();
        
        $cartItems = $this->cartItemModel->getUserCart($user['id']);
        
        // Format cart items
        $formattedItems = array_map(function($item) {
            return [
                'id' => $item['id'],
                'product_id' => $item['product_id'],
                'quantity' => (int)$item['quantity'],
                'name' => $item['name'],
                'brand' => $item['brand'],
                'description' => $item['description'],
                'price' => (float)$item['price'],
                'image' => $item['image'] ? '/uploads/' . $item['image'] : null,
                'size_ml' => $item['size_ml'],
                'weight_g' => $item['weight_g'],
                'dimensions' => $item['dimensions'],
                'color' => $item['color'],
                'material' => $item['material'],
                'notes' => $item['notes'],
                'category' => $item['category_name']
            ];
        }, $cartItems);
        
        jsonResponse($formattedItems, 200);
    }
    
    /**
     * Add item to cart
     */
    public function add() {
        requireAuth();
        $user = getCurrentUser();

        // Support both JSON and form POST data
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        if (strpos($contentType, 'application/json') !== false) {
            $data = json_decode(file_get_contents('php://input'), true);
        } else {
            $data = $_POST;
            // Validate CSRF token for form submissions
            if (!isset($data['csrf_token']) || $data['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
                $_SESSION['flash_messages'][] = ['type' => 'error', 'message' => 'Invalid security token'];
                header('Location: /cart');
                exit;
            }
        }
        
        $productId = $data['product_id'] ?? null;
        $quantity = $data['quantity'] ?? 1;

        if (!$productId || !$quantity) {
            jsonResponse(['error' => 'Missing required fields'], 400);
        }

        // Verify product exists
        $product = $this->productModel->find($productId);
        if (!$product) {
            jsonResponse(['error' => 'Product not found'], 404);
        }

        $itemId = $this->cartItemModel->addToCart($user['id'], $productId, $quantity);

        // Redirect to cart for form submissions
        if (strpos($contentType, 'application/json') === false) {
            $_SESSION['flash_messages'][] = ['type' => 'success', 'message' => 'Product added to cart'];
            header('Location: /cart');
            exit;
        }

        jsonResponse(['success' => true, 'cart_item_id' => $itemId], 200);
    }
    
    /**
     * Update cart item quantity
     */
    public function update($itemId) {
        requireAuth();
        $user = getCurrentUser();
        
        $data = json_decode(file_get_contents('php://input'), true);
        $quantity = $data['quantity'] ?? null;
        
        if ($quantity === null) {
            jsonResponse(['error' => 'Missing quantity'], 400);
        }
        
        $this->cartItemModel->updateQuantity($itemId, $user['id'], $quantity);
        
        jsonResponse(['success' => true], 200);
    }
    
    /**
     * Remove item from cart
     */
    public function remove($itemId) {
        requireAuth();
        $user = getCurrentUser();
        
        $this->cartItemModel->removeFromCart($itemId, $user['id']);
        
        jsonResponse(['success' => true], 200);
    }
}
