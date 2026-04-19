<?php
/**
 * User Management Page (Admin Only)
 * User Management Module
 */

require_once __DIR__ . '/../../includes/auth.php';
requireAdmin();

$conn = getDBConnection();
$error = '';
$success = '';

// Handle user creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_user'])) {
    $username = sanitize($conn, $_POST['username']);
    $email = sanitize($conn, $_POST['email']);
    $password = $_POST['password'];
    $role = $_POST['role'];
    $firstName = sanitize($conn, $_POST['first_name']);
    $lastName = sanitize($conn, $_POST['last_name']);
    $phone = sanitize($conn, $_POST['phone']);
    
    // Check if username or email exists
    $checkSql = "SELECT user_id FROM users WHERE username = ? OR email = ?";
    $checkStmt = $conn->prepare($checkSql);
    $checkStmt->bind_param("ss", $username, $email);
    $checkStmt->execute();
    
    if ($checkStmt->get_result()->num_rows > 0) {
        $error = 'Username or email already exists.';
    } else {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        
        $insertSql = "INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, ?)";
        $insertStmt = $conn->prepare($insertSql);
        $insertStmt->bind_param("ssss", $username, $email, $passwordHash, $role);
        
        if ($insertStmt->execute()) {
            $newUserId = $insertStmt->insert_id;
            
            // Create profile
            $profileSql = "INSERT INTO user_profiles (user_id, first_name, last_name, phone) VALUES (?, ?, ?, ?)";
            $profileStmt = $conn->prepare($profileSql);
            $profileStmt->bind_param("isss", $newUserId, $firstName, $lastName, $phone);
            $profileStmt->execute();
            $profileStmt->close();
            
            // If student, create student record
            if ($role === 'student') {
                $studentCode = generateUniqueCode('STU');
                $enrollmentNumber = generateUniqueCode('ENR');
                $programId = $_POST['program_id'] ?? 1;
                $currentSemester = intval($_POST['semester'] ?? 1);
                
                $studentSql = "INSERT INTO students (user_id, student_code, enrollment_number, program_id, current_semester, admission_date) 
                              VALUES (?, ?, ?, ?, ?, CURDATE())";
                $studentStmt = $conn->prepare($studentSql);
                $studentStmt->bind_param("issii", $newUserId, $studentCode, $enrollmentNumber, $programId, $currentSemester);
                $studentStmt->execute();
                $studentStmt->close();
            }
            
            // If faculty, create faculty record
            if ($role === 'faculty') {
                $facultyCode = generateUniqueCode('FAC');
                $departmentId = $_POST['department_id'] ?? 1;
                $designation = $_POST['designation'] ?? 'lecturer';
                
                $facultySql = "INSERT INTO faculty (user_id, faculty_code, department_id, designation, joining_date) 
                              VALUES (?, ?, ?, ?, CURDATE())";
                $facultyStmt = $conn->prepare($facultySql);
                $facultyStmt->bind_param("isss", $newUserId, $facultyCode, $departmentId, $designation);
                $facultyStmt->execute();
                $facultyStmt->close();
            }
            
            $success = 'User created successfully!';
            logActivity(getCurrentUserId(), 'USER_CREATE', 'Created new user: ' . $username);
        } else {
            $error = 'Failed to create user.';
        }
        $insertStmt->close();
    }
    $checkStmt->close();
}

// Handle user edit/update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_user'])) {
    $userId = intval($_POST['user_id']);
    $username = sanitize($conn, $_POST['username']);
    $email = sanitize($conn, $_POST['email']);
    $firstName = sanitize($conn, $_POST['first_name']);
    $lastName = sanitize($conn, $_POST['last_name']);
    $phone = sanitize($conn, $_POST['phone']);
    $status = $_POST['status'];
    $password = $_POST['password'] ?? '';
    $semester = isset($_POST['semester']) ? intval($_POST['semester']) : null;
    
    // Check if username or email already exists (excluding current user)
    $checkSql = "SELECT user_id FROM users WHERE (username = ? OR email = ?) AND user_id != ?";
    $checkStmt = $conn->prepare($checkSql);
    $checkStmt->bind_param("ssi", $username, $email, $userId);
    $checkStmt->execute();
    
    if ($checkStmt->get_result()->num_rows > 0) {
        $error = 'Username or email already exists.';
    } else {
        // Update user
        if (!empty($password)) {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $updateSql = "UPDATE users SET username = ?, email = ?, password_hash = ?, status = ? WHERE user_id = ?";
            $updateStmt = $conn->prepare($updateSql);
            $updateStmt->bind_param("ssssi", $username, $email, $passwordHash, $status, $userId);
        } else {
            $updateSql = "UPDATE users SET username = ?, email = ?, status = ? WHERE user_id = ?";
            $updateStmt = $conn->prepare($updateSql);
            $updateStmt->bind_param("sssi", $username, $email, $status, $userId);
        }
        
        if ($updateStmt->execute()) {
            // Update profile
            $profileSql = "UPDATE user_profiles SET first_name = ?, last_name = ?, phone = ? WHERE user_id = ?";
            $profileStmt = $conn->prepare($profileSql);
            $profileStmt->bind_param("sssi", $firstName, $lastName, $phone, $userId);
            $profileStmt->execute();
            $profileStmt->close();
            
            // Update semester if provided (for students)
            if ($semester !== null) {
                $semesterSql = "UPDATE students SET current_semester = ? WHERE user_id = ?";
                $semesterStmt = $conn->prepare($semesterSql);
                $semesterStmt->bind_param("ii", $semester, $userId);
                $semesterStmt->execute();
                $semesterStmt->close();
            }
            
            $success = 'User updated successfully!';
            logActivity(getCurrentUserId(), 'USER_UPDATE', 'Updated user: ' . $username);
        } else {
            $error = 'Failed to update user.';
        }
        $updateStmt->close();
    }
    $checkStmt->close();
}

