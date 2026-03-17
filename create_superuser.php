<?php
/**
 * Create Superuser Script
 * Run this once to create an admin account
 * Access: http://localhost:8000/create_superuser.php
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/src/Helpers/Database.php';
require_once __DIR__ . '/src/Helpers/Auth.php';

// Check if already has admin
$db = getDB();
$stmt = $db->query("SELECT COUNT(*) as count FROM users WHERE is_staff = 1");
$adminCount = $stmt->fetch()['count'];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Superuser - Essence</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <script>
      tailwind.config = {
        theme: {
          extend: {
            fontFamily: {
              'serif-display': ['Playfair Display', 'serif'],
              'sans': ['Inter', 'sans-serif']
            }
          }
        }
      }
    </script>
</head>
<body class="min-h-screen bg-gradient-to-br from-slate-50 via-rose-50/30 to-amber-50/20 flex items-center justify-center p-4">
    <div class="w-full max-w-md">
        <div class="bg-white rounded-2xl shadow-xl p-8">
            <div class="text-center mb-8">
                <div class="inline-block px-3 py-1 bg-rose-100 text-rose-700 rounded-full text-xs font-semibold mb-2">
                    Admin Setup
                </div>
                <h1 class="text-3xl font-bold text-slate-900 mb-2 font-serif-display">
                    Create Superuser
                </h1>
                <p class="text-slate-600">
                    <?php if ($adminCount > 0): ?>
                        <?php echo $adminCount; ?> admin account(s) exist. Create additional administrators.
                    <?php else: ?>
                        Create the first administrator account
                    <?php endif; ?>
                </p>
            </div>

            <?php
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $username = $_POST['username'] ?? '';
                $email = $_POST['email'] ?? '';
                $password = $_POST['password'] ?? '';
                $confirmPassword = $_POST['confirm_password'] ?? '';
                $firstName = $_POST['first_name'] ?? '';
                $lastName = $_POST['last_name'] ?? '';

                $errors = [];

                // Validation
                if (!$username || !$email || !$password) {
                    $errors[] = 'All fields marked with * are required.';
                }

                if (strlen($username) < 3) {
                    $errors[] = 'Username must be at least 3 characters long.';
                }

                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $errors[] = 'Please enter a valid email address.';
                }

                if (strlen($password) < 8) {
                    $errors[] = 'Password must be at least 8 characters long.';
                }

                if ($password !== $confirmPassword) {
                    $errors[] = 'Passwords do not match.';
                }

                // Check if username exists
                $stmt = $db->prepare("SELECT id FROM users WHERE username = ?");
                $stmt->execute([$username]);
                if ($stmt->fetch()) {
                    $errors[] = 'Username already exists.';
                }

                // Check if email exists
                $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$email]);
                if ($stmt->fetch()) {
                    $errors[] = 'Email already registered.';
                }

                if (empty($errors)) {
                    // Create superuser
                    try {
                        $passwordHash = hashPassword($password);
                        $stmt = $db->prepare("
                            INSERT INTO users (username, email, password_hash, first_name, last_name, is_staff, is_active, created_at)
                            VALUES (?, ?, ?, ?, ?, 1, 1, NOW())
                        ");
                        $stmt->execute([$username, $email, $passwordHash, $firstName, $lastName]);
                        
                        $userId = $db->lastInsertId();

                        echo '<div class="mb-6 p-4 bg-green-100 text-green-700 rounded-lg">';
                        echo '<h3 class="font-semibold mb-2">✓ Superuser Created Successfully!</h3>';
                        echo '<p class="text-sm">You can now login at <a href="/admin/login" class="underline font-semibold">/admin/login</a></p>';
                        echo '</div>';
                        
                        echo '<div class="mb-6 p-4 bg-blue-50 border border-blue-200 rounded-lg">';
                        echo '<h4 class="font-semibold text-blue-800 mb-2">Login Credentials:</h4>';
                        echo '<ul class="text-sm text-blue-700 space-y-1">';
                        echo '<li><strong>Username:</strong> ' . htmlspecialchars($username) . '</li>';
                        echo '<li><strong>Email:</strong> ' . htmlspecialchars($email) . '</li>';
                        echo '<li><strong>Password:</strong> ' . htmlspecialchars($password) . '</li>';
                        echo '</ul>';
                        echo '<p class="text-xs text-blue-600 mt-2">⚠️ Save these credentials securely!</p>';
                        echo '</div>';
                        
                        echo '<a href="/admin/login" class="block w-full py-3 px-4 bg-gradient-to-r from-rose-600 to-rose-700 text-white font-semibold rounded-lg text-center hover:shadow-lg transition-shadow">Go to Admin Login</a>';
                        
                        exit;
                    } catch (Exception $e) {
                        $errors[] = 'Error creating user: ' . $e->getMessage();
                    }
                }

                if (!empty($errors)) {
                    echo '<div class="mb-6 p-4 bg-red-100 text-red-700 rounded-lg">';
                    echo '<h4 class="font-semibold mb-2">Error:</h4>';
                    echo '<ul class="list-disc list-inside text-sm">';
                    foreach ($errors as $error) {
                        echo '<li>' . htmlspecialchars($error) . '</li>';
                    }
                    echo '</ul>';
                    echo '</div>';
                }
            }

            if ($adminCount > 0) {
                echo '<div class="mb-6 p-4 bg-yellow-50 border border-yellow-200 rounded-lg">';
                echo '<p class="text-sm text-yellow-800">⚠️ You already have <strong>' . $adminCount . '</strong> admin account(s). Creating another one is usually not necessary unless you need a backup admin.</p>';
                echo '</div>';
            }
            ?>

            <form method="POST" class="space-y-4">
                <div>
                    <label for="username" class="block text-sm font-medium text-slate-700 mb-1">
                        Username *
                    </label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        required
                        class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:ring-2 focus:ring-rose-500 focus:border-transparent"
                        placeholder="admin"
                        value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                    >
                </div>

                <div>
                    <label for="email" class="block text-sm font-medium text-slate-700 mb-1">
                        Email Address *
                    </label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        required
                        class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:ring-2 focus:ring-rose-500 focus:border-transparent"
                        placeholder="admin@example.com"
                        value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                    >
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="first_name" class="block text-sm font-medium text-slate-700 mb-1">
                            First Name
                        </label>
                        <input
                            type="text"
                            id="first_name"
                            name="first_name"
                            class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:ring-2 focus:ring-rose-500 focus:border-transparent"
                            placeholder="Admin"
                            value="<?php echo htmlspecialchars($_POST['first_name'] ?? ''); ?>"
                        >
                    </div>

                    <div>
                        <label for="last_name" class="block text-sm font-medium text-slate-700 mb-1">
                            Last Name
                        </label>
                        <input
                            type="text"
                            id="last_name"
                            name="last_name"
                            class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:ring-2 focus:ring-rose-500 focus:border-transparent"
                            placeholder="User"
                            value="<?php echo htmlspecialchars($_POST['last_name'] ?? ''); ?>"
                        >
                    </div>
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-slate-700 mb-1">
                        Password *
                    </label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        required
                        class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:ring-2 focus:ring-rose-500 focus:border-transparent"
                        placeholder="••••••••"
                    >
                    <p class="text-xs text-slate-500 mt-1">Minimum 8 characters</p>
                </div>

                <div>
                    <label for="confirm_password" class="block text-sm font-medium text-slate-700 mb-1">
                        Confirm Password *
                    </label>
                    <input
                        type="password"
                        id="confirm_password"
                        name="confirm_password"
                        required
                        class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:ring-2 focus:ring-rose-500 focus:border-transparent"
                        placeholder="••••••••"
                    >
                </div>

                <button
                    type="submit"
                    class="w-full py-3 px-4 bg-gradient-to-r from-rose-600 to-rose-700 text-white font-semibold rounded-lg hover:shadow-lg transition-shadow"
                >
                    Create Superuser
                </button>
            </form>

            <div class="mt-6 p-4 bg-slate-50 rounded-lg">
                <h4 class="font-semibold text-slate-700 mb-2 text-sm">📝 Default Credentials (for testing):</h4>
                <ul class="text-xs text-slate-600 space-y-1">
                    <li><strong>Username:</strong> admin</li>
                    <li><strong>Email:</strong> admin@essence.com</li>
                    <li><strong>Password:</strong> admin123456</li>
                </ul>
            </div>

            <div class="mt-6 text-center">
                <a href="/admin/login" class="text-rose-600 font-semibold hover:underline text-sm">
                    ← Back to Admin Login
                </a>
            </div>
        </div>
    </div>
</body>
</html>
