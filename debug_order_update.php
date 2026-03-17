<?php
/**
 * Debug Order Status Update - Direct API Test
 */

// Enable all error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Simulate the request before loading config
$_SERVER['REQUEST_URI'] = '/api/admin/orders/1/update';
$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['CONTENT_TYPE'] = 'application/x-www-form-urlencoded';
$_POST = ['status' => 'approved'];

// Start session first
session_name('essence_session');
session_set_cookie_params([
    'lifetime' => 120 * 60,
    'path' => '/',
    'domain' => '',
    'secure' => false,
    'httponly' => true,
    'samesite' => 'Lax'
]);
session_start();

// Simulate logged-in admin user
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

echo "<h2>Debug Order Status Update</h2>";

try {
    // Load config and dependencies
    require_once 'config/config.php';
    require_once 'src/Helpers/Database.php';
    require_once 'src/Helpers/Auth.php';
    require_once 'src/Controllers/AdminController.php';
    
    echo "<h3>1. Config loaded successfully</h3>";
    
    // Check authentication
    echo "<h3>2. Authentication Check</h3>";
    $user = getCurrentUser();
    if ($user) {
        echo "User: " . htmlspecialchars($user['username']) . " (ID: {$user['id']})<br>";
        echo "Is staff: " . ($user['is_staff'] ? 'YES' : 'NO') . "<br>";
    } else {
        echo "ERROR: No user found<br>";
    }
    
    // Test requireStaff
    echo "<h3>3. Testing requireStaff()</h3>";
    try {
        requireStaff();
        echo "requireStaff() passed<br>";
    } catch (Exception $e) {
        echo "requireStaff() failed: " . htmlspecialchars($e->getMessage()) . "<br>";
    }
    
    // Test database connection
    echo "<h3>4. Database Check</h3>";
    try {
        $db = getDB();
        echo "Database connected<br>";
        
        // Check if order exists
        $stmt = $db->prepare("SELECT id, status FROM orders WHERE id = ?");
        $stmt->execute([1]);
        $order = $stmt->fetch();
        if ($order) {
            echo "Order #1 exists, current status: " . htmlspecialchars($order['status']) . "<br>";
        } else {
            echo "WARNING: Order #1 does not exist<br>";
        }
    } catch (Exception $e) {
        echo "Database error: " . htmlspecialchars($e->getMessage()) . "<br>";
    }
    
    // Test the actual update
    echo "<h3>5. Testing Order Update</h3>";
    try {
        $db = getDB();
        $stmt = $db->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $result = $stmt->execute(['approved', 1]);
        
        if ($result) {
            echo "Update executed successfully<br>";
            echo "Rows affected: " . $stmt->rowCount() . "<br>";
            
            // Verify the update
            $stmt = $db->prepare("SELECT status FROM orders WHERE id = ?");
            $stmt->execute([1]);
            $order = $stmt->fetch();
            echo "New status: " . htmlspecialchars($order['status']) . "<br>";
        } else {
            echo "Update failed<br>";
        }
    } catch (Exception $e) {
        echo "Update error: " . htmlspecialchars($e->getMessage()) . "<br>";
        echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
    }
    
    echo "<h3>6. Testing Full Controller Method</h3>";
    echo "<pre>";
    ob_start();
    try {
        $adminController = new AdminController();
        $adminController->updateOrderStatus(1);
    } catch (Exception $e) {
        echo "Controller error: " . $e->getMessage() . "\n";
        echo $e->getTraceAsString();
    }
    $output = ob_get_clean();
    echo "Output: " . htmlspecialchars($output) . "</pre>";
    
} catch (Exception $e) {
    echo "<h3>Fatal Error</h3>";
    echo "<strong>" . htmlspecialchars($e->getMessage()) . "</strong><br>";
    echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
}

echo "<hr>";
echo "<a href='/admin/orders'>Back to Admin Orders</a>";
