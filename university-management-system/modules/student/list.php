<?php
/**
 * Student List Page
 * Student Management Module
 */

require_once __DIR__ . '/../../includes/auth.php';
requireLogin();

$conn = getDBConnection();
$error = '';
$success = '';

// Only admin and faculty can view all students
if (!isAdmin() && !isFaculty()) {
    header("Location: /university-management-system/modules/user/unauthorized.php");
    exit();
}

// Handle student admission (admin only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admit_student']) && isAdmin()) {
    $firstName = sanitize($conn, $_POST['first_name']);
    $lastName = sanitize($conn, $_POST['last_name']);
    $email = sanitize($conn, $_POST['email']);
    $phone = sanitize($conn, $_POST['phone']);
    $programId = intval($_POST['program_id']);
    $dateOfBirth = $_POST['date_of_birth'];
    $gender = $_POST['gender'];
    $guardianName = sanitize($conn, $_POST['guardian_name']);
    $guardianPhone = sanitize($conn, $_POST['guardian_phone']);
    
    // Generate unique codes
    $username = strtolower($firstName . '.' . $lastName . rand(100, 999));
    $studentCode = generateUniqueCode('STU');
    $enrollmentNumber = generateUniqueCode('ENR');
    $password = password_hash('student123', PASSWORD_DEFAULT);
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Create user account
        $userSql = "INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, 'student')";
        $userStmt = $conn->prepare($userSql);
        $userStmt->bind_param("sss", $username, $email, $password);
        $userStmt->execute();
        $userId = $userStmt->insert_id;
        $userStmt->close();
        
        // Create user profile
        $profileSql = "INSERT INTO user_profiles (user_id, first_name, last_name, phone, date_of_birth, gender) 
                      VALUES (?, ?, ?, ?, ?, ?)";
        $profileStmt = $conn->prepare($profileSql);
        $profileStmt->bind_param("isssss", $userId, $firstName, $lastName, $phone, $dateOfBirth, $gender);
        $profileStmt->execute();
        $profileStmt->close();
        
        // Create student record
        $studentSql = "INSERT INTO students (user_id, student_code, enrollment_number, program_id, admission_date, 
                       guardian_name, guardian_phone) VALUES (?, ?, ?, ?, CURDATE(), ?, ?)";
        $studentStmt = $conn->prepare($studentSql);
        $studentStmt->bind_param("ississ", $userId, $studentCode, $enrollmentNumber, $programId, $guardianName, $guardianPhone);
        $studentStmt->execute();
        $studentStmt->close();
        
        $conn->commit();
        $success = 'Student admitted successfully! Username: ' . $username . ' | Password: student123';
        logActivity(getCurrentUserId(), 'STUDENT_ADMISSION', 'Admitted new student: ' . $studentCode);
    } catch (Exception $e) {
        $conn->rollback();
        $error = 'Failed to admit student: ' . $e->getMessage();
    }
}

// Get all students
$studentsSql = "SELECT s.*, u.email, p.first_name, p.last_name, p.phone, pr.program_name, d.department_name 
                FROM students s
                JOIN users u ON s.user_id = u.user_id
                LEFT JOIN user_profiles p ON u.user_id = p.user_id
                JOIN programs pr ON s.program_id = pr.program_id
                JOIN departments d ON pr.department_id = d.department_id
                ORDER BY s.admission_date DESC";
$students = $conn->query($studentsSql);

// Get programs for admission form
$programsSql = "SELECT program_id, program_name FROM programs WHERE status = 'active'";
$programs = $conn->query($programsSql);

closeDBConnection($conn);

$pageTitle = 'Student Management';
include __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-user-graduate me-2"></i>Student Management</h2>
        <?php if (isAdmin()): ?>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#admitStudentModal">
            <i class="fas fa-plus me-2"></i>Admit New Student
        </button>
        <?php endif; ?>
    </div>
    
    <?php if ($error): ?>
        <?php echo showError($error); ?>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <?php echo showSuccess($success); ?>
    <?php endif; ?>
    
    <!-- Students Table -->
    <div class="card">
        <div class="card-header">
            <div class="row align-items-center">
                <div class="col">
                    <i class="fas fa-list me-2"></i>All Students
                </div>
                <div class="col-auto">
                    <input type="text" class="form-control form-control-sm" id="searchStudents" 
                           placeholder="Search students..." onkeyup="searchTable('searchStudents', 'studentsTable')">
                </div>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table custom-table" id="studentsTable">
                    <thead>
                        <tr>
                            <th>Student ID</th>
                            <th>Name</th>
                            <th>Program</th>
                            <th>Department</th>
                            <th>Semester</th>
                            <th>Status</th>
                            <th>Admission Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($student = $students->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($student['student_code']); ?></td>
                            <td><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></td>
                            <td><?php echo htmlspecialchars($student['program_name']); ?></td>
                            <td><?php echo htmlspecialchars($student['department_name']); ?></td>
                            <td><?php echo $student['current_semester']; ?></td>
                            <td><span class="badge bg-<?php 
                                echo $student['academic_status'] === 'active' ? 'success' : 
                                    ($student['academic_status'] === 'graduated' ? 'info' : 'warning'); 
                            ?>"><?php echo ucfirst($student['academic_status']); ?></span></td>
                            <td><?php echo date('M d, Y', strtotime($student['admission_date'])); ?></td>
                            <td>
                                <a href="profile.php?id=<?php echo $student['student_id']; ?>" class="btn btn-sm btn-info" title="View Profile">
                                    <i class="fas fa-eye"></i>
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

<?php if (isAdmin()): ?>
<!-- Admit Student Modal -->
<div class="modal fade" id="admitStudentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-user-plus me-2"></i>Admit New Student</h5>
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
                            <label class="form-label">Date of Birth</label>
                            <input type="date" class="form-control" name="date_of_birth" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Gender</label>
                            <select class="form-select" name="gender" required>
                                <option value="male">Male</option>
                                <option value="female">Female</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Program</label>
                        <select class="form-select" name="program_id" required>
                            <?php while ($program = $programs->fetch_assoc()): ?>
                            <option value="<?php echo $program['program_id']; ?>">
                                <?php echo htmlspecialchars($program['program_name']); ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Guardian Name</label>
                            <input type="text" class="form-control" name="guardian_name">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Guardian Phone</label>
                            <input type="tel" class="form-control" name="guardian_phone">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="admit_student" class="btn btn-primary">Admit Student</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
