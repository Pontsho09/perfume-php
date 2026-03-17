<?php
/**
 * Admin Controller
 */

require_once __DIR__ . '/../Models/User.php';
require_once __DIR__ . '/../Models/Product.php';
require_once __DIR__ . '/../Models/Category.php';
require_once __DIR__ . '/../Models/Order.php';
require_once __DIR__ . '/../Models/CartItem.php';
require_once __DIR__ . '/../Models/ContactInfo.php';
require_once __DIR__ . '/../Models/BankingDetails.php';
require_once __DIR__ . '/../Models/ProofOfPayment.php';
require_once __DIR__ . '/../Models/DeveloperPayment.php';

class AdminController {
    private $userModel;
    private $productModel;
    private $categoryModel;
    private $orderModel;
    private $contactInfoModel;
    private $bankingDetailsModel;
    private $proofOfPaymentModel;
    private $developerPaymentModel;
    private $db;

    public function __construct() {
        $this->userModel = new User();
        $this->productModel = new Product();
        $this->categoryModel = new Category();
        $this->orderModel = new Order();
        $this->contactInfoModel = new ContactInfo();
        $this->bankingDetailsModel = new BankingDetails();
        $this->proofOfPaymentModel = new ProofOfPayment();
        $this->developerPaymentModel = new DeveloperPayment();
        $this->db = getDB();
    }
    
    /**
     * Dashboard
     */
    public function dashboard() {
        requireStaff();
        
        $totalProducts = $this->productModel->count();
        $totalOrders = $this->orderModel->count();
        $totalUsers = $this->userModel->count();
        $newOrdersCount = $this->orderModel->count(['status = ?'], ['pending']);
        $developersPay = $this->developerPaymentModel->calculatePay();
        $recentOrders = $this->orderModel->getRecent(5);
        
        jsonResponse([
            'total_products' => $totalProducts,
            'total_orders' => $totalOrders,
            'total_users' => $totalUsers,
            'new_orders_count' => $newOrdersCount,
            'developers_pay' => (float)$developersPay,
            'recent_orders' => $recentOrders
        ], 200);
    }
    
    /**
     * Manage users
     */
    public function manageUsers() {
        requireStaff();
        
        $users = $this->userModel->all('created_at DESC');
        
        $formattedUsers = array_map(function($user) {
            return [
                'id' => $user['id'],
                'username' => $user['username'],
                'email' => $user['email'],
                'first_name' => $user['first_name'],
                'last_name' => $user['last_name'],
                'is_active' => (bool)$user['is_active'],
                'is_staff' => (bool)$user['is_staff'],
                'created_at' => $user['created_at'],
                'last_login' => $user['last_login']
            ];
        }, $users);
        
        jsonResponse($formattedUsers, 200);
    }
    
    /**
     * Toggle user active status
     */
    public function toggleUserActive($userId) {
        requireStaff();
        
        $user = $this->userModel->find($userId);
        if (!$user) {
            jsonResponse(['error' => 'User not found'], 404);
        }
        
        $newStatus = $user['is_active'] ? 0 : 1;
        $this->userModel->update($userId, ['is_active' => $newStatus]);
        
        jsonResponse(['success' => true, 'is_active' => (bool)$newStatus], 200);
    }
    
    /**
     * Manage products
     */
    public function manageProducts() {
        requireStaff();
        
        $products = $this->productModel->all('created_at DESC');
        
        $formattedProducts = array_map(function($product) {
            return [
                'id' => $product['id'],
                'name' => $product['name'],
                'brand' => $product['brand'],
                'description' => $product['description'],
                'price' => (float)$product['price'],
                'image' => $product['image'] ? '/uploads/' . $product['image'] : null,
                'category_id' => $product['category_id']
            ];
        }, $products);
        
        jsonResponse($formattedProducts, 200);
    }
    
    /**
     * Create/Update product
     */
    public function saveProduct($productId = null) {
        requireStaff();
        
        $data = json_decode(file_get_contents('php://input'), true);
        
        // Handle file upload
        $imagePath = null;
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $imagePath = $this->uploadImage($_FILES['image']);
        }
        
