<?php
/**
 * Debug Admin Login Flow
 * Access this file after attempting to login to see session state
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/src/Helpers/Auth.php';

echo "<h2>Debug Admin Login Flow</h2>";

echo "<h3>Session Status:</h3>";
echo "<p>Session status: " . session_status() . " (" . 
    (session_status() === PHP_SESSION_ACTIVE ? 'ACTIVE' : 'INACTIVE') . ")</p>";
echo "<p>Session ID: " . session_id() . "</p>";
echo "<pre>Session data: " . print_r($_SESSION, true) . "</pre>";

echo "<h3>Authentication Status:</h3>";
$user = getCurrentUser();
if ($user) {
    echo "<p>✓ User is logged in</p>";
    echo "<p>Username: {$user['username']}</p>";
    echo "<p>Email: {$user['email']}</p>";
    echo "<p>is_staff: " . ($user['is_staff'] ? 'YES' : 'NO') . "</p>";
    echo "<p>is_active: " . ($user['is_active'] ? 'YES' : 'NO') . "</p>";
} else {
    echo "<p>✗ No user logged in</p>";
}

echo "<h3>Helper Function Tests:</h3>";
echo "<p>isLoggedIn(): " . (isLoggedIn() ? 'TRUE' : 'FALSE') . "</p>";
echo "<p>isStaff(): " . (isStaff() ? 'TRUE' : 'FALSE') . "</p>";

echo "<h3>Database Check:</h3>";
require_once __DIR__ . '/src/Helpers/Database.php';
$db = getDB();
$stmt = $db->query("SELECT id, username, email, is_staff, is_active FROM users");
$users = $stmt->fetchAll();
echo "<table border='1' cellpadding='10'>";
echo "<tr><th>ID</th><th>Username</th><th>Email</th><th>is_staff</th><th>is_active</th></tr>";
foreach ($users as $u) {
    echo "<tr>";
    echo "<td>{$u['id']}</td>";
    echo "<td>{$u['username']}</td>";
    echo "<td>{$u['email']}</td>";
    echo "<td>" . ($u['is_staff'] ? 'YES' : 'NO') . "</td>";
    echo "<td>" . ($u['is_active'] ? 'YES' : 'NO') . "</td>";
    echo "</tr>";
}
echo "</table>";

echo "<h3>Request Info:</h3>";
echo "<p>REQUEST_URI: " . ($_SERVER['REQUEST_URI'] ?? 'N/A') . "</p>";
echo "<p>HTTP_REFERER: " . ($_SERVER['HTTP_REFERER'] ?? 'N/A') . "</p>";
?>
