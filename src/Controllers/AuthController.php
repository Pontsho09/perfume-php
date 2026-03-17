<?php
/**
 * Auth Controller - Matches Django authentication logic exactly
 */

require_once __DIR__ . '/../Models/User.php';
require_once __DIR__ . '/../Helpers/Auth.php';
require_once __DIR__ . '/../Helpers/Template.php';

class AuthController {
    private $userModel;

    public function __construct() {
        $this->userModel = new User();
    }

    /**
     * Login - Matches Django auth_page logic exactly
     * Handles both web form and API requests
     */
    public function login() {
        // Check if this is a form submission (web) or API request
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['username'])) {
            return $this->handleWebAuth();
        }

        // API request handling
        $data = json_decode(file_get_contents('php://input'), true);
        $username = $data['username'] ?? '';
        $password = $data['password'] ?? '';

        if (!$username || !$password) {
            jsonResponse(['error' => 'Username and password are required'], 400);
        }

        $user = $this->userModel->authenticate($username, $password);

        if (!$user) {
            jsonResponse(['error' => 'Invalid credentials'], 401);
        }

        // Login user
        loginUser($user);

        // Generate tokens
        $accessToken = createAuthToken($user['id'], 'access');
        $refreshToken = createAuthToken($user['id'], 'refresh');

        jsonResponse([
            'access' => $accessToken,
            'refresh' => $refreshToken,
            'user' => [
                'id' => $user['id'],
                'username' => $user['username'],
                'email' => $user['email'],
                'first_name' => $user['first_name'],
                'last_name' => $user['last_name']
            ]
        ], 200);
    }

    /**
     * Handle web authentication (login/signup) - Matches Django auth_page exactly
     */
    private function handleWebAuth() {
        $mode = $_GET['mode'] ?? 'login';
        
        if ($mode === 'signup') {
            return $this->handleSignup();
        } else {
            return $this->handleLogin();
        }
    }

    /**
     * Handle signup - Matches Django signup logic exactly
     */
    private function handleSignup() {
        $username = $_POST['username'] ?? '';
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        // Validation - same as Django
        if (!$username || !$email || !$password) {
            setFlashMessage('error', 'All fields are required.');
            header('Location: /auth?mode=signup');
            exit;
        }

        if ($password !== $confirmPassword) {
            setFlashMessage('error', 'Passwords do not match.');
            header('Location: /auth?mode=signup');
            exit;
        }

        // Check if username exists
        $existingUser = $this->userModel->findBy('username', $username);
        if ($existingUser) {
            setFlashMessage('error', 'Username already taken.');
            header('Location: /auth?mode=signup');
            exit;
        }

        // Check if email exists
        $existingEmail = $this->userModel->findBy('email', $email);
        if ($existingEmail) {
            setFlashMessage('error', 'Email already registered.');
            header('Location: /auth?mode=signup');
            exit;
        }

        if (strlen($password) < 6) {
            setFlashMessage('error', 'Password must be at least 6 characters long.');
            header('Location: /auth?mode=signup');
            exit;
        }

        // Create user
        try {
            $result = $this->userModel->create($username, $email, $password);
            
            if (!$result['success']) {
                setFlashMessage('error', $result['error']);
                header('Location: /auth?mode=signup');
                exit;
            }

            $user = $this->userModel->find($result['user_id']);
            loginUser($user);  // Log the user in after signup - same as Django
            setFlashMessage('success', 'Account created successfully!');
            
            // Redirect to shop to clear the form - same as Django
            header('Location: /shop');
            exit;
            
        } catch (Exception $e) {
            setFlashMessage('error', 'Error creating account: ' . $e->getMessage());
            header('Location: /auth?mode=signup');
            exit;
        }
    }

    /**
     * Handle login - Matches Django login logic exactly
     */
    private function handleLogin() {
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';
        $isAdminLogin = isset($_POST['admin_login']) && $_POST['admin_login'] === '1';

        if (!$username || !$password) {
            setFlashMessage('error', 'Invalid username or password.');
            header('Location: ' . ($isAdminLogin ? '/admin/login' : '/auth?mode=login'));
            exit;
        }

        // First, try authenticating with the entered username
        $user = $this->userModel->authenticate($username, $password);

        // If that doesn't work, try treating it as an email - same as Django
        if ($user === null && strpos($username, '@') !== false) {
            // Try to get the user by email, then authenticate
            $userByEmail = $this->userModel->findBy('email', $username);
            if ($userByEmail) {
                $user = $this->userModel->authenticate($userByEmail['username'], $password);
            }
        }

        if ($user !== null) {
            // DEBUG: Log authentication result
            error_log("Auth success: username={$user['username']}, is_staff={$user['is_staff']}, id={$user['id']}");
            
            loginUser($user);
            
            // DEBUG: Verify session was set
            error_log("Session after loginUser: user_id={$_SESSION['user_id']}, is_staff={$_SESSION['is_staff']}");

            // Check if this is an admin login attempt
            if ($isAdminLogin) {
                if ($user['is_staff']) {
                    setFlashMessage('success', 'Admin login successful!');
                    error_log("Redirecting to /admin");
                    header('Location: /admin');
                    exit;
                } else {
                    // User is not staff
                    logoutUser();
                    setFlashMessage('error', 'Admin access required. Please login with an admin account.');
                    header('Location: /admin/login');
                    exit;
                }
            }

            // Regular login
            setFlashMessage('success', 'Login successful!');
            // Redirect to shop to clear the form - same as Django
            header('Location: /shop');
            exit;
        } else {
            setFlashMessage('error', 'Invalid username or password.');
            header('Location: ' . ($isAdminLogin ? '/admin/login' : '/auth?mode=login'));
            exit;
        }
    }

    /**
     * Signup - Alternative entry point (kept for API compatibility)
     */
    public function signup() {
        // Check if this is a form submission (web) or API request
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['username'])) {
            return $this->handleSignup();
        }

        $data = json_decode(file_get_contents('php://input'), true);
        $username = $data['username'] ?? '';
        $email = $data['email'] ?? '';
        $password = $data['password'] ?? '';

        if (!$username || !$email || !$password) {
            jsonResponse(['error' => 'Username, email, and password are required'], 400);
        }

        if (strlen($password) < 6) {
            jsonResponse(['error' => 'Password must be at least 6 characters long'], 400);
        }

        $result = $this->userModel->create($username, $email, $password);

        if (!$result['success']) {
            jsonResponse(['error' => $result['error']], 400);
        }

        $user = $this->userModel->find($result['user_id']);
        loginUser($user);

        $accessToken = createAuthToken($user['id'], 'access');
        $refreshToken = createAuthToken($user['id'], 'refresh');

        jsonResponse([
            'access' => $accessToken,
            'refresh' => $refreshToken,
            'user' => [
                'id' => $user['id'],
                'username' => $user['username'],
                'email' => $user['email']
            ]
        ], 201);
    }

    /**
     * Logout - Matches Django logout_view exactly
     */
    public function logout() {
        // For web requests (GET)
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            logoutUser();
            setFlashMessage('success', 'You have been logged out.');
            header('Location: /');
            exit;
        }

        // For API requests (POST)
        $token = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        if (preg_match('/Bearer\s+(.+)/', $token, $matches)) {
            revokeToken($matches[1]);
        }

        logoutUser();
        jsonResponse(['success' => true], 200);
    }

    /**
     * Get current user
     */
    public function me() {
        requireAuth();
        $user = getCurrentUser();

        jsonResponse([
            'id' => $user['id'],
            'username' => $user['username'],
            'email' => $user['email'],
            'first_name' => $user['first_name'] ?? '',
            'last_name' => $user['last_name'] ?? '',
            'is_staff' => (bool)$user['is_staff']
        ], 200);
    }

    /**
     * Refresh token
     */
    public function refreshToken() {
        $data = json_decode(file_get_contents('php://input'), true);
        $refreshToken = $data['refresh'] ?? '';

        if (!$refreshToken) {
            jsonResponse(['error' => 'Refresh token is required'], 400);
        }

        $tokenData = validateAuthToken($refreshToken, 'refresh');
        if (!$tokenData) {
            jsonResponse(['error' => 'Invalid or expired refresh token'], 401);
        }

        $user = [
            'id' => $tokenData['id'],
            'username' => $tokenData['username'],
            'email' => $tokenData['email']
        ];

        $newAccessToken = createAuthToken($user['id'], 'access');
        $newRefreshToken = createAuthToken($user['id'], 'refresh');

        jsonResponse([
            'access' => $newAccessToken,
            'refresh' => $newRefreshToken
        ], 200);
    }

    /**
     * Request password reset - Matches Django password_reset_request
     */
    public function requestPasswordReset() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = json_decode(file_get_contents('php://input'), true);
            $usernameOrEmail = $data['username_or_email'] ?? '';

            if (!$usernameOrEmail) {
                jsonResponse(['error' => 'Username or email is required'], 400);
            }

            // Find user by username or email - same logic as Django
            $user = null;
            if (strpos($usernameOrEmail, '@') !== false) {
                // Treat as email
                $user = $this->userModel->findBy('email', $usernameOrEmail);
            } else {
                // Treat as username
                $user = $this->userModel->findBy('username', $usernameOrEmail);
            }

            if ($user) {
                // Generate token
                $token = generateToken(32);

                // Store token
                $db = getDB();
                $stmt = $db->prepare("INSERT INTO password_reset_tokens (email, token) VALUES (?, ?)");
                $stmt->execute([$user['email'], $token]);

                // Send password reset email
                $resetLink = APP_URL . '/auth/reset-password?token=' . $token . '&email=' . urlencode($user['email']);
                sendPasswordResetEmail($user['email'], $resetLink);

                jsonResponse([
                    'success' => true,
                    'message' => 'Password reset instructions have been sent to your email address.'
                ], 200);
            } else {
                jsonResponse(['error' => 'No account found with that username or email.'], 404);
            }
        }

        jsonResponse(['error' => 'Method not allowed'], 405);
    }

    /**
     * Reset password - Matches Django password_reset_confirm
     */
    public function resetPassword() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = json_decode(file_get_contents('php://input'), true);
            $uidb64 = $data['uidb64'] ?? '';
            $token = $data['token'] ?? '';
            $newPassword = $data['new_password'] ?? '';
            $confirmPassword = $data['confirm_password'] ?? '';

            if (!$newPassword || !$confirmPassword) {
                jsonResponse(['error' => 'Password fields are required'], 400);
            }

            if ($newPassword !== $confirmPassword) {
                jsonResponse(['error' => 'Passwords do not match'], 400);
            }

            if (strlen($newPassword) < 6) {
                jsonResponse(['error' => 'Password must be at least 6 characters long'], 400);
            }

            // Verify token
            $db = getDB();
            $stmt = $db->prepare("
                SELECT prt.*, u.id as user_id
                FROM password_reset_tokens prt
                JOIN users u ON prt.email = u.email
                WHERE prt.token = ?
                AND prt.created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)
            ");
            $stmt->execute([$token]);
            $tokenData = $stmt->fetch();

            if (!$tokenData) {
                jsonResponse(['error' => 'Invalid or expired token'], 400);
            }

            // Update password
            $passwordHash = hashPassword($newPassword);
            $stmt = $db->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
            $stmt->execute([$passwordHash, $tokenData['user_id']]);

            // Delete used tokens
            $stmt = $db->prepare("DELETE FROM password_reset_tokens WHERE email = (SELECT email FROM password_reset_tokens WHERE token = ?)");
            $stmt->execute([$token]);

            jsonResponse(['success' => true, 'message' => 'Password has been reset successfully.'], 200);
        }

        jsonResponse(['error' => 'Method not allowed'], 405);
    }
}