        $productData = [
            'name' => $data['name'] ?? '',
            'brand' => $data['brand'] ?? '',
            'description' => $data['description'] ?? '',
            'price' => $data['price'] ?? 0,
            'category_id' => $data['category_id'] ?: null,
            'size_ml' => $data['size_ml'] ?: null,
            'weight_g' => $data['weight_g'] ?: null,
            'dimensions' => $data['dimensions'] ?? null,
            'color' => $data['color'] ?? null,
            'material' => $data['material'] ?? null,
            'notes' => $data['notes'] ?? null
        ];
        
        if ($imagePath) {
            $productData['image'] = $imagePath;
        }
        
        if ($productId) {
            // Update existing product
            $this->productModel->update($productId, $productData);
            jsonResponse(['success' => true, 'product_id' => $productId], 200);
        } else {
            // Create new product
            $newId = $this->productModel->insert($productData);
            jsonResponse(['success' => true, 'product_id' => $newId], 201);
        }
    }
    
    /**
     * Delete product
     */
    public function deleteProduct($productId) {
        requireStaff();
        
        $this->productModel->delete($productId);
        jsonResponse(['success' => true], 200);
    }
    
    /**
     * Manage categories
     */
    public function manageCategories() {
        requireStaff();
        
        $categories = $this->categoryModel->all('name');
        jsonResponse($categories, 200);
    }
    
    /**
     * Create/Update category
     */
    public function saveCategory($categoryId = null) {
        requireStaff();

        $data = json_decode(file_get_contents('php://input'), true);
        $name = trim($data['name'] ?? '');

        if (!$name) {
            jsonResponse(['error' => 'Category name is required'], 400);
        }

        // Check if category already exists (case-insensitive)
        $stmt = $this->db->prepare("SELECT id FROM categories WHERE LOWER(name) = LOWER(?)");
        $stmt->execute([$name]);
        $existingCategory = $stmt->fetch();

        if ($existingCategory) {
            // Category already exists
            jsonResponse(['exists' => true, 'category_id' => $existingCategory['id']], 200);
        }

        $slug = strtolower(str_replace(' ', '-', $name));
        
        // Create category directly using DB to avoid model issues
        if ($categoryId) {
            $stmt = $this->db->prepare("UPDATE categories SET name = ?, slug = ? WHERE id = ?");
            $stmt->execute([$name, $slug, $categoryId]);
            jsonResponse(['success' => true, 'category_id' => $categoryId], 200);
        } else {
            $stmt = $this->db->prepare("INSERT INTO categories (name, slug) VALUES (?, ?)");
            $stmt->execute([$name, $slug]);
            $newId = $this->db->lastInsertId();
            jsonResponse(['success' => true, 'category_id' => $newId], 200);
        }
    }
    
    /**
     * Manage orders
     */
    public function manageOrders() {
        requireStaff();
        
        $orders = $this->orderModel->all('created_at DESC');
        
        $formattedOrders = array_map(function($order) {
            return [
                'id' => $order['id'],
                'user_id' => $order['user_id'],
                'total' => (float)$order['total'],
                'status' => $order['status'],
                'delivery_method' => $order['delivery_method'],
                'payment_method' => $order['payment_method'],
                'customer_name' => $order['customer_name'],
                'created_at' => $order['created_at']
            ];
        }, $orders);
        
        jsonResponse($formattedOrders, 200);
    }
    
    /**
     * Update order status
     */
    public function updateOrderStatus($orderId) {
        try {
            // Clear any output buffers first
            while (ob_get_level()) {
                ob_end_clean();
            }

            requireStaff();

            // Support both JSON and form-encoded data
            $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
            if (strpos($contentType, 'application/json') !== false) {
                $data = json_decode(file_get_contents('php://input'), true);
            } else {
                $data = $_POST;
            }

            $status = $data['status'] ?? '';

            $validStatuses = ['pending', 'approved', 'shipped', 'delivered', 'cancelled'];
            if (!in_array($status, $validStatuses)) {
                jsonResponse(['error' => 'Invalid status', 'received' => $status, 'valid' => $validStatuses], 400);
            }

            // First check if order exists and get order details
            $checkStmt = $this->db->prepare("SELECT o.*, u.email as user_email, u.username FROM orders o JOIN users u ON o.user_id = u.id WHERE o.id = ?");
            $checkStmt->execute([$orderId]);
            $order = $checkStmt->fetch();

            if (!$order) {
                jsonResponse(['error' => 'Order not found', 'order_id' => $orderId], 404);
            }

            $oldStatus = $order['status'];

            // Update the order status
            $stmt = $this->db->prepare("UPDATE orders SET status = ? WHERE id = ?");
            $result = $stmt->execute([$status, $orderId]);

            if (!$result) {
                jsonResponse(['error' => 'Failed to update order status', 'order_id' => $orderId], 500);
            }

            // Send email if status changed to approved
            if ($oldStatus !== 'approved' && $status === 'approved') {
                $this->sendOrderApprovedEmail($order);
            }

            jsonResponse(['success' => true, 'order_id' => (int)$orderId, 'new_status' => $status], 200);
        } catch (\Exception $e) {
            jsonResponse(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Send order approved email
     */
    private function sendOrderApprovedEmail($order) {
        $subject = 'Order Approved - Order #' . $order['id'];
        $body = "
            <html>
            <head><style>body{font-family:Arial,sans-serif;}</style></head>
            <body>
                <h2>Great News! Your Order Has Been Approved</h2>
                <p>Dear {$order['customer_name'] ?? $order['username']},</p>
                <p>We're pleased to inform you that your order has been approved and is being processed.</p>
                <p><strong>Order Number:</strong> #{$order['id']}</p>
                <p><strong>Total:</strong> R" . number_format($order['total'], 2) . "</p>
                <p><strong>Status:</strong> Approved</p>
                <p>We'll notify you once your order has been shipped.</p>
                <br>
                <p>Thank you for shopping with " . APP_NAME . "!</p>
                <p>Best regards,<br>The " . APP_NAME . " Team</p>
            </body>
            </html>
        ";

        sendEmail($order['user_email'], $subject, $body);
    }
    
    /**
     * Delete order
     */
    public function deleteOrder($orderId) {
        requireStaff();
        
        $this->orderModel->delete($orderId);
        jsonResponse(['success' => true], 200);
    }
    
    /**
     * Get contact info
     */
    public function getContactInfo() {
        requireStaff();
        
        $contactInfo = $this->contactInfoModel->get();
        jsonResponse($contactInfo ?: [], 200);
    }
    
    /**
     * Update contact info
     */
    public function updateContactInfo() {
        requireStaff();
        
        $data = json_decode(file_get_contents('php://input'), true);
        $this->contactInfoModel->updateInfo($data);
        jsonResponse(['success' => true], 200);
    }
    
    /**
     * Get banking details
     */
    public function getBankingDetails() {
        requireStaff();
        
        $bankingDetails = $this->bankingDetailsModel->get();
        jsonResponse($bankingDetails ?: [], 200);
    }
    
    /**
     * Update banking details
     */
    public function updateBankingDetails() {
        requireStaff();
        
        $data = json_decode(file_get_contents('php://input'), true);
        $this->bankingDetailsModel->updateDetails($data);
        jsonResponse(['success' => true], 200);
    }
    
    /**
     * Get pending proofs of payment
     */
    public function getPendingProofs() {
        requireStaff();
        
        $proofs = $this->proofOfPaymentModel->getPending();
        jsonResponse($proofs, 200);
    }
    
    /**
     * Update proof status
     */
    public function updateProofStatus($proofId) {
        requireStaff();
        
        $data = json_decode(file_get_contents('php://input'), true);
        $status = $data['status'] ?? 'pending';
        $notes = $data['notes'] ?? null;
        
        $this->proofOfPaymentModel->updateStatus($proofId, $status, $notes);
        jsonResponse(['success' => true], 200);
    }
    
    /**
     * Get developer payment info
     */
    public function getDeveloperPaymentInfo() {
        requireStaff();
        
        $developersPay = $this->developerPaymentModel->calculatePay();
        $recentPayments = $this->developerPaymentModel->getRecent(10);
        
        jsonResponse([
            'developers_pay' => (float)$developersPay,
            'recent_payments' => $recentPayments
        ], 200);
    }
    
    /**
     * Upload image helper
     */
    private function uploadImage($file) {
        $allowedTypes = ALLOWED_IMAGE_TYPES;
        
        if (!in_array($file['type'], $allowedTypes)) {
            return null;
        }
        
        if ($file['size'] > MAX_UPLOAD_SIZE) {
            return null;
        }
        
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = uniqid() . '.' . $extension;
        $destination = UPLOAD_DIR . 'product_images/' . $filename;
        
        if (move_uploaded_file($file['tmp_name'], $destination)) {
            return 'product_images/' . $filename;
        }
        
        return null;
    }
}
