<?php
/**
 * Departments Management Page
 * Course & Department Module
 */

require_once __DIR__ . '/../../includes/auth.php';
requireAdmin();

$conn = getDBConnection();
$error = '';
$success = '';

// Handle department creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_department'])) {
    $deptCode = strtoupper(sanitize($conn, $_POST['department_code']));
    $deptName = sanitize($conn, $_POST['department_name']);
    $description = sanitize($conn, $_POST['description']);
    $establishedYear = intval($_POST['established_year']);
    
    // Check if department code exists
    $checkSql = "SELECT department_id FROM departments WHERE department_code = ?";
    $checkStmt = $conn->prepare($checkSql);
    $checkStmt->bind_param("s", $deptCode);
    $checkStmt->execute();
    
    if ($checkStmt->get_result()->num_rows > 0) {
        $error = 'Department code already exists.';
    } else {
        $insertSql = "INSERT INTO departments (department_code, department_name, description, established_year) 
                      VALUES (?, ?, ?, ?)";
        $insertStmt = $conn->prepare($insertSql);
        $insertStmt->bind_param("sssi", $deptCode, $deptName, $description, $establishedYear);
        
        if ($insertStmt->execute()) {
            $success = 'Department created successfully!';
            logActivity(getCurrentUserId(), 'DEPARTMENT_CREATE', 'Created department: ' . $deptCode);
        } else {
            $error = 'Failed to create department.';
        }
        $insertStmt->close();
    }
    $checkStmt->close();
}

// Handle department update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_department'])) {
    $deptId = intval($_POST['department_id']);
    $deptName = sanitize($conn, $_POST['department_name']);
    $description = sanitize($conn, $_POST['description']);
    $headOfDept = intval($_POST['head_of_department']) ?: null;
    $status = $_POST['status'];
    
    $updateSql = "UPDATE departments SET department_name = ?, description = ?, head_of_department = ?, status = ? 
                  WHERE department_id = ?";
    $updateStmt = $conn->prepare($updateSql);
    $updateStmt->bind_param("ssisi", $deptName, $description, $headOfDept, $status, $deptId);
    
    if ($updateStmt->execute()) {
        $success = 'Department updated successfully!';
        logActivity(getCurrentUserId(), 'DEPARTMENT_UPDATE', 'Updated department ID: ' . $deptId);
    } else {
        $error = 'Failed to update department.';
    }
    $updateStmt->close();
}

// Get all departments with head info
$deptsSql = "SELECT d.*, p.first_name, p.last_name 
             FROM departments d
             LEFT JOIN faculty f ON d.head_of_department = f.faculty_id
             LEFT JOIN users u ON f.user_id = u.user_id
             LEFT JOIN user_profiles p ON u.user_id = p.user_id
             ORDER BY d.department_name";
$departments = $conn->query($deptsSql);

// Get faculty for head of department dropdown
$facultySql = "SELECT f.faculty_id, f.faculty_code, p.first_name, p.last_name 
               FROM faculty f
               JOIN users u ON f.user_id = u.user_id
               LEFT JOIN user_profiles p ON u.user_id = p.user_id
               WHERE f.status = 'active'
               ORDER BY p.last_name";
$faculty = $conn->query($facultySql);

closeDBConnection($conn);

$pageTitle = 'Department Management';
include __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-building me-2"></i>Department Management</h2>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createDeptModal">
            <i class="fas fa-plus me-2"></i>Add New Department
        </button>
    </div>
    
    <?php if ($error): ?>
        <?php echo showError($error); ?>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <?php echo showSuccess($success); ?>
    <?php endif; ?>
    
    <!-- Departments Grid -->
    <div class="row">
        <?php while ($dept = $departments->fetch_assoc()): ?>
        <div class="col-md-4 mb-4">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span class="badge bg-primary"><?php echo htmlspecialchars($dept['department_code']); ?></span>
                    <span class="badge bg-<?php echo $dept['status'] === 'active' ? 'success' : 'secondary'; ?>">
                        <?php echo ucfirst($dept['status']); ?>
                    </span>
                </div>
                <div class="card-body">
                    <h5 class="card-title"><?php echo htmlspecialchars($dept['department_name']); ?></h5>
                    <p class="card-text text-muted"><?php echo htmlspecialchars($dept['description'] ?? 'No description'); ?></p>
                    
                    <hr>
                    
                    <div class="d-flex justify-content-between">
                        <span><i class="fas fa-user-tie me-2"></i>Head:</span>
                        <span><?php echo $dept['first_name'] ? htmlspecialchars($dept['first_name'] . ' ' . $dept['last_name']) : 'Not Assigned'; ?></span>
                    </div>
                    <div class="d-flex justify-content-between mt-2">
                        <span><i class="fas fa-calendar me-2"></i>Established:</span>
                        <span><?php echo $dept['established_year'] ?? 'N/A'; ?></span>
                    </div>
                </div>
                <div class="card-footer">
                    <button class="btn btn-sm btn-outline-primary w-100" data-bs-toggle="modal" 
                            data-bs-target="#editDeptModal<?php echo $dept['department_id']; ?>">
                        <i class="fas fa-edit me-2"></i>Edit Department
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Edit Department Modal -->
        <div class="modal fade" id="editDeptModal<?php echo $dept['department_id']; ?>" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Department</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form method="POST" action="">
                        <div class="modal-body">
                            <input type="hidden" name="department_id" value="<?php echo $dept['department_id']; ?>">
                            
                            <div class="mb-3">
                                <label class="form-label">Department Code</label>
                                <input type="text" class="form-control" value="<?php echo htmlspecialchars($dept['department_code']); ?>" disabled>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Department Name</label>
                                <input type="text" class="form-control" name="department_name" 
                                       value="<?php echo htmlspecialchars($dept['department_name']); ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Description</label>
                                <textarea class="form-control" name="description" rows="3"><?php echo htmlspecialchars($dept['description'] ?? ''); ?></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Head of Department</label>
                                <select class="form-select" name="head_of_department">
                                    <option value="">-- Select Head --</option>
                                    <?php 
                                    $faculty->data_seek(0);
                                    while ($f = $faculty->fetch_assoc()): 
                                    ?>
                                    <option value="<?php echo $f['faculty_id']; ?>" 
                                        <?php echo $dept['head_of_department'] == $f['faculty_id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($f['first_name'] . ' ' . $f['last_name'] . ' (' . $f['faculty_code'] . ')'); ?>
                                    </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Status</label>
                                <select class="form-select" name="status">
                                    <option value="active" <?php echo $dept['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                                    <option value="inactive" <?php echo $dept['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                </select>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" name="update_department" class="btn btn-primary">Save Changes</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
</div>

<!-- Create Department Modal -->
<div class="modal fade" id="createDeptModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Add New Department</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Department Code</label>
                        <input type="text" class="form-control" name="department_code" 
                               placeholder="e.g., CSE" maxlength="10" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Department Name</label>
                        <input type="text" class="form-control" name="department_name" 
                               placeholder="e.g., Computer Science and Engineering" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" rows="3"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Established Year</label>
                        <input type="number" class="form-control" name="established_year" 
                               value="<?php echo date('Y'); ?>" min="1900" max="<?php echo date('Y'); ?>">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="create_department" class="btn btn-primary">Create Department</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
