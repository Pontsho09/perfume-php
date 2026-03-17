<?php
/**
 * User Model
 */

require_once __DIR__ . '/BaseModel.php';
require_once __DIR__ . '/../Helpers/Auth.php';

class User extends BaseModel {
    protected $table = 'users';
    
    /**
     * Authenticate user
     */
    public function authenticate($username, $password) {
        // Try to find by username or email
        $stmt = $this->db->prepare("
            SELECT * FROM users 
            WHERE (username = ? OR email = ?) 
            AND is_active = 1
        ");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch();
        
        if ($user && verifyPassword($password, $user['password_hash'])) {
            return $user;
        }
        
        return null;
    }
    
    /**
     * Create new user
     */
    public function create($username, $email, $password, $firstName = '', $lastName = '') {
        // Check if username exists
        if ($this->findBy('username', $username)) {
            return ['success' => false, 'error' => 'Username already exists'];
        }
        
        // Check if email exists
        if ($this->findBy('email', $email)) {
            return ['success' => false, 'error' => 'Email already registered'];
        }
        
        // Create user
        $userId = $this->insert([
            'username' => $username,
            'email' => $email,
            'password_hash' => hashPassword($password),
            'first_name' => $firstName,
            'last_name' => $lastName
        ]);
        
        return ['success' => true, 'user_id' => $userId];
    }
    
    /**
     * Update user password
     */
    public function updatePassword($userId, $newPassword) {
        return $this->update($userId, [
            'password_hash' => hashPassword($newPassword)
        ]);
    }
    
    /**
     * Generate password reset token
     */
    public function generateResetToken($email) {
        $user = $this->findBy('email', $email);
        if (!$user) {
            return null;
        }
        
        $token = generateToken(32);
        
        $stmt = $this->db->prepare("INSERT INTO password_reset_tokens (email, token) VALUES (?, ?)");
        $stmt->execute([$email, $token]);
        
        return [
            'user' => $user,
            'token' => $token
        ];
    }
    
    /**
     * Verify password reset token
     */
    public function verifyResetToken($token) {
        $stmt = $this->db->prepare("
            SELECT prt.*, u.* 
            FROM password_reset_tokens prt 
            JOIN users u ON prt.email = u.email 
            WHERE prt.token = ? 
            AND prt.created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)
        ");
        $stmt->execute([$token]);
        return $stmt->fetch();
    }
    
    /**
     * Delete expired tokens
     */
    public function cleanupExpiredTokens() {
        $stmt = $this->db->query("DELETE FROM password_reset_tokens WHERE created_at < DATE_SUB(NOW(), INTERVAL 1 HOUR)");
        return $stmt->rowCount();
    }
}
