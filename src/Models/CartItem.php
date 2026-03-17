<?php
/**
 * CartItem Model
 */

require_once __DIR__ . '/BaseModel.php';

class CartItem extends BaseModel {
    protected $table = 'cart_items';
    
    /**
     * Get cart items for user
     */
    public function getUserCart($userId) {
        $stmt = $this->db->prepare("
            SELECT ci.*, p.name, p.brand, p.description, p.price, p.image, 
                   p.size_ml, p.weight_g, p.dimensions, p.color, p.material, p.notes,
                   c.name as category_name
            FROM cart_items ci
            JOIN products p ON ci.product_id = p.id
            LEFT JOIN categories c ON p.category_id = c.id
            WHERE ci.user_id = ?
            ORDER BY ci.created_at
        ");
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }
    
    /**
     * Add item to cart
     */
    public function addToCart($userId, $productId, $quantity = 1) {
        // Check if item already exists
        $existing = $this->where(['user_id = ? AND product_id = ?'], [$userId, $productId]);
        
        if ($existing) {
            // Update quantity
            $itemId = $existing[0]['id'];
            $newQuantity = $existing[0]['quantity'] + $quantity;
            return $this->update($itemId, ['quantity' => $newQuantity]);
        }
        
        // Create new cart item
        return $this->insert([
            'user_id' => $userId,
            'product_id' => $productId,
            'quantity' => $quantity
        ]);
    }
    
    /**
     * Update cart item quantity
     */
    public function updateQuantity($itemId, $userId, $quantity) {
        return $this->update($itemId, [
            'quantity' => $quantity
        ]);
    }
    
    /**
     * Remove item from cart
     */
    public function removeFromCart($itemId, $userId) {
        $item = $this->find($itemId);
        if ($item && $item['user_id'] == $userId) {
            return $this->delete($itemId);
        }
        return false;
    }
    
    /**
     * Clear user's cart
     */
    public function clearCart($userId) {
        $stmt = $this->db->prepare("DELETE FROM cart_items WHERE user_id = ?");
        $stmt->execute([$userId]);
        return $stmt->rowCount();
    }
    
    /**
     * Get cart total
     */
    public function getCartTotal($userId) {
        $stmt = $this->db->prepare("
            SELECT SUM(p.price * ci.quantity) as total
            FROM cart_items ci
            JOIN products p ON ci.product_id = p.id
            WHERE ci.user_id = ?
        ");
        $stmt->execute([$userId]);
        $result = $stmt->fetch();
        return (float)($result['total'] ?? 0);
    }
}
