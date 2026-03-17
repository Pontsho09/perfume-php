<?php
require_once 'config/config.php';
require_once 'src/Helpers/Database.php';
require_once 'src/Helpers/Auth.php';
require_once 'src/Helpers/Template.php';

// Initialize session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$t = Template::getInstance();

echo "=== Testing shop.html rendering ===\n\n";

$data = [
    'title' => 'Shop',
    'user' => ['username' => 'testuser', 'cartitem_set' => ['count' => 0], 'is_staff' => false, 'is_authenticated' => true],
    'products' => [
        [
            'id' => 1, 
            'name' => 'Test Product', 
            'brand' => 'Test Brand', 
            'price' => 100.00, 
            'description' => 'Test description',
            'category' => ['name' => 'Test Category'],
            'image' => ['url' => '/test.jpg'],
        ],
    ],
    'categories' => [['id' => 1, 'name' => 'Test Category']],
    'selected_category_id' => null,
    'contact_info' => [
        'address' => '123 Main St',
        'city' => 'Johannesburg',
        'state' => 'Gauteng',
        'zip_code' => '2000',
        'email' => 'info@essence.com',
        'phone' => '+27 11 123 4567',
    ],
];

try {
    $result = $t->render('shop', $data);
    
    echo "Result length: " . strlen($result) . "\n";
    
    // Find the content section
    if (preg_match('/<div class="container mx-auto px-6 py-12">(.*?)<\/div>\s*<!-- Footer -->/s', $result, $matches)) {
        echo "\n=== Content section (first 1000 chars) ===\n";
        echo substr($matches[1], 0, 1000) . "\n";
        echo "\n=== Content section (last 1000 chars) ===\n";
        echo substr($matches[1], -1000) . "\n";
    }
    
    echo "\n=== Checks ===\n";
    echo "Contains 'Test Product': " . (strpos($result, 'Test Product') !== false ? 'YES' : 'NO') . "\n";
    echo "Contains 'Test Category': " . (strpos($result, 'Test Category') !== false ? 'YES' : 'NO') . "\n";
    echo "Contains 'R100.00': " . (strpos($result, 'R100.00') !== false ? 'YES' : 'NO') . "\n";
    echo "Contains '{{ product.name }}': " . (strpos($result, '{{ product.name }}') !== false ? 'YES (NOT PROCESSED)' : 'NO') . "\n";
    echo "Contains 'No products available': " . (strpos($result, 'No products available') !== false ? 'YES (EMPTY)' : 'NO') . "\n";
    echo "Contains 'Welcome': " . (strpos($result, 'Welcome') !== false ? 'YES' : 'NO') . "\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Trace: " . $e->getTraceAsString() . "\n";
}
