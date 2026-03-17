<?php
/**
 * Debug Order Status Update API
 * This script tests the order status update endpoint
 */

require_once 'config/config.php';
require_once 'src/Helpers/Database.php';
require_once 'src/Helpers/Auth.php';

// Simulate being logged in as admin
session_start();
$_SESSION['user_id'] = 1;
$_SESSION['username'] = 'admin';
$_SESSION['is_staff'] = 1;
$_SESSION['user_data'] = [
    'id' => 1,
    'username' => 'admin',
    'email' => 'admin@essence.com',
    'first_name' => 'Admin',
    'last_name' => 'User',
    'is_staff' => 1,
    'is_active' => 1,
    'is_superuser' => 1
];

// Simulate the request
$_SERVER['REQUEST_URI'] = '/api/admin/orders/1/update';
$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['CONTENT_TYPE'] = 'application/x-www-form-urlencoded';

// Simulate POST data
$_POST = ['status' => 'approved'];

echo "=== Testing Order Status Update ===\n\n";

try {
    // Load the controller
    require_once 'src/Controllers/AdminController.php';
    
    $adminController = new AdminController();
    
    echo "Before calling updateOrderStatus\n";
    
    // Call the method directly
    ob_start();
    $adminController->updateOrderStatus(1);
    $output = ob_get_clean();
    
    echo "Output: " . $output . "\n";
    
} catch (Exception $e) {
    echo "Exception: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n";
    echo "Trace:\n" . $e->getTraceAsString() . "\n";
}
