<?php
/**
 * Faculty List Page
 * Faculty Management Module
 */

require_once __DIR__ . '/../../includes/auth.php';
requireAdmin();

$conn = getDBConnection();
$error = '';
$success = '';

// Handle faculty creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_faculty'])) {
    $firstName = sanitize($conn, $_POST['first_name']);
    $lastName = sanitize($conn, $_POST['last_name']);
    $email = sanitize($conn, $_POST['email']);
    $phone = sanitize($conn, $_POST['phone']);
    $departmentId = intval($_POST['department_id']);
    $designation = $_POST['designation'];
    $specialization = sanitize($conn, $_POST['specialization']);
    $qualifications = sanitize($conn, $_POST['qualifications']);
    $experienceYears = intval($_POST['experience_years']);
    
    // Generate unique codes
    $username = strtolower($firstName . '.' . $lastName . rand(100, 999));
    $facultyCode = generateUniqueCode('FAC');
    $password = password_hash('faculty123', PASSWORD_DEFAULT);
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Create user account
        $userSql = "INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, 'faculty')";
        $userStmt = $conn->prepare($userSql);
        $userStmt->bind_param("sss", $username, $email, $password);
        $userStmt->execute();
        $userId = $userStmt->insert_id;
        $userStmt->close();
        
        // Create user profile
        $profileSql = "INSERT INTO user_profiles (user_id, first_name, last_name, phone) VALUES (?, ?, ?, ?)";
        $profileStmt = $conn->prepare($profileSql);
        $profileStmt->bind_param("isss", $userId, $firstName, $lastName, $phone);
        $profileStmt->execute();
        $profileStmt->close();
        
        // Create faculty record
        $facultySql = "INSERT INTO faculty (user_id, faculty_code, department_id, designation, specialization, 
                       qualifications, experience_years, joining_date) 
                       VALUES (?, ?, ?, ?, ?, ?, ?, CURDATE())";
        $facultyStmt = $conn->prepare($facultySql);
        $facultyStmt->bind_param("isssssi", $userId, $facultyCode, $departmentId, $designation, 
            $specialization, $qualifications, $experienceYears);
        $facultyStmt->execute();
        $facultyStmt->close();
        
        $conn->commit();
        $success = 'Faculty created successfully! Username: ' . $username . ' | Password: faculty123';
        logActivity(getCurrentUserId(), 'FACULTY_CREATE', 'Created new faculty: ' . $facultyCode);
    } catch (Exception $e) {
        $conn->rollback();
        $error = 'Failed to create faculty: ' . $e->getMessage();
    }
}

// Get all faculty
$facultySql = "SELECT f.*, u.email, p.first_name, p.last_name, p.phone, d.department_name 
               FROM faculty f
               JOIN users u ON f.user_id = u.user_id
               LEFT JOIN user_profiles p ON u.user_id = p.user_id
               JOIN departments d ON f.department_id = d.department_id
               ORDER BY f.joining_date DESC";
$faculty = $conn->query($facultySql);

// Get departments for form
$departmentsSql = "SELECT department_id, department_name FROM departments WHERE status = 'active'";
$departments = $conn->query($departmentsSql);

closeDBConnection($conn);

$pageTitle = 'Faculty Management';
include __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-chalkboard-teacher me-2"></i>Faculty Management</h2>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createFacultyModal">
            <i class="fas fa-plus me-2"></i>Add New Faculty
        </button>
    </div>
    
    <?php if ($error): ?>
        <?php echo showError($error); ?>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <?php echo showSuccess($success); ?>
    <?php endif; ?>
    
    <!-- Faculty Table -->
    <div class="card">
        <div class="card-header">
            <div class="row align-items-center">
                <div class="col">
                    <i class="fas fa-list me-2"></i>All Faculty Members
                </div>
                <div class="col-auto">
                    <input type="text" class="form-control form-control-sm" id="searchFaculty" 
                           placeholder="Search faculty..." onkeyup="searchTable('searchFaculty', 'facultyTable')">
                </div>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table custom-table" id="facultyTable">
                    <thead>
                        <tr>
                            <th>Faculty ID</th>
                            <th>Name</th>
                            <th>Department</th>
                            <th>Designation</th>
                            <th>Experience</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($f = $faculty->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($f['faculty_code']); ?></td>
                            <td><?php echo htmlspecialchars($f['first_name'] . ' ' . $f['last_name']); ?></td>
                            <td><?php echo htmlspecialchars($f['department_name']); ?></td>
                            <td><?php echo ucwords(str_replace('_', ' ', $f['designation'])); ?></td>
                            <td><?php echo $f['experience_years']; ?> years</td>
                            <td><span class="badge bg-<?php echo $f['status'] === 'active' ? 'success' : 'warning'; ?>">
                                <?php echo ucfirst($f['status']); ?></span>
                            </td>
                            <td>
                                <a href="profile.php?id=<?php echo $f['faculty_id']; ?>" class="btn btn-sm btn-info" title="View Profile">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="assign-course.php?id=<?php echo $f['faculty_id']; ?>" class="btn btn-sm btn-success" title="Assign Course">
                                    <i class="fas fa-book"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Create Faculty Modal -->
<div class="modal fade" id="createFacultyModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-user-plus me-2"></i>Add New Faculty</h5>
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
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="email" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Phone</label>
                            <input type="tel" class="form-control" name="phone">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Department</label>
                            <select class="form-select" name="department_id" required>
                                <?php while ($dept = $departments->fetch_assoc()): ?>
                                <option value="<?php echo $dept['department_id']; ?>">
                                    <?php echo htmlspecialchars($dept['department_name']); ?>
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Designation</label>
                            <select class="form-select" name="designation" required>
                                <option value="professor">Professor</option>
                                <option value="associate_professor">Associate Professor</option>
                                <option value="assistant_professor">Assistant Professor</option>
                                <option value="lecturer" selected>Lecturer</option>
                                <option value="visiting_faculty">Visiting Faculty</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Specialization</label>
                        <input type="text" class="form-control" name="specialization" placeholder="e.g., Machine Learning, Database Systems">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Qualifications</label>
                        <textarea class="form-control" name="qualifications" rows="2" placeholder="e.g., Ph.D. in Computer Science, M.Tech"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Experience (Years)</label>
                        <input type="number" class="form-control" name="experience_years" min="0" value="0">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="create_faculty" class="btn btn-primary">Create Faculty</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
