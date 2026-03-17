<?php
/**
 * Login Test - Shows exactly what happens during login
 */
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/src/Helpers/Database.php';
require_once __DIR__ . '/src/Helpers/Auth.php';
require_once __DIR__ . '/src/Models/User.php';

echo "<h2>Login Test</h2>";
echo "<style>body{font-family:monospace;padding:20px;} .success{color:green;} .error{color:red;} pre{background:#f5f5f5;padding:10px;}</style>";

// Test credentials
$testUser = 'admin';
$testPass = 'admin123';

echo "<h3>Testing with: username='$testUser', password='$testPass'</h3>";

// Step 1: Check session before
echo "<h3>1. Session Before Login</h3>";
echo "<pre>" . print_r($_SESSION, true) . "</pre>";

// Step 2: Authenticate
echo "<h3>2. Authentication Test</h3>";
$userModel = new User();
$user = $userModel->authenticate($testUser, $testPass);

if (!$user) {
    echo "<p class='error'>✗ Authentication FAILED!</p>";
    
    // Check if user exists
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$testUser]);
    $existingUser = $stmt->fetch();
    
    if ($existingUser) {
        echo "<p>User exists. Checking password...</p>";
        $verify = password_verify($testPass, $existingUser['password_hash']);
        echo "<p>password_verify result: " . ($verify ? 'TRUE' : 'FALSE') . "</p>";
        
        if (!$verify) {
            echo "<p class='error'>Password hash doesn't match!</p>";
            echo "<p><a href='/set_admin_password.php'>Click here to reset admin password</a></p>";
        }
    } else {
        echo "<p class='error'>User '$testUser' not found in database!</p>";
    }
    exit;
}

echo "<p class='success'>✓ Authentication successful!</p>";
echo "<pre>" . print_r($user, true) . "</pre>";

// Step 3: Login
echo "<h3>3. Calling loginUser()</h3>";
loginUser($user);
echo "<p>Session after loginUser():</p>";
echo "<pre>" . print_r($_SESSION, true) . "</pre>";

// Step 4: Check getCurrentUser
echo "<h3>4. Testing getCurrentUser()</h3>";
$currentUser = getCurrentUser();
if ($currentUser) {
    echo "<p class='success'>✓ getCurrentUser() returned: {$currentUser['username']}</p>";
    echo "<pre>" . print_r($currentUser, true) . "</pre>";
} else {
    echo "<p class='error'>✗ getCurrentUser() returned NULL!</p>";
}

// Step 5: Check isStaff
echo "<h3>5. Testing isStaff()</h3>";
if (isStaff()) {
    echo "<p class='success'>✓ isStaff() returned TRUE</p>";
    echo "<p><a href='/admin' class='success'>→ Go to /admin</a></p>";
} else {
    echo "<p class='error'>✗ isStaff() returned FALSE!</p>";
    
    // Debug why
    echo "<h3>Debugging isStaff() failure:</h3>";
    echo "<p>Session user_id: " . ($_SESSION['user_id'] ?? 'NOT SET') . "</p>";
    echo "<p>Session is_staff: " . ($_SESSION['is_staff'] ?? 'NOT SET') . "</p>";
    echo "<p>Session user_data: " . (isset($_SESSION['user_data']) ? 'SET' : 'NOT SET') . "</p>";
    
    // Direct DB check
    $db = getDB();
    $stmt = $db->prepare("SELECT id, username, is_staff, is_active FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id'] ?? 0]);
    $directUser = $stmt->fetch();
    
    if ($directUser) {
        echo "<p>Direct DB fetch successful:</p>";
        echo "<pre>" . print_r($directUser, true) . "</pre>";
        echo "<p>is_staff from DB: " . var_export($directUser['is_staff'], true) . "</p>";
        echo "<p>is_staff == 1: " . ($directUser['is_staff'] == 1 ? 'TRUE' : 'FALSE') . "</p>";
        echo "<p>is_staff === 1: " . ($directUser['is_staff'] === 1 ? 'TRUE' : 'FALSE') . "</p>";
    } else {
        echo "<p class='error'>Direct DB fetch failed!</p>";
    }
}

echo "<hr>";
echo "<p><a href='/debug_detailed.php'>Back to detailed debug</a> | <a href='/admin/login'>Admin login</a></p>";
?>
