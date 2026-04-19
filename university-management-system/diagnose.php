<?php
/**
 * Diagnostic Script for Credentials Issue
 */

require_once __DIR__ . '/includes/db_config.php';

echo "<h1>University Management System - Diagnostics</h1>";
echo "<hr>";

// Test database connection
echo "<h3>1. Database Connection:</h3>";
try {
    $conn = getDBConnection();
    echo "<p style='color:green;'><strong>✓ Database connected successfully</strong></p>";
    
    // Check if users table exists
    echo "<h3>2. Checking Users Table:</h3>";
    $result = $conn->query("SHOW TABLES LIKE 'users'");
    if ($result->num_rows > 0) {
        echo "<p style='color:green;'><strong>✓ Users table exists</strong></p>";
        
        // Check for admin user
        echo "<h3>3. Checking for Default Admin User:</h3>";
        $userResult = $conn->query("SELECT user_id, username, email, role, status FROM users WHERE username='admin' OR email='admin@university.edu'");
        
        if ($userResult->num_rows > 0) {
            echo "<p style='color:green;'><strong>✓ Default admin user found</strong></p>";
            $admin = $userResult->fetch_assoc();
            echo "<pre>";
            echo "Username: " . $admin['username'] . "\n";
            echo "Email: " . $admin['email'] . "\n";
            echo "Role: " . $admin['role'] . "\n";
            echo "Status: " . $admin['status'] . "\n";
            echo "</pre>";
            
            // Test password
            echo "<h3>4. Testing Default Password 'admin123':</h3>";
            $fullUserResult = $conn->query("SELECT password_hash FROM users WHERE username='admin'");
            $fullUser = $fullUserResult->fetch_assoc();
            
            $testPassword ='admin123';
            $isValid = password_verify($testPassword, $fullUser['password_hash']);
            
            if ($isValid) {
                echo "<p style='color:green;'><strong>✓ Password 'admin123' is CORRECT</strong></p>";
                // Ensure admin account is unlocked
                $conn->query("UPDATE users SET login_attempts = 0, locked_until = NULL WHERE username='admin'");
                echo "<p style='color:green;'><strong>✓ Admin account unlocked (login_attempts cleared)</strong></p>";
            } else {
                echo "<p style='color:red;'><strong>✗ Password 'admin123' is INCORRECT</strong></p>";
                echo "<p>Password hash in database: " . $fullUser['password_hash'] . "</p>";
                echo "<h4>Fixing the password...</h4>";
                
                // Reset password to admin123
                $hashedPassword = password_hash('admin123', PASSWORD_BCRYPT);
                $updateResult = $conn->query("UPDATE users SET password_hash = '$hashedPassword' WHERE username='admin'");
                
                if ($updateResult) {
                    echo "<p style='color:green;'><strong>✓ Password has been reset to 'admin123'</strong></p>";
                    // Also clear any lock state
                    $conn->query("UPDATE users SET login_attempts = 0, locked_until = NULL WHERE username='admin'");
                    echo "<p style='color:green;'><strong>✓ Admin account unlocked (login_attempts cleared)</strong></p>";
                    
                    // Verify it worked
                    $verifyResult = $conn->query("SELECT password_hash FROM users WHERE username='admin'");
                    $verifyUser = $verifyResult->fetch_assoc();
                    $verifyTest = password_verify('admin123', $verifyUser['password_hash']);
                    
                    if ($verifyTest) {
                        echo "<p style='color:green;'><strong>✓ Password verification SUCCESSFUL</strong></p>";
                    }
                } else {
                    echo "<p style='color:red;'><strong>✗ Failed to update password</strong></p>";
                }
            }
        } else {
            echo "<p style='color:red;'><strong>✗ No default admin user found</strong></p>";
            echo "<h4>Creating default admin user...</h4>";
            
            $hashedPassword = password_hash('admin123', PASSWORD_BCRYPT);
            $insertResult = $conn->query("INSERT INTO users (username, email, password_hash, role, status) VALUES ('admin', 'admin@university.edu', '$hashedPassword', 'admin', 'active')");
            
            if ($insertResult) {
                echo "<p style='color:green;'><strong>✓ Default admin user created successfully</strong></p>";
                echo "<p>Username:admin</p>";
                echo "<p>Password:admin123</p>";
                
                // Also create admin profile
                $adminUserId = $conn->insert_id;
                $profileInsert = $conn->query("INSERT INTO user_profiles (user_id, first_name, last_name, phone) VALUES ($adminUserId, 'System', 'Administrator', '+1-000-000-0000')");
                
                if ($profileInsert) {
                    echo "<p style='color:green;'><strong>✓ Admin profile created</strong></p>";
                }
            } else {
                echo "<p style='color:red;'><strong>✗ Failed to create admin user: </strong>" . $conn->error . "</p>";
            }
        }
    } else {
        echo "<p style='color:red;'><strong>✗ Users table does not exist</strong></p>";
        echo "<p>Please import the database schema from database/university_db.sql</p>";
    }
    
    $conn->close();
} catch (Exception $e) {
    echo "<p style='color:red;'><strong>✗ Database connection failed: </strong>" . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<h3>Summary:</h3>";
echo "<p><strong>Default Credentials:</strong></p>";
echo "<pre>
Username:admin
Email: admin@university.edu  
Password:admin123
</pre>";

?>
<style>
body {
    font-family: Arial, sans-serif;
    margin: 20px;
    background-color: #f5f5f5;
}
h1 {
    color: #333;
}
h3 {
    color: #555;
    margin-top: 20px;
}
p {
    margin: 5px 0;
}
pre {
    background-color: #f9f9f9;
    padding: 10px;
    border-left: 3px solid #ccc;
    overflow-x: auto;
}
</style>
