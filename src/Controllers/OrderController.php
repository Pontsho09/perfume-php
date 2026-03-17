<?php
/**
 * Order Controller
 */

require_once __DIR__ . '/../Models/Order.php';
require_once __DIR__ . '/../Models/OrderItem.php';
require_once __DIR__ . '/../Models/CartItem.php';

class OrderController {
    private $orderModel;
    private $orderItemModel;
    
    public function __construct() {
        $this->orderModel = new Order();
        $this->orderItemModel = new OrderItem();
    }
    
    /**
     * Get user's orders
     */
    public function index() {
        requireAuth();
        $user = getCurrentUser();
        
        $orders = $this->orderModel->getUserOrders($user['id']);
        
        // Format orders
        $formattedOrders = array_map(function($order) {
            return [
                'id' => $order['id'],
                'user_id' => $order['user_id'],
                'total' => (float)$order['total'],
                'status' => $order['status'],
                'delivery_method' => $order['delivery_method'],
                'payment_method' => $order['payment_method'],
                'customer_name' => $order['customer_name'],
                'customer_email' => $order['customer_email'],
                'shipping_address' => $order['shipping_address'],
                'created_at' => $order['created_at'],
                'updated_at' => $order['updated_at']
            ];
        }, $orders);
        
        jsonResponse($formattedOrders, 200);
    }
    
    /**
     * Get single order
     */
    public function show($orderId) {
        requireAuth();
        $user = getCurrentUser();
        
        $order = $this->orderModel->findWithItems($orderId);
        
        if (!$order || $order['user_id'] != $user['id']) {
            jsonResponse(['error' => 'Order not found'], 404);
        }
        
        // Format order with items
        $formattedOrder = [
            'id' => $order['id'],
            'user_id' => $order['user_id'],
            'total' => (float)$order['total'],
            'status' => $order['status'],
            'delivery_method' => $order['delivery_method'],
            'payment_method' => $order['payment_method'],
            'customer_name' => $order['customer_name'],
            'customer_email' => $order['customer_email'],
            'shipping_address' => $order['shipping_address'],
            'created_at' => $order['created_at'],
            'updated_at' => $order['updated_at'],
            'items' => array_map(function($item) {
                return [
                    'id' => $item['id'],
                    'product_id' => $item['product_id'],
                    'quantity' => (int)$item['quantity'],
                    'price' => (float)$item['price'],
                    'product_name' => $item['product_name'],
                    'product_brand' => $item['product_brand'],
                    'product_description' => $item['product_description'],
                    'product_price' => (float)$item['product_price'],
                    'product_image' => $item['product_image'] ? '/uploads/' . $item['product_image'] : null,
                    'product_size_ml' => $item['product_size_ml'],
                    'product_weight_g' => $item['product_weight_g'],
                    'product_dimensions' => $item['product_dimensions'],
                    'product_color' => $item['product_color'],
                    'product_material' => $item['product_material'],
                    'product_notes' => $item['product_notes'],
                    'product_category' => $item['product_category']
                ];
            }, $order['items'])
        ];
        
        jsonResponse($formattedOrder, 200);
    }
    
    /**
     * Create order
     */
    public function create() {
        requireAuth();
        $user = getCurrentUser();
        
        $data = json_decode(file_get_contents('php://input'), true);
        $customerName = $data['customer_name'] ?? '';
        $customerEmail = $data['customer_email'] ?? '';
        $shippingAddress = $data['shipping_address'] ?? '';
        $deliveryMethod = $data['delivery_method'] ?? 'shipping';
        $paymentMethod = $data['payment_method'] ?? 'eft';
        
        if (!$customerName || !$customerEmail || !$shippingAddress) {
            jsonResponse(['error' => 'Missing required fields'], 400);
        }
        
        // Validate delivery method
        $validDeliveryMethods = ['shipping', 'pickup', 'pep_paxi'];
        if (!in_array($deliveryMethod, $validDeliveryMethods)) {
            $deliveryMethod = 'shipping';
        }
        
        // Validate payment method
        $validPaymentMethods = ['eft', 'bobpay'];
        if (!in_array($paymentMethod, $validPaymentMethods)) {
            $paymentMethod = 'eft';
        }
        
        $result = $this->orderModel->createFromCart(
            $user['id'],
            $customerName,
            $customerEmail,
            $shippingAddress,
            $deliveryMethod,
            $paymentMethod
        );
        
        if (!$result['success']) {
            jsonResponse(['error' => $result['error']], 400);
        }
        
        // Get the created order
        $order = $this->orderModel->findWithItems($result['order_id']);
        
        // Send order confirmation email
        sendOrderConfirmation($customerEmail, $order);
        
        // Format response
        $formattedOrder = [
            'id' => $order['id'],
            'total' => (float)$order['total'],
            'status' => $order['status'],
            'delivery_method' => $order['delivery_method'],
            'payment_method' => $order['payment_method'],
            'customer_name' => $order['customer_name'],
            'customer_email' => $order['customer_email'],
            'shipping_address' => $order['shipping_address'],
            'created_at' => $order['created_at'],
            'items' => array_map(function($item) {
                return [
                    'id' => $item['id'],
                    'product_id' => $item['product_id'],
                    'quantity' => (int)$item['quantity'],
                    'price' => (float)$item['price'],
                    'product_name' => $item['product_name']
                ];
            }, $order['items'])
        ];
        
        jsonResponse($formattedOrder, 201);
    }
}
