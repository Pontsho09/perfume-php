<?php
/**
 * Fix Admin Password Script
 * Run this once to set the correct admin password
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/src/Helpers/Database.php';
require_once __DIR__ . '/src/Helpers/Auth.php';

echo "<h2>Admin Password Fix</h2>";

try {
    $db = getDB();
    
    // Generate correct password hash for admin123
    $correctHash = password_hash('admin123', PASSWORD_DEFAULT);
    echo "<p>Generated new password hash for 'admin123': " . substr($correctHash, 0, 30) . "...</p>";
    
    // Update admin user password
    $stmt = $db->prepare("UPDATE users SET password_hash = ? WHERE username = 'admin'");
    $stmt->execute([$correctHash]);
    
    if ($stmt->rowCount() > 0) {
        echo "<p><strong>✓ Success!</strong> Admin password has been updated to 'admin123'</p>";
    } else {
        echo "<p><strong>✗ Warning:</strong> No admin user found. Creating one...</p>";
        
        // Create admin user
        $stmt = $db->prepare("
            INSERT INTO users (username, email, password_hash, first_name, last_name, is_staff, is_superuser, is_active)
            VALUES ('admin', 'admin@essence.com', ?, 'Admin', 'User', 1, 1, 1)
        ");
        $stmt->execute([$correctHash]);
        
        echo "<p><strong>✓ Success!</strong> Admin user created with password 'admin123'</p>";
    }
    
    // Verify the password works
    $stmt = $db->query("SELECT password_hash FROM users WHERE username = 'admin'");
    $storedHash = $stmt->fetchColumn();
    
    if (password_verify('admin123', $storedHash)) {
        echo "<p><strong>✓ Verification successful!</strong> Password hash is correct.</p>";
    } else {
        echo "<p><strong>✗ Verification failed!</strong> Something went wrong.</p>";
    }
    
} catch (Exception $e) {
    echo "<p><strong>✗ Error:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<hr><p><a href='/auth?mode=login'>Go to Login Page</a></p>";
?>
