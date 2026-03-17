<?php
/**
 * Set Admin Password Script
 * Usage: php set_admin_password.php your_password
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/src/Helpers/Database.php';
require_once __DIR__ . '/src/Helpers/Auth.php';

if (php_sapi_name() !== 'cli') {
    // Web access
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Set Admin Password</title>
        <script src="https://cdn.tailwindcss.com"></script>
    </head>
    <body class="min-h-screen bg-gradient-to-br from-slate-50 via-rose-50/30 to-amber-50/20 flex items-center justify-center p-4">
        <div class="w-full max-w-md bg-white rounded-2xl shadow-xl p-8">
            <h1 class="text-2xl font-bold text-slate-900 mb-4 font-serif-display">Set Admin Password</h1>
            
            <?php
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $password = $_POST['password'] ?? '';
                $confirmPassword = $_POST['confirm_password'] ?? '';
                
                if (!$password || strlen($password) < 6) {
                    echo '<div class="mb-4 p-4 bg-red-100 text-red-700 rounded-lg">Password must be at least 6 characters.</div>';
                } elseif ($password !== $confirmPassword) {
                    echo '<div class="mb-4 p-4 bg-red-100 text-red-700 rounded-lg">Passwords do not match.</div>';
                } else {
                    try {
                        $db = getDB();
                        $hash = hashPassword($password);
                        
                        $stmt = $db->prepare("UPDATE users SET password_hash = ? WHERE username = 'admin'");
                        $stmt->execute([$hash]);
                        
                        echo '<div class="mb-4 p-4 bg-green-100 text-green-700 rounded-lg">✓ Admin password updated successfully!</div>';
                        echo '<p class="text-sm text-slate-600 mb-4">You can now login with:</p>';
                        echo '<ul class="text-sm text-slate-700 space-y-1 mb-4">';
                        echo '<li><strong>Username:</strong> admin</li>';
                        echo '<li><strong>Password:</strong> ' . htmlspecialchars($password) . '</li>';
                        echo '</ul>';
                        echo '<a href="/admin/login" class="block w-full py-3 px-4 bg-rose-600 text-white font-semibold rounded-lg text-center">Go to Admin Login</a>';
                        exit;
                    } catch (Exception $e) {
                        echo '<div class="mb-4 p-4 bg-red-100 text-red-700 rounded-lg">Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
                    }
                }
            }
            ?>
            
            <form method="POST" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">New Password</label>
                    <input type="password" name="password" required class="w-full px-4 py-3 border border-slate-300 rounded-lg" placeholder="Enter new password">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Confirm Password</label>
                    <input type="password" name="confirm_password" required class="w-full px-4 py-3 border border-slate-300 rounded-lg" placeholder="Confirm new password">
                </div>
                <button type="submit" class="w-full py-3 px-4 bg-rose-600 text-white font-semibold rounded-lg">Update Password</button>
            </form>
            
            <div class="mt-6 text-center">
                <a href="/admin/login" class="text-rose-600 font-semibold hover:underline text-sm">Back to Admin Login</a>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// CLI access
if ($argc < 2) {
    echo "Usage: php set_admin_password.php <password>\n";
    exit(1);
}

$password = $argv[1];
if (strlen($password) < 6) {
    echo "Error: Password must be at least 6 characters.\n";
    exit(1);
}

try {
    $db = getDB();
    $hash = hashPassword($password);
    
    $stmt = $db->prepare("UPDATE users SET password_hash = ? WHERE username = 'admin'");
    $stmt->execute([$hash]);
    
    echo "✓ Admin password updated successfully!\n";
    echo "Username: admin\n";
    echo "Password: $password\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
?>
