<?php
/**
 * Student Profile Page
 * Student Management Module
 */

require_once __DIR__ . '/../../includes/auth.php';
requireLogin();

$conn = getDBConnection();
$error = '';
$success = '';

// Get student ID
if (isStudent()) {
    // Students can only view their own profile
    $sql = "SELECT student_id FROM students WHERE user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 0) {
        header("Location: /university-management-system/index.php");
        exit();
    }
    $studentId = $result->fetch_assoc()['student_id'];
    $stmt->close();
} else {
    // Admin/Faculty can view any student
    $studentId = intval($_GET['id'] ?? 0);
    if ($studentId === 0) {
        header("Location: list.php");
        exit();
    }
}

// Get student details
$studentSql = "SELECT s.*, u.email, u.username, u.status as user_status, u.created_at,
               p.first_name, p.last_name, p.phone, p.address, p.city, p.state, p.country, 
               p.postal_code, p.date_of_birth, p.gender, p.profile_image, p.bio,
               pr.program_name, pr.degree_type, pr.duration_years, pr.total_credits,
               d.department_name
               FROM students s
               JOIN users u ON s.user_id = u.user_id
               LEFT JOIN user_profiles p ON u.user_id = p.user_id
               JOIN programs pr ON s.program_id = pr.program_id
               JOIN departments d ON pr.department_id = d.department_id
               WHERE s.student_id = ?";
$studentStmt = $conn->prepare($studentSql);
$studentStmt->bind_param("i", $studentId);
$studentStmt->execute();
$student = $studentStmt->get_result()->fetch_assoc();
$studentStmt->close();

if (!$student) {
    header("Location: list.php");
    exit();
}

// Get enrollment history
$historySql = "SELECT * FROM student_enrollment_history WHERE student_id = ? ORDER BY academic_year DESC, semester DESC";
$historyStmt = $conn->prepare($historySql);
$historyStmt->bind_param("i", $studentId);
$historyStmt->execute();
$enrollmentHistory = $historyStmt->get_result();
$historyStmt->close();

// Get current courses
$coursesSql = "SELECT ce.*, c.course_code, c.course_name, c.credits, 
               f.faculty_id, p.first_name as faculty_first, p.last_name as faculty_last
               FROM course_enrollments ce
               JOIN courses c ON ce.course_id = c.course_id
               JOIN faculty f ON ce.faculty_id = f.faculty_id
               JOIN users u ON f.user_id = u.user_id
               LEFT JOIN user_profiles p ON u.user_id = p.user_id
               WHERE ce.student_id = ? AND ce.status = 'enrolled'
               ORDER BY c.course_name";
$coursesStmt = $conn->prepare($coursesSql);
$coursesStmt->bind_param("i", $studentId);
$coursesStmt->execute();
$currentCourses = $coursesStmt->get_result();
$coursesStmt->close();

// Get attendance summary
$attendanceSql = "SELECT 
    COUNT(CASE WHEN ar.status = 'present' THEN 1 END) as present_count,
    COUNT(CASE WHEN ar.status = 'absent' THEN 1 END) as absent_count,
    COUNT(CASE WHEN ar.status = 'late' THEN 1 END) as late_count,
    COUNT(*) as total_classes
    FROM attendance_records ar
    JOIN course_enrollments ce ON ar.enrollment_id = ce.enrollment_id
    WHERE ce.student_id = ?";
$attendanceStmt = $conn->prepare($attendanceSql);
$attendanceStmt->bind_param("i", $studentId);
$attendanceStmt->execute();
$attendanceData = $attendanceStmt->get_result()->fetch_assoc();
$attendanceStmt->close();

$attendancePercentage = $attendanceData['total_classes'] > 0 
    ? round((($attendanceData['present_count'] + $attendanceData['late_count']) / $attendanceData['total_classes']) * 100, 2) 
    : 0;

// Get fee summary
$feeSql = "SELECT 
    SUM(sf.amount) as total_fees,
    SUM(sf.paid_amount) as paid_fees,
    SUM(sf.balance_amount) as pending_fees
    FROM student_fees sf
    WHERE sf.student_id = ?";
$feeStmt = $conn->prepare($feeSql);
$feeStmt->bind_param("i", $studentId);
$feeStmt->execute();
$feeData = $feeStmt->get_result()->fetch_assoc();
$feeStmt->close();

closeDBConnection($conn);

