<?php
/**
 * Authentication and Session Management
 * University Management System
 */

session_start();

// Include database configuration
require_once 'db_config.php';

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Check if user has specific role
function hasRole($role) {
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

// Check if user is admin
function isAdmin() {
    return hasRole('admin');
}

// Check if user is faculty
function isFaculty() {
    return hasRole('faculty');
}

// Check if user is student
function isStudent() {
    return hasRole('student');
}

// Get current user ID
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

// Get current user role
function getCurrentUserRole() {
    return $_SESSION['role'] ?? null;
}

// Get current user name
function getCurrentUserName() {
    return $_SESSION['full_name'] ?? 'Guest';
}

// Redirect if not logged in
function requireLogin() {
    if (!isLoggedIn()) {
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        header("Location: /university-management-system/modules/user/login.php");
        exit();
    }
}

// Redirect if not admin
function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header("Location: /university-management-system/modules/user/unauthorized.php");
        exit();
    }
}

// Redirect if not faculty
function requireFaculty() {
    requireLogin();
    if (!isFaculty() && !isAdmin()) {
        header("Location: /university-management-system/modules/user/unauthorized.php");
        exit();
    }
}

// Redirect if not student
function requireStudent() {
    requireLogin();
    if (!isStudent() && !isAdmin()) {
        header("Location: /university-management-system/modules/user/unauthorized.php");
        exit();
    }
}

// Login user
function loginUser($username, $password) {
    $conn = getDBConnection();
    
    $username = sanitize($conn, $username);
    
    $sql = "SELECT u.*, p.first_name, p.last_name, p.profile_image 
            FROM users u 
            LEFT JOIN user_profiles p ON u.user_id = p.user_id 
            WHERE u.username = ? OR u.email = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $username, $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        
        // Check if account is locked
        if ($user['locked_until'] && strtotime($user['locked_until']) > time()) {
            $stmt->close();
            closeDBConnection($conn);
            return ['success' => false, 'message' => 'Account is temporarily locked. Please try again later.'];
        }
        
        // Check if account is active
        if ($user['status'] !== 'active') {
            $stmt->close();
            closeDBConnection($conn);
            return ['success' => false, 'message' => 'Your account is not active. Please contact administrator.'];
        }
        
        // Verify password
        if (password_verify($password, $user['password_hash'])) {
            // Reset login attempts
            $updateSql = "UPDATE users SET login_attempts = 0, locked_until = NULL, last_login = NOW() WHERE user_id = ?";
            $updateStmt = $conn->prepare($updateSql);
            $updateStmt->bind_param("i", $user['user_id']);
            $updateStmt->execute();
            $updateStmt->close();
            
            // Set session variables
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['full_name'] = $user['first_name'] . ' ' . $user['last_name'];
            $_SESSION['profile_image'] = $user['profile_image'];
            
            // Log the login
            logActivity($user['user_id'], 'LOGIN', 'User logged in successfully');
            
            $stmt->close();
            closeDBConnection($conn);
            
            return ['success' => true, 'user' => $user];
        } else {
            // Increment login attempts
            $attempts = $user['login_attempts'] + 1;
            $lockedUntil = null;
            
            if ($attempts >= 5) {
                $lockedUntil = date('Y-m-d H:i:s', strtotime('+30 minutes'));
            }
            
            $updateSql = "UPDATE users SET login_attempts = ?, locked_until = ? WHERE user_id = ?";
            $updateStmt = $conn->prepare($updateSql);
            $updateStmt->bind_param("isi", $attempts, $lockedUntil, $user['user_id']);
            $updateStmt->execute();
            $updateStmt->close();
            
            $stmt->close();
            closeDBConnection($conn);
            
            $remaining = 5 - $attempts;
            $message = 'Invalid password. ';
            if ($remaining > 0) {
                $message .= $remaining . ' attempts remaining.';
            } else {
                $message .= 'Account locked for 30 minutes.';
            }
            
            return ['success' => false, 'message' => $message];
        }
    } else {
        $stmt->close();
        closeDBConnection($conn);
        return ['success' => false, 'message' => 'Invalid username or email.'];
    }
}

// Logout user
function logoutUser() {
    if (isset($_SESSION['user_id'])) {
        logActivity($_SESSION['user_id'], 'LOGOUT', 'User logged out');
    }
    
    // Clear all session data
    $_SESSION = array();
    
    // Destroy session cookie
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }
    
    // Destroy session
    session_destroy();
}

// Log activity
function logActivity($userId, $action, $description = '') {
    $conn = getDBConnection();
    
    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    $sql = "INSERT INTO system_logs (user_id, action, description, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("issss", $userId, $action, $description, $ipAddress, $userAgent);
    $stmt->execute();
    $stmt->close();
    
    closeDBConnection($conn);
}

// Generate password reset token
function generatePasswordResetToken($email) {
    $conn = getDBConnection();
    
    $email = sanitize($conn, $email);
    
    $sql = "SELECT user_id FROM users WHERE email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        $updateSql = "UPDATE users SET password_reset_token = ?, password_reset_expires = ? WHERE user_id = ?";
        $updateStmt = $conn->prepare($updateSql);
        $updateStmt->bind_param("ssi", $token, $expires, $user['user_id']);
        $updateStmt->execute();
        $updateStmt->close();
        
        $stmt->close();
        closeDBConnection($conn);
        
        return ['success' => true, 'token' => $token, 'email' => $email];
    }
    
    $stmt->close();
    closeDBConnection($conn);
    
    return ['success' => false, 'message' => 'Email not found.'];
}

// Verify password reset token
function verifyPasswordResetToken($token) {
    $conn = getDBConnection();
    
    $token = sanitize($conn, $token);
    
    $sql = "SELECT user_id FROM users WHERE password_reset_token = ? AND password_reset_expires > NOW()";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $valid = $result->num_rows === 1;
    
    $stmt->close();
    closeDBConnection($conn);
    
    return $valid;
}

// Reset password
function resetPassword($token, $newPassword) {
    $conn = getDBConnection();
    
    $token = sanitize($conn, $token);
    $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
    
    $sql = "UPDATE users SET password_hash = ?, password_reset_token = NULL, password_reset_expires = NULL 
            WHERE password_reset_token = ? AND password_reset_expires > NOW()";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $passwordHash, $token);
    $stmt->execute();
    
    $success = $stmt->affected_rows > 0;
    
    $stmt->close();
    closeDBConnection($conn);
    
    return $success;
}

// Change password
function changePassword($userId, $currentPassword, $newPassword) {
    $conn = getDBConnection();
    
    $sql = "SELECT password_hash FROM users WHERE user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        
        if (password_verify($currentPassword, $user['password_hash'])) {
            $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
            
            $updateSql = "UPDATE users SET password_hash = ? WHERE user_id = ?";
            $updateStmt = $conn->prepare($updateSql);
            $updateStmt->bind_param("si", $passwordHash, $userId);
            $updateStmt->execute();
            $updateStmt->close();
            
            logActivity($userId, 'PASSWORD_CHANGE', 'Password changed successfully');
            
            $stmt->close();
            closeDBConnection($conn);
            
            return ['success' => true, 'message' => 'Password changed successfully.'];
        } else {
            $stmt->close();
            closeDBConnection($conn);
            return ['success' => false, 'message' => 'Current password is incorrect.'];
        }
    }
    
    $stmt->close();
    closeDBConnection($conn);
    return ['success' => false, 'message' => 'User not found.'];
}
?>
