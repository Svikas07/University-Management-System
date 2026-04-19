<?php
/**
 * User Profile Page
 * User Management Module
 */

require_once __DIR__ . '/../../includes/auth.php';
requireLogin();

$conn = getDBConnection();
$userId = getCurrentUserId();
$error = '';
$success = '';

// Get user data
$sql = "SELECT u.*, p.* FROM users u 
        LEFT JOIN user_profiles p ON u.user_id = p.user_id 
        WHERE u.user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $userId);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $firstName = sanitize($conn, $_POST['first_name']);
    $lastName = sanitize($conn, $_POST['last_name']);
    $phone = sanitize($conn, $_POST['phone']);
    $address = sanitize($conn, $_POST['address']);
    $city = sanitize($conn, $_POST['city']);
    $state = sanitize($conn, $_POST['state']);
    $country = sanitize($conn, $_POST['country']);
    $postalCode = sanitize($conn, $_POST['postal_code']);
    $bio = sanitize($conn, $_POST['bio']);
    
    // Check if profile exists
    $checkSql = "SELECT profile_id FROM user_profiles WHERE user_id = ?";
    $checkStmt = $conn->prepare($checkSql);
    $checkStmt->bind_param("i", $userId);
    $checkStmt->execute();
    $profileExists = $checkStmt->get_result()->num_rows > 0;
    $checkStmt->close();
    
    if ($profileExists) {
        $updateSql = "UPDATE user_profiles SET 
            first_name = ?, last_name = ?, phone = ?, address = ?, 
            city = ?, state = ?, country = ?, postal_code = ?, bio = ?
            WHERE user_id = ?";
        $updateStmt = $conn->prepare($updateSql);
        $updateStmt->bind_param("sssssssssi", $firstName, $lastName, $phone, $address, 
            $city, $state, $country, $postalCode, $bio, $userId);
    } else {
        $updateSql = "INSERT INTO user_profiles 
            (user_id, first_name, last_name, phone, address, city, state, country, postal_code, bio) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $updateStmt = $conn->prepare($updateSql);
        $updateStmt->bind_param("isssssssss", $userId, $firstName, $lastName, $phone, 
            $address, $city, $state, $country, $postalCode, $bio);
    }
    
    if ($updateStmt->execute()) {
        $success = 'Profile updated successfully!';
        $_SESSION['full_name'] = $firstName . ' ' . $lastName;
        logActivity($userId, 'PROFILE_UPDATE', 'User updated their profile');
        
        // Refresh user data
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    } else {
        $error = 'Failed to update profile. Please try again.';
    }
    $updateStmt->close();
}

// Handle profile image upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_image'])) {
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['profile_image']['name'];
        $filetype = pathinfo($filename, PATHINFO_EXTENSION);
        
        if (in_array(strtolower($filetype), $allowed)) {
            $newname = 'user_' . $userId . '_' . time() . '.' . $filetype;
            $uploadPath = __DIR__ . '/../../uploads/profiles/';
            
            if (!is_dir($uploadPath)) {
                mkdir($uploadPath, 0755, true);
            }
            
            if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $uploadPath . $newname)) {
                $imagePath = '/university-management-system/uploads/profiles/' . $newname;
                
                $imgSql = "UPDATE user_profiles SET profile_image = ? WHERE user_id = ?";
                $imgStmt = $conn->prepare($imgSql);
                $imgStmt->bind_param("si", $imagePath, $userId);
                $imgStmt->execute();
                $imgStmt->close();
                
                $_SESSION['profile_image'] = $imagePath;
                $success = 'Profile image updated successfully!';
            } else {
                $error = 'Failed to upload image.';
            }
        } else {
            $error = 'Invalid file type. Only JPG, PNG, and GIF are allowed.';
        }
    }
}

closeDBConnection($conn);

$pageTitle = 'My Profile';
include __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-4">
            <!-- Profile Card -->
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-user-circle"></i> Profile Picture
                </div>
                <div class="card-body text-center">
                    <img src="<?php echo $user['profile_image'] ?? '/university-management-system/assets/images/default-avatar.png'; ?>" 
                         alt="Profile" class="rounded-circle mb-3" style="width: 150px; height: 150px; object-fit: cover;">
                    <h5><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h5>
                    <p class="text-muted"><?php echo ucfirst($user['role']); ?></p>
                    <p class="text-muted"><i class="fas fa-envelope me-2"></i><?php echo htmlspecialchars($user['email']); ?></p>
                    
                    <form method="POST" enctype="multipart/form-data" class="mt-3">
                        <div class="mb-3">
                            <input type="file" class="form-control" name="profile_image" accept="image/*" required>
                        </div>
                        <button type="submit" name="upload_image" class="btn btn-primary btn-sm">
                            <i class="fas fa-upload me-2"></i>Upload Image
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Account Info -->
            <div class="card mt-3">
                <div class="card-header">
                    <i class="fas fa-info-circle"></i> Account Information
                </div>
                <div class="card-body">
                    <table class="table table-borderless">
                        <tr>
                            <td><strong>Username:</strong></td>
                            <td><?php echo htmlspecialchars($user['username']); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Role:</strong></td>
                            <td><span class="badge bg-primary"><?php echo ucfirst($user['role']); ?></span></td>
                        </tr>
                        <tr>
                            <td><strong>Status:</strong></td>
                            <td><span class="badge bg-<?php echo $user['status'] === 'active' ? 'success' : 'danger'; ?>">
                                <?php echo ucfirst($user['status']); ?></span>
                            </td>
                        </tr>
                        <tr>
                            <td><strong>Member Since:</strong></td>
                            <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Last Login:</strong></td>
                            <td><?php echo $user['last_login'] ? date('M d, Y H:i', strtotime($user['last_login'])) : 'Never'; ?></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
        
        <div class="col-md-8">
            <!-- Edit Profile -->
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-edit"></i> Edit Profile
                </div>
                <div class="card-body">
                    <?php if ($error): ?>
                        <?php echo showError($error); ?>
                    <?php endif; ?>
                    
                    <?php if ($success): ?>
                        <?php echo showSuccess($success); ?>
                    <?php endif; ?>
                    
                    <form method="POST" action="">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">First Name</label>
                                <input type="text" class="form-control" name="first_name" 
                                       value="<?php echo htmlspecialchars($user['first_name'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Last Name</label>
                                <input type="text" class="form-control" name="last_name" 
                                       value="<?php echo htmlspecialchars($user['last_name'] ?? ''); ?>" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Phone</label>
                                <input type="tel" class="form-control" name="phone" 
                                       value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Postal Code</label>
                                <input type="text" class="form-control" name="postal_code" 
                                       value="<?php echo htmlspecialchars($user['postal_code'] ?? ''); ?>">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Address</label>
                            <textarea class="form-control" name="address" rows="2"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">City</label>
                                <input type="text" class="form-control" name="city" 
                                       value="<?php echo htmlspecialchars($user['city'] ?? ''); ?>">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">State</label>
                                <input type="text" class="form-control" name="state" 
                                       value="<?php echo htmlspecialchars($user['state'] ?? ''); ?>">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Country</label>
                                <input type="text" class="form-control" name="country" 
                                       value="<?php echo htmlspecialchars($user['country'] ?? ''); ?>">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Bio</label>
                            <textarea class="form-control" name="bio" rows="4"><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                        </div>
                        
                        <button type="submit" name="update_profile" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Save Changes
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