// Handle user status update
if (isset($_GET['toggle_status'])) {
    $userId = intval($_GET['toggle_status']);
    $newStatus = $_GET['status'];
    
    $updateSql = "UPDATE users SET status = ? WHERE user_id = ?";
    $updateStmt = $conn->prepare($updateSql);
    $updateStmt->bind_param("si", $newStatus, $userId);
    
    if ($updateStmt->execute()) {
        $success = 'User status updated successfully!';
        logActivity(getCurrentUserId(), 'USER_STATUS_CHANGE', 'Changed user status to ' . $newStatus);
    }
    $updateStmt->close();
    
    header("Location: manage.php");
    exit();
}

// Get all users with student semester info
$usersSql = "SELECT u.*, p.first_name, p.last_name, p.phone, s.current_semester FROM users u 
             LEFT JOIN user_profiles p ON u.user_id = p.user_id 
             LEFT JOIN students s ON u.user_id = s.user_id
             ORDER BY u.created_at DESC";
$usersResult = $conn->query($usersSql);

// Get programs for student creation
$programsSql = "SELECT program_id, program_name FROM programs WHERE status = 'active'";
$programs = $conn->query($programsSql);

// Get departments for faculty creation
$departmentsSql = "SELECT department_id, department_name FROM departments WHERE status = 'active'";
$departments = $conn->query($departmentsSql);

