<?php
/**
 * Product Model
 */

require_once __DIR__ . '/BaseModel.php';

class Product extends BaseModel {
    protected $table = 'products';
    
    /**
     * Get all products with optional category filter
     */
    public function getAll($categoryId = null, $orderBy = 'category_id, brand, name') {
        if ($categoryId) {
            return $this->where(['category_id = ?'], [$categoryId], $orderBy);
        }
        return $this->all($orderBy);
    }
    
    /**
     * Get products by brand
     */
    public function findByBrand($brand) {
        return $this->where(['brand = ?'], [$brand]);
    }
    
    /**
     * Search products
     */
    public function search($query) {
        $stmt = $this->db->prepare("
            SELECT * FROM products 
            WHERE name LIKE ? OR brand LIKE ? OR description LIKE ?
            ORDER BY name
        ");
        $searchTerm = "%{$query}%";
        $stmt->execute([$searchTerm, $searchTerm, $searchTerm]);
        return $stmt->fetchAll();
    }
    
    /**
     * Get product with category details
     */
    public function findWithCategory($id) {
        $stmt = $this->db->prepare("
            SELECT p.*, c.name as category_name, c.slug as category_slug 
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.id 
            WHERE p.id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
}
