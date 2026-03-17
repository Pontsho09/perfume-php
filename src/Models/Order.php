<?php
/**
 * Order Model
 */

require_once __DIR__ . '/BaseModel.php';

class Order extends BaseModel {
    protected $table = 'orders';
    
    /**
     * Get user's orders
     */
    public function getUserOrders($userId, $limit = null) {
        $sql = "SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC";
        if ($limit) {
            $sql .= " LIMIT $limit";
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }
    
    /**
     * Get order with items
     */
    public function findWithItems($orderId) {
        $order = $this->find($orderId);
        if (!$order) {
            return null;
        }
        
        $orderItem = new OrderItem();
        $order['items'] = $orderItem->getOrderItems($orderId);
        
        return $order;
    }
    
    /**
     * Create order from cart
     */
    public function createFromCart($userId, $customerName, $customerEmail, $shippingAddress, $deliveryMethod = 'shipping', $paymentMethod = 'eft') {
        $cartItem = new CartItem();
        $cartItems = $cartItem->getUserCart($userId);
        
        if (empty($cartItems)) {
            return ['success' => false, 'error' => 'Cart is empty'];
        }
        
        // Calculate total
        $total = 0;
        foreach ($cartItems as $item) {
            $total += $item['price'] * $item['quantity'];
        }
        
        // Create order
        $orderId = $this->insert([
            'user_id' => $userId,
            'total' => $total,
            'delivery_method' => $deliveryMethod,
            'payment_method' => $paymentMethod,
            'customer_name' => $customerName,
            'customer_email' => $customerEmail,
            'shipping_address' => $shippingAddress,
            'status' => 'pending'
        ]);
        
        // Create order items
        $orderItem = new OrderItem();
        foreach ($cartItems as $item) {
            $orderItem->insert([
                'order_id' => $orderId,
                'product_id' => $item['product_id'],
                'quantity' => $item['quantity'],
                'price' => $item['price']
            ]);
        }
        
        // Clear cart
        $cartItem->clearCart($userId);
        
        return ['success' => true, 'order_id' => $orderId, 'total' => $total];
    }
    
    /**
     * Update order status
     */
    public function updateStatus($orderId, $status) {
        return $this->update($orderId, ['status' => $status]);
    }
    
    /**
     * Get orders by status
     */
    public function getByStatus($status) {
        return $this->where(['status = ?'], [$status], 'created_at DESC');
    }
    
    /**
     * Get recent orders for dashboard
     */
    public function getRecent($limit = 5) {
        return $this->all('created_at DESC');
    }
    
    /**
     * Get order statistics
     */
    public function getStatistics() {
        $stmt = $this->db->query("
            SELECT 
                COUNT(*) as total_orders,
                SUM(total) as total_revenue,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count,
                SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_count,
                SUM(CASE WHEN status = 'shipped' THEN 1 ELSE 0 END) as shipped_count,
                SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as delivered_count
            FROM orders
        ");
        return $stmt->fetch();
    }
}
