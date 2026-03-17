<?php
/**
 * Authentication Helper Functions
 */

require_once __DIR__ . '/../Helpers/Database.php';

/**
 * Generate a random token
 */
function generateToken($length = 64) {
    return bin2hex(random_bytes($length / 2));
}

/**
 * Generate a token and store it in session
 */
function generateAndStoreToken($length = 32) {
    $token = generateToken($length);
    $_SESSION['csrf_token'] = $token;
    return $token;
}

/**
 * Hash a password
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

/**
 * Verify a password against a hash
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Create auth token for user
 */
function createAuthToken($userId, $type = 'access') {
    $db = getDB();
    $token = generateToken();
    $lifetime = ($type === 'access') ? ACCESS_TOKEN_LIFETIME : REFRESH_TOKEN_LIFETIME;
    $expiresAt = date('Y-m-d H:i:s', time() + $lifetime);
    
    $stmt = $db->prepare("INSERT INTO auth_tokens (user_id, token, token_type, expires_at) VALUES (?, ?, ?, ?)");
    $stmt->execute([$userId, $token, $type, $expiresAt]);
    
    return $token;
}

/**
 * Validate auth token
 */
function validateAuthToken($token, $type = 'access') {
    $db = getDB();
    
    $stmt = $db->prepare("
        SELECT at.*, u.* 
        FROM auth_tokens at 
        JOIN users u ON at.user_id = u.id 
        WHERE at.token = ? 
        AND at.token_type = ? 
        AND at.is_revoked = 0 
        AND at.expires_at > NOW()
        AND u.is_active = 1
    ");
    $stmt->execute([$token, $type]);
    
    return $stmt->fetch();
}

/**
 * Revoke token
 */
function revokeToken($token) {
    $db = getDB();
    $stmt = $db->prepare("UPDATE auth_tokens SET is_revoked = 1 WHERE token = ?");
    $stmt->execute([$token]);
}

/**
 * Get current logged in user from session
 */
function getCurrentUser() {
    if (isset($_SESSION['user_id'])) {
        // First check if we have basic session data and return cached user data
        if (isset($_SESSION['user_data']) && is_array($_SESSION['user_data'])) {
            $cachedUser = $_SESSION['user_data'];
            // Verify user still exists and is active
            $db = getDB();
            $stmt = $db->prepare("SELECT id, is_active FROM users WHERE id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $userStatus = $stmt->fetch();
            
            if ($userStatus && $userStatus['is_active'] == 1) {
                return $cachedUser;
            }
        }
        
        // Full user fetch from database
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE id = ? AND is_active = 1");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch();
    }

    // Also check for Bearer token
    $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (preg_match('/Bearer\s+(.+)/', $authHeader, $matches)) {
        $token = $matches[1];
        $user = validateAuthToken($token, 'access');
        if ($user) {
            return $user;
        }
    }

    return null;
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return getCurrentUser() !== null;
}

/**
 * Check if user is staff
 */
function isStaff() {
    $user = getCurrentUser();
    return $user && $user['is_staff'];
}

/**
 * Require authentication
 */
function requireAuth() {
    if (!isLoggedIn()) {
        if (isApiRequest()) {
            jsonResponse(['error' => 'Authentication required'], 401);
        } else {
            $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
            header('Location: /auth?mode=login');
            exit;
        }
    }
}

/**
 * Require staff access
 */
function requireStaff() {
    requireAuth();
    if (!isStaff()) {
        if (isApiRequest()) {
            jsonResponse(['error' => 'Admin access required'], 403);
        } else {
            setFlashMessage('error', 'Admin access required. Please log in with an admin account.');
            header('Location: /admin/login');
            exit;
        }
    }
}

/**
 * Login user
 */
function loginUser($user) {
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['is_staff'] = $user['is_staff'];
    
    // Cache user data in session for faster access
    $_SESSION['user_data'] = [
        'id' => $user['id'],
        'username' => $user['username'],
        'email' => $user['email'],
        'first_name' => $user['first_name'] ?? '',
        'last_name' => $user['last_name'] ?? '',
        'is_staff' => $user['is_staff'],
        'is_active' => $user['is_active'],
        'is_superuser' => $user['is_superuser'] ?? 0
    ];

    // Update last login
    $db = getDB();
    $stmt = $db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
    $stmt->execute([$user['id']]);
}

/**
 * Logout user
 */
function logoutUser() {
    // Revoke any tokens
    if (isset($_SESSION['auth_token'])) {
        revokeToken($_SESSION['auth_token']);
    }

    // Clear all session data
    $_SESSION = [];
    
    // Destroy the session cookie
    if (isset($_COOKIE[SESSION_NAME])) {
        $params = session_get_cookie_params();
        setcookie(
            SESSION_NAME,
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    
    session_destroy();
}

/**
 * Check if request is an API request
 */
function isApiRequest() {
    return strpos($_SERVER['REQUEST_URI'], '/api/') !== false ||
           isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false;
}

/**
 * Send JSON response
 */
function jsonResponse($data, $statusCode = 200) {
    // Clear any output buffers
    while (ob_get_level()) {
        ob_end_clean();
    }
    
    http_response_code($statusCode);
    header('Content-Type: application/json');
    header('X-Content-Type-Options: nosniff');

    // CORS headers
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if (in_array($origin, CORS_ALLOWED_ORIGINS)) {
        header("Access-Control-Allow-Origin: $origin");
        header('Access-Control-Allow-Credentials: true');
    }

    echo json_encode($data);
    exit;
}

/**
 * Set flash message
 */
function setFlashMessage($type, $message) {
    $_SESSION['flash_messages'][] = [
        'type' => $type,
        'message' => $message
    ];
}

/**
 * Get and clear flash messages
 */
function getFlashMessages() {
    $messages = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);
    return $messages;
}
