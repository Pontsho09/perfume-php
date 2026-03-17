<?php
/**
 * Debug Login Script
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/src/Helpers/Database.php';
require_once __DIR__ . '/src/Helpers/Auth.php';
require_once __DIR__ . '/src/Models/User.php';

echo "<h2>Login Debug Test</h2>";

// Test database connection
try {
    $db = getDB();
    echo "<p>✓ Database connection successful</p>";
    
    // Check if users table exists and has data
    $stmt = $db->query("SELECT id, username, email, is_active FROM users LIMIT 5");
    $users = $stmt->fetchAll();
    echo "<p>✓ Found " . count($users) . " users in database</p>";
    
    foreach ($users as $user) {
        echo "<p>User: " . htmlspecialchars($user['username']) . " (Active: " . ($user['is_active'] ? 'Yes' : 'No') . ")</p>";
    }
    
    // Test authenticate with admin user
    echo "<hr><h3>Testing Authentication</h3>";
    $userModel = new User();
    
    // Try to authenticate admin
    $authenticatedUser = $userModel->authenticate('admin', 'admin123');
    
    if ($authenticatedUser) {
        echo "<p>✓ Authentication successful for admin!</p>";
        echo "<p>User ID: " . $authenticatedUser['id'] . "</p>";
        echo "<p>Username: " . htmlspecialchars($authenticatedUser['username']) . "</p>";
        echo "<p>Email: " . htmlspecialchars($authenticatedUser['email']) . "</p>";
        echo "<p>Is Staff: " . ($authenticatedUser['is_staff'] ? 'Yes' : 'No') . "</p>";
        echo "<p>Is Active: " . ($authenticatedUser['is_active'] ? 'Yes' : 'No') . "</p>";
    } else {
        echo "<p>✗ Authentication failed for admin</p>";
        
        // Check if admin user exists
        $stmt = $db->prepare("SELECT id, username, email, password_hash, is_active FROM users WHERE username = ? OR email = ?");
        $stmt->execute(['admin', 'admin']);
        $adminUser = $stmt->fetch();
        
        if ($adminUser) {
            echo "<p>Admin user found in database:</p>";
            echo "<p>- ID: " . $adminUser['id'] . "</p>";
            echo "<p>- Username: " . htmlspecialchars($adminUser['username']) . "</p>";
            echo "<p>- Email: " . htmlspecialchars($adminUser['email']) . "</p>";
            echo "<p>- Is Active: " . ($adminUser['is_active'] ? 'Yes' : 'No') . "</p>";
            echo "<p>- Password Hash: " . substr($adminUser['password_hash'], 0, 20) . "...</p>";
            
            // Test password verification
            $passwordMatch = verifyPassword('admin123', $adminUser['password_hash']);
            echo "<p>- Password 'admin123' matches: " . ($passwordMatch ? 'Yes' : 'No') . "</p>";
        } else {
            echo "<p>Admin user not found in database!</p>";
        }
    }
    
} catch (Exception $e) {
    echo "<p>✗ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<hr><h3>Session Info</h3>";
echo "<p>Session ID: " . session_id() . "</p>";
echo "<p>Session Status: " . session_status() . "</p>";
if (isset($_SESSION['user_id'])) {
    echo "<p>Logged in user ID: " . $_SESSION['user_id'] . "</p>";
} else {
    echo "<p>Not logged in</p>";
}

echo "<hr><h3>POST Data</h3>";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "<pre>";
    var_dump($_POST);
    echo "</pre>";
} else {
    echo "<p>No POST data (this is a GET request)</p>";
}
?>

<hr><h3>Test Login Form</h3>
<form method="POST" action="/auth?mode=login">
    <input type="text" name="username" placeholder="Username" value="admin" required><br><br>
    <input type="password" name="password" placeholder="Password" value="admin123" required><br><br>
    <button type="submit">Login</button>
</form>
