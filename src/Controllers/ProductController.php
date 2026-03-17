<?php
/**
 * Product Controller
 */

require_once __DIR__ . '/../Models/Product.php';
require_once __DIR__ . '/../Models/Category.php';

class ProductController {
    private $productModel;
    private $categoryModel;
    
    public function __construct() {
        $this->productModel = new Product();
        $this->categoryModel = new Category();
    }
    
    /**
     * Get all products
     */
    public function index() {
        $categoryId = $_GET['category_id'] ?? null;
        $products = $this->productModel->getAll($categoryId);
        
        // Format products for API response
        $formattedProducts = array_map(function($product) {
            return [
                'id' => $product['id'],
                'name' => $product['name'],
                'brand' => $product['brand'],
                'description' => $product['description'],
                'price' => (float)$product['price'],
                'image' => $product['image'] ? '/uploads/' . $product['image'] : null,
                'size_ml' => $product['size_ml'],
                'weight_g' => $product['weight_g'],
                'dimensions' => $product['dimensions'],
                'color' => $product['color'],
                'material' => $product['material'],
                'notes' => $product['notes'],
                'category_id' => $product['category_id'],
                'created_at' => $product['created_at'],
                'updated_at' => $product['updated_at']
            ];
        }, $products);
        
        jsonResponse($formattedProducts, 200);
    }
    
    /**
     * Get single product
     */
    public function show($id) {
        $product = $this->productModel->findWithCategory($id);
        
        if (!$product) {
            jsonResponse(['error' => 'Product not found'], 404);
        }
        
        jsonResponse([
            'id' => $product['id'],
            'name' => $product['name'],
            'brand' => $product['brand'],
            'description' => $product['description'],
            'price' => (float)$product['price'],
            'image' => $product['image'] ? '/uploads/' . $product['image'] : null,
            'size_ml' => $product['size_ml'],
            'weight_g' => $product['weight_g'],
            'dimensions' => $product['dimensions'],
            'color' => $product['color'],
            'material' => $product['material'],
            'notes' => $product['notes'],
            'category_id' => $product['category_id'],
            'category_name' => $product['category_name'],
            'category_slug' => $product['category_slug']
        ], 200);
    }
    
    /**
     * Get all categories
     */
    public function categories() {
        $categories = $this->categoryModel->getAllWithCount();
        
        jsonResponse($categories, 200);
    }
    
    /**
     * Get products by category
     */
    public function productsByCategory($categoryId) {
        $products = $this->productModel->getAll($categoryId);
        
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
}
