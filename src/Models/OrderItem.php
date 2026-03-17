<?php
/**
 * OrderItem Model
 */

require_once __DIR__ . '/BaseModel.php';

class OrderItem extends BaseModel {
    protected $table = 'order_items';
    
    /**
     * Get order items with product details
     */
    public function getOrderItems($orderId) {
        $stmt = $this->db->prepare("
            SELECT oi.*, p.name as product_name, p.brand as product_brand, 
                   p.description as product_description, p.price as product_price,
                   p.image as product_image, p.size_ml as product_size_ml,
                   p.weight_g as product_weight_g, p.dimensions as product_dimensions,
                   p.color as product_color, p.material as product_material,
                   p.notes as product_notes, c.name as product_category
            FROM order_items oi
            LEFT JOIN products p ON oi.product_id = p.id
            LEFT JOIN categories c ON p.category_id = c.id
            WHERE oi.order_id = ?
        ");
        $stmt->execute([$orderId]);
        return $stmt->fetchAll();
    }
}