$pageTitle = 'User Management';
include __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-users-cog me-2"></i>User Management</h2>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createUserModal">
            <i class="fas fa-plus me-2"></i>Create New User
        </button>
    </div>
    
    <?php if ($error): ?>
        <?php echo showError($error); ?>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <?php echo showSuccess($success); ?>
    <?php endif; ?>
    
    <!-- Users Table -->
    <div class="card">
        <div class="card-header">
            <i class="fas fa-list me-2"></i>All Users
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table custom-table" id="usersTable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($user = $usersResult->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $user['user_id']; ?></td>
                            <td><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></td>
                            <td><?php echo htmlspecialchars($user['username']); ?></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td><span class="badge bg-<?php 
                                echo $user['role'] === 'admin' ? 'danger' : ($user['role'] === 'faculty' ? 'info' : 'success'); 
                            ?>"><?php echo ucfirst($user['role']); ?></span></td>
                            <td><span class="badge bg-<?php echo $user['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                <?php echo ucfirst($user['status']); ?></span>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                            <td>
                                <button class="btn btn-sm btn-info" data-bs-toggle="modal" 
                                        data-bs-target="#editUserModal<?php echo $user['user_id']; ?>" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <a href="?toggle_status=<?php echo $user['user_id']; ?>&status=<?php echo $user['status'] === 'active' ? 'inactive' : 'active'; ?>" 
                                   class="btn btn-sm btn-<?php echo $user['status'] === 'active' ? 'warning' : 'success'; ?>"
                                   title="<?php echo $user['status'] === 'active' ? 'Deactivate' : 'Activate'; ?>">
                                    <i class="fas fa-<?php echo $user['status'] === 'active' ? 'ban' : 'check'; ?>"></i>
                                </a>
                            </td>
                        </tr>
                        
                        <!-- Edit User Modal -->
                        <div class="modal fade" id="editUserModal<?php echo $user['user_id']; ?>" tabindex="-1">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title"><i class="fas fa-user-edit me-2"></i>Edit User - <?php echo htmlspecialchars($user['username']); ?></h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form method="POST" action="">
                                        <div class="modal-body">
                                            <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                            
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
                                                    <label class="form-label">Username</label>
                                                    <input type="text" class="form-control" name="username" 
                                                           value="<?php echo htmlspecialchars($user['username']); ?>" required>
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label">Email</label>
                                                    <input type="email" class="form-control" name="email" 
                                                           value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                                </div>
                                            </div>
                                            
                                            <div class="row">
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label">Password <small class="text-muted">(Leave blank to keep current)</small></label>
                                                    <input type="password" class="form-control" name="password" minlength="6">
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label">Phone</label>
                                                    <input type="tel" class="form-control" name="phone" 
                                                           value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                                                </div>
                                            </div>
                                            
                                            <div class="row">
                                                <div class="col-md-4 mb-3">
                                                    <label class="form-label">Role</label>
                                                    <input type="text" class="form-control" value="<?php echo ucfirst($user['role']); ?>" disabled>
                                                    <small class="text-muted">Role cannot be changed</small>
                                                </div>
                                                <?php if ($user['role'] === 'student'): ?>
                                                <div class="col-md-4 mb-3">
                                                    <label class="form-label">Current Semester</label>
                                                    <select class="form-select" name="semester" required>
                                                        <?php for ($i = 1; $i <= 8; $i++): ?>
                                                        <option value="<?php echo $i; ?>" <?php echo ($user['current_semester'] ?? 1) == $i ? 'selected' : ''; ?>>Semester <?php echo $i; ?></option>
                                                        <?php endfor; ?>
                                                    </select>
                                                </div>
                                                <?php endif; ?>
                                                <div class="col-md-<?php echo $user['role'] === 'student' ? '4' : '8'; ?> mb-3">
                                                    <label class="form-label">Status</label>
                                                    <select class="form-select" name="status" required>
                                                        <option value="active" <?php echo $user['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                                                        <option value="inactive" <?php echo $user['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                                        <option value="suspended" <?php echo $user['status'] === 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                                                    </select>
                                                </div>
                                            </div>
                                            
                                            <div class="alert alert-info mb-0">
                                                <i class="fas fa-lightbulb me-2"></i>
                                                <small><strong>Tip:</strong> Leave the password field empty to keep the current password unchanged.</small>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" name="update_user" class="btn btn-primary">Save Changes</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Create User Modal -->
<div class="modal fade" id="createUserModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-user-plus me-2"></i>Create New User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">First Name</label>
                            <input type="text" class="form-control" name="first_name" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Last Name</label>
                            <input type="text" class="form-control" name="last_name" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Username</label>
                            <input type="text" class="form-control" name="username" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="email" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" class="form-control" name="password" required minlength="6">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Phone</label>
                            <input type="tel" class="form-control" name="phone">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Role</label>
                            <select class="form-select" name="role" id="userRole" required>
                                <option value="student" selected>Student</option>
                                <option value="faculty">Faculty</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3" id="semesterFieldCreate">
                            <label class="form-label">Current Semester</label>
                            <select class="form-select" name="semester" id="semesterCreate">
                                <?php for ($i = 1; $i <= 8; $i++): ?>
                                <option value="<?php echo $i; ?>" <?php echo $i === 1 ? 'selected' : ''; ?>>Semester <?php echo $i; ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>
                    
                    <!-- Student-specific fields -->
                    <div id="studentFields" class="role-specific-fields">
                        <div class="mb-3">
                            <label class="form-label">Program</label>
                            <select class="form-select" name="program_id">
                                <?php while ($program = $programs->fetch_assoc()): ?>
                                <option value="<?php echo $program['program_id']; ?>">
                                    <?php echo htmlspecialchars($program['program_name']); ?>
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>
                    
                    <!-- Faculty-specific fields -->
                    <div id="facultyFields" class="role-specific-fields" style="display: none;">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Department</label>
                                <select class="form-select" name="department_id">
                                    <?php while ($dept = $departments->fetch_assoc()): ?>
                                    <option value="<?php echo $dept['department_id']; ?>">
                                        <?php echo htmlspecialchars($dept['department_name']); ?>
                                    </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Designation</label>
                                <select class="form-select" name="designation">
                                    <option value="professor">Professor</option>
                                    <option value="associate_professor">Associate Professor</option>
                                    <option value="assistant_professor">Assistant Professor</option>
                                    <option value="lecturer" selected>Lecturer</option>
                                    <option value="visiting_faculty">Visiting Faculty</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="create_user" class="btn btn-primary">Create User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    // Show/hide role-specific fields
    document.getElementById('userRole').addEventListener('change', function() {
        document.getElementById('studentFields').style.display = 'none';
        document.getElementById('facultyFields').style.display = 'none';
        document.getElementById('semesterFieldCreate').style.display = 'none';
        
        if (this.value === 'student') {
            document.getElementById('studentFields').style.display = 'block';
            document.getElementById('semesterFieldCreate').style.display = 'block';
        } else if (this.value === 'faculty') {
            document.getElementById('facultyFields').style.display = 'block';
        }
    });
</script>

<?php 
closeDBConnection($conn);
include __DIR__ . '/../../includes/footer.php'; 
?>
