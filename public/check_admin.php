<?php
/**
 * Debug: Check admin user status
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/Helpers/Database.php';

$db = getDB();

echo "<h2>All Users:</h2>";
$stmt = $db->query("SELECT id, username, email, is_staff, is_active FROM users");
$users = $stmt->fetchAll();

echo "<table border='1' cellpadding='10'>";
echo "<tr><th>ID</th><th>Username</th><th>Email</th><th>is_staff</th><th>is_active</th></tr>";
foreach ($users as $user) {
    echo "<tr>";
    echo "<td>{$user['id']}</td>";
    echo "<td>{$user['username']}</td>";
    echo "<td>{$user['email']}</td>";
    echo "<td>" . ($user['is_staff'] ? 'YES' : 'NO') . "</td>";
    echo "<td>" . ($user['is_active'] ? 'YES' : 'NO') . "</td>";
    echo "</tr>";
}
echo "</table>";

echo "<br><hr><br>";

echo "<h2>Test Authentication:</h2>";
require_once __DIR__ . '/src/Helpers/Auth.php';
require_once __DIR__ . '/src/Models/User.php';

$userModel = new User();
$testUser = $userModel->authenticate('admin', 'admin123');

if ($testUser) {
    echo "<p>✓ Authentication successful!</p>";
    echo "<p>Username: {$testUser['username']}</p>";
    echo "<p>is_staff: " . ($testUser['is_staff'] ? 'YES' : 'NO') . "</p>";
    echo "<p>is_active: " . ($testUser['is_active'] ? 'YES' : 'NO') . "</p>";
} else {
    echo "<p>✗ Authentication failed!</p>";
}
?>