$pageTitle = 'Student Profile';
include __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-user-graduate me-2"></i>Student Profile</h2>
        <a href="list.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back to List
        </a>
    </div>
    
    <div class="row">
        <!-- Left Column - Basic Info -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-body text-center">
                    <img src="<?php echo $student['profile_image'] ?? '/university-management-system/assets/images/default-avatar.png'; ?>" 
                         alt="Profile" class="rounded-circle mb-3" style="width: 150px; height: 150px; object-fit: cover;">
                    <h4><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></h4>
                    <p class="text-muted"><?php echo htmlspecialchars($student['program_name']); ?></p>
                    <span class="badge bg-<?php echo $student['academic_status'] === 'active' ? 'success' : 'warning'; ?> mb-3">
                        <?php echo ucfirst($student['academic_status']); ?>
                    </span>
                    
                    <hr>
                    
                    <table class="table table-borderless text-start">
                        <tr>
                            <td><strong>Student ID:</strong></td>
                            <td><?php echo htmlspecialchars($student['student_code']); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Enrollment No:</strong></td>
                            <td><?php echo htmlspecialchars($student['enrollment_number']); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Email:</strong></td>
                            <td><?php echo htmlspecialchars($student['email']); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Phone:</strong></td>
                            <td><?php echo htmlspecialchars($student['phone'] ?? 'N/A'); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Current Semester:</strong></td>
                            <td><?php echo $student['current_semester']; ?></td>
                        </tr>
                    </table>
                </div>
            </div>
            
            <!-- Statistics -->
            <div class="card mt-3">
                <div class="card-header">
                    <i class="fas fa-chart-pie me-2"></i>Statistics
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-6 mb-3">
                            <h5 class="text-primary"><?php echo $attendancePercentage; ?>%</h5>
                            <small class="text-muted">Attendance</small>
                        </div>
                        <div class="col-6 mb-3">
                            <h5 class="text-success"><?php echo $currentCourses->num_rows; ?></h5>
                            <small class="text-muted">Current Courses</small>
                        </div>
                        <div class="col-6">
                            <h5 class="text-info">₹<?php echo number_format($feeData['paid_fees'] ?? 0, 0); ?></h5>
                            <small class="text-muted">Fees Paid</small>
                        </div>
                        <div class="col-6">
                            <h5 class="text-warning">₹<?php echo number_format($feeData['pending_fees'] ?? 0, 0); ?></h5>
                            <small class="text-muted">Pending Fees</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Right Column - Details -->
        <div class="col-md-8">
            <!-- Personal Information -->
            <div class="card mb-3">
                <div class="card-header">
                    <i class="fas fa-user me-2"></i>Personal Information
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <td><strong>Date of Birth:</strong></td>
                                    <td><?php echo $student['date_of_birth'] ? date('M d, Y', strtotime($student['date_of_birth'])) : 'N/A'; ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Gender:</strong></td>
                                    <td><?php echo ucfirst($student['gender'] ?? 'N/A'); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Address:</strong></td>
                                    <td><?php echo nl2br(htmlspecialchars($student['address'] ?? 'N/A')); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>City:</strong></td>
                                    <td><?php echo htmlspecialchars($student['city'] ?? 'N/A'); ?></td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <td><strong>State:</strong></td>
                                    <td><?php echo htmlspecialchars($student['state'] ?? 'N/A'); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Country:</strong></td>
                                    <td><?php echo htmlspecialchars($student['country'] ?? 'N/A'); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Postal Code:</strong></td>
                                    <td><?php echo htmlspecialchars($student['postal_code'] ?? 'N/A'); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Guardian:</strong></td>
                                    <td><?php echo htmlspecialchars($student['guardian_name'] ?? 'N/A'); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Guardian Phone:</strong></td>
                                    <td><?php echo htmlspecialchars($student['guardian_phone'] ?? 'N/A'); ?></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Academic Information -->
            <div class="card mb-3">
                <div class="card-header">
                    <i class="fas fa-graduation-cap me-2"></i>Academic Information
                </div>
                <div class="card-body">
                    <table class="table table-borderless">
                        <tr>
                            <td><strong>Program:</strong></td>
                            <td><?php echo htmlspecialchars($student['program_name']); ?> (<?php echo ucfirst($student['degree_type']); ?>)</td>
                        </tr>
                        <tr>
                            <td><strong>Department:</strong></td>
                            <td><?php echo htmlspecialchars($student['department_name']); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Duration:</strong></td>
                            <td><?php echo $student['duration_years']; ?> Years</td>
                        </tr>
                        <tr>
                            <td><strong>Total Credits:</strong></td>
                            <td><?php echo $student['total_credits']; ?></td>
                        </tr>
                        <tr>
                            <td><strong>Admission Date:</strong></td>
                            <td><?php echo date('M d, Y', strtotime($student['admission_date'])); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Expected Graduation:</strong></td>
                            <td><?php echo $student['expected_graduation'] ? date('M d, Y', strtotime($student['expected_graduation'])) : 'Not Set'; ?></td>
                        </tr>
                    </table>
                </div>
            </div>
            
            <!-- Current Courses -->
            <div class="card mb-3">
                <div class="card-header">
                    <i class="fas fa-book me-2"></i>Current Courses
                </div>
                <div class="card-body">
                    <?php if ($currentCourses->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Course Code</th>
                                    <th>Course Name</th>
                                    <th>Credits</th>
                                    <th>Instructor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($course = $currentCourses->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($course['course_code']); ?></td>
                                    <td><?php echo htmlspecialchars($course['course_name']); ?></td>
                                    <td><?php echo $course['credits']; ?></td>
                                    <td><?php echo htmlspecialchars($course['faculty_first'] . ' ' . $course['faculty_last']); ?></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <p class="text-muted mb-0">No enrolled courses.</p>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Bio -->
            <?php if ($student['bio']): ?>
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-info-circle me-2"></i>Bio
                </div>
                <div class="card-body">
                    <p class="mb-0"><?php echo nl2br(htmlspecialchars($student['bio'])); ?></p>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
