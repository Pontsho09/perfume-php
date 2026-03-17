<?php
/**
 * Detailed Debug Script
 * Shows exactly what's happening with authentication
 */
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/src/Helpers/Database.php';
require_once __DIR__ . '/src/Helpers/Auth.php';
require_once __DIR__ . '/src/Models/User.php';

echo "<h2>Detailed Authentication Debug</h2>";
echo "<style>body{font-family:monospace;padding:20px;} pre{background:#f5f5f5;padding:10px;border-radius:4px;overflow-x:auto;} .success{color:green;} .error{color:red;} .info{color:blue;}</style>";

// Step 1: Check session
echo "<h3>1. Session Information</h3>";
echo "<p>Session status: " . session_status() . " (" . (session_status() === PHP_SESSION_ACTIVE ? 'ACTIVE' : 'INACTIVE') . ")</p>";
echo "<p>Session name: " . session_name() . "</p>";
echo "<p>Session ID: " . session_id() . "</p>";
echo "<pre>Session data:\n" . print_r($_SESSION, true) . "</pre>";

// Step 2: Check database users
echo "<h3>2. Database Users</h3>";
$db = getDB();
$stmt = $db->query("SELECT id, username, email, password_hash, is_staff, is_active FROM users");
$users = $stmt->fetchAll();
echo "<table border='1' cellpadding='10' style='border-collapse:collapse;'>";
echo "<tr><th>ID</th><th>Username</th><th>Email</th><th>password_hash (first 50 chars)</th><th>is_staff</th><th>is_active</th></tr>";
foreach ($users as $u) {
    echo "<tr>";
    echo "<td>{$u['id']}</td>";
    echo "<td>{$u['username']}</td>";
    echo "<td>{$u['email']}</td>";
    echo "<td>" . substr($u['password_hash'], 0, 50) . "...</td>";
    echo "<td>" . ($u['is_staff'] ? 'YES' : 'NO') . "</td>";
    echo "<td>" . ($u['is_active'] ? 'YES' : 'NO') . "</td>";
    echo "</tr>";
}
echo "</table>";

// Step 3: Test authentication
echo "<h3>3. Test Authentication</h3>";
echo "<form method='POST' style='margin:20px 0;padding:20px;border:1px solid #ccc;border-radius:4px;'>";
echo "<label>Username: <input type='text' name='test_username' value='admin' style='padding:5px;margin:5px;'></label><br>";
echo "<label>Password: <input type='password' name='test_password' style='padding:5px;margin:5px;'></label><br>";
echo "<button type='submit' style='padding:10px 20px;margin-top:10px;'>Test Login</button>";
echo "</form>";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['test_username'])) {
    $testUsername = $_POST['test_username'];
    $testPassword = $_POST['test_password'];
    
    echo "<div style='margin:20px 0;padding:20px;border:1px solid #ccc;border-radius:4px;'>";
    echo "<h4>Authentication Test Results:</h4>";
    
    $userModel = new User();
    $user = $userModel->authenticate($testUsername, $testPassword);
    
    if ($user) {
        echo "<p class='success'>✓ Authentication SUCCESSFUL!</p>";
        echo "<ul>";
        echo "<li>ID: {$user['id']}</li>";
        echo "<li>Username: {$user['username']}</li>";
        echo "<li>Email: {$user['email']}</li>";
        echo "<li>is_staff: " . ($user['is_staff'] ? 'YES' : 'NO') . "</li>";
        echo "<li>is_active: " . ($user['is_active'] ? 'YES' : 'NO') . "</li>";
        echo "</ul>";
        
        // Now test loginUser
        echo "<h4>Testing loginUser():</h4>";
        loginUser($user);
        echo "<pre>Session after loginUser():\n" . print_r($_SESSION, true) . "</pre>";
        
        // Test getCurrentUser
        echo "<h4>Testing getCurrentUser():</h4>";
        $currentUser = getCurrentUser();
        if ($currentUser) {
            echo "<p class='success'>✓ getCurrentUser() returned user: {$currentUser['username']}</p>";
        } else {
            echo "<p class='error'>✗ getCurrentUser() returned NULL!</p>";
        }
        
        // Test isStaff
        echo "<h4>Testing isStaff():</h4>";
        if (isStaff()) {
            echo "<p class='success'>✓ isStaff() returned TRUE</p>";
        } else {
            echo "<p class='error'>✗ isStaff() returned FALSE!</p>";
            echo "<p>Session user_id: " . ($_SESSION['user_id'] ?? 'NOT SET') . "</p>";
            echo "<p>Session is_staff: " . ($_SESSION['is_staff'] ?? 'NOT SET') . "</p>";
            
            // Direct DB check
            $stmt = $db->prepare("SELECT is_staff FROM users WHERE id = ?");
            $stmt->execute([$_SESSION['user_id'] ?? 0]);
            $directResult = $stmt->fetch();
            echo "<p>Direct DB is_staff value: " . var_export($directResult, true) . "</p>";
        }
        
        echo "<hr><p><a href='/admin' style='color:blue;'>→ Try accessing /admin now</a></p>";
        echo "<p><a href='/debug_detailed.php' style='color:blue;'>→ Refresh this page</a></p>";
    } else {
        echo "<p class='error'>✗ Authentication FAILED!</p>";
        
        // Check if user exists
        $stmt = $db->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$testUsername, $testUsername]);
        $existingUser = $stmt->fetch();
        
        if ($existingUser) {
            echo "<p>User exists in database. Password hash verification failed.</p>";
            echo "<p>Stored hash: " . substr($existingUser['password_hash'], 0, 60) . "...</p>";
            
            // Test password_verify
            $verifyResult = password_verify($testPassword, $existingUser['password_hash']);
            echo "<p>password_verify() result: " . ($verifyResult ? 'TRUE' : 'FALSE') . "</p>";
            
            // Show hash for different passwords
            echo "<h4>Hash comparison:</h4>";
            echo "<pre>";
            echo "Stored hash:     " . $existingUser['password_hash'] . "\n";
            echo "Test 'admin123': " . password_hash('admin123', PASSWORD_DEFAULT) . "\n";
            echo "</pre>";
        } else {
            echo "<p>User '{$testUsername}' does not exist in database!</p>";
        }
    }
    
    echo "</div>";
}

// Step 4: Current authentication status
echo "<h3>4. Current Authentication Status</h3>";
$currentUser = getCurrentUser();
if ($currentUser) {
    echo "<p class='success'>✓ Currently logged in as: {$currentUser['username']}</p>";
    echo "<ul>";
    echo "<li>is_staff: " . ($currentUser['is_staff'] ? 'YES' : 'NO') . "</p>";
    echo "<li>is_active: " . ($currentUser['is_active'] ? 'YES' : 'NO') . "</p>";
    echo "</ul>";
} else {
    echo "<p class='error'>✗ Not logged in</p>";
}

// Step 5: Quick links
echo "<h3>5. Quick Links</h3>";
echo "<ul>";
echo "<li><a href='/admin/login'>Admin Login Page</a></li>";
echo "<li><a href='/set_admin_password.php'>Set Admin Password</a></li>";
echo "<li><a href='/create-superuser'>Create Superuser</a></li>";
echo "<li><a href='/check_admin.php'>Check Admin (simple)</a></li>";
echo "</ul>";
?>
