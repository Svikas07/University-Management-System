<?php
/**
 * Main Dashboard
 * University Management System
 */

require_once __DIR__ . '/includes/auth.php';
requireLogin();

$conn = getDBConnection();
$userRole = getCurrentUserRole();
$userId = getCurrentUserId();

// Get dashboard statistics based on role
$stats = [];

if (isAdmin()) {
    // Admin statistics
    $stats['total_students'] = $conn->query("SELECT COUNT(*) as count FROM students WHERE academic_status = 'active'")->fetch_assoc()['count'];
    $stats['total_faculty'] = $conn->query("SELECT COUNT(*) as count FROM faculty WHERE status = 'active'")->fetch_assoc()['count'];
    $stats['total_courses'] = $conn->query("SELECT COUNT(*) as count FROM courses WHERE status = 'active'")->fetch_assoc()['count'];
    $stats['total_departments'] = $conn->query("SELECT COUNT(*) as count FROM departments WHERE status = 'active'")->fetch_assoc()['count'];
    
    // Recent activities
    $recentActivities = $conn->query("SELECT sl.*, u.username FROM system_logs sl 
                                      LEFT JOIN users u ON sl.user_id = u.user_id 
                                      ORDER BY sl.created_at DESC LIMIT 10");
    
    // Fee collection this month
    $feeStats = $conn->query("SELECT 
        SUM(amount_paid) as total_collected,
        COUNT(*) as total_payments
        FROM fee_payments 
        WHERE MONTH(payment_date) = MONTH(CURDATE()) AND YEAR(payment_date) = YEAR(CURDATE())")->fetch_assoc();
}

if (isStudent()) {
    // Student statistics
    $studentSql = "SELECT s.*, p.program_name FROM students s 
                   JOIN programs p ON s.program_id = p.program_id 
                   WHERE s.user_id = ?";
    $studentStmt = $conn->prepare($studentSql);
    $studentStmt->bind_param("i", $userId);
    $studentStmt->execute();
    $studentData = $studentStmt->get_result()->fetch_assoc();
    $studentStmt->close();
    
    // Get attendance percentage
    $attendanceSql = "SELECT 
        COUNT(CASE WHEN ar.status = 'present' THEN 1 END) as present_count,
        COUNT(*) as total_classes
        FROM attendance_records ar
        JOIN course_enrollments ce ON ar.enrollment_id = ce.enrollment_id
        WHERE ce.student_id = ? AND ce.academic_year = ?";
    $attendanceStmt = $conn->prepare($attendanceSql);
    $currentYear = date('Y') . '-' . (date('Y') + 1);
    $attendanceStmt->bind_param("is", $studentData['student_id'], $currentYear);
    $attendanceStmt->execute();
    $attendanceData = $attendanceStmt->get_result()->fetch_assoc();
    $attendanceStmt->close();
    
    $attendancePercentage = $attendanceData['total_classes'] > 0 
        ? round(($attendanceData['present_count'] / $attendanceData['total_classes']) * 100, 2) 
        : 0;
    
    // Get current CGPA
    $cgpaSql = "SELECT cgpa FROM cgpa_history WHERE student_id = ? ORDER BY academic_year DESC, semester DESC LIMIT 1";
    $cgpaStmt = $conn->prepare($cgpaSql);
    $cgpaStmt->bind_param("i", $studentData['student_id']);
    $cgpaStmt->execute();
    $cgpaResult = $cgpaStmt->get_result();
    $cgpaData = $cgpaResult->fetch_assoc();
    $cgpaStmt->close();
    
    // Get pending fees
    $feeSql = "SELECT SUM(balance_amount) as pending FROM student_fees WHERE student_id = ? AND status IN ('pending', 'partial', 'overdue')";
    $feeStmt = $conn->prepare($feeSql);
    $feeStmt->bind_param("i", $studentData['student_id']);
    $feeStmt->execute();
    $feeData = $feeStmt->get_result()->fetch_assoc();
    $feeStmt->close();
}

if (isFaculty()) {
    // Faculty statistics
    $facultySql = "SELECT f.*, d.department_name FROM faculty f 
                   JOIN departments d ON f.department_id = d.department_id 
                   WHERE f.user_id = ?";
    $facultyStmt = $conn->prepare($facultySql);
    $facultyStmt->bind_param("i", $userId);
    $facultyStmt->execute();
    $facultyData = $facultyStmt->get_result()->fetch_assoc();
    $facultyStmt->close();
    
    // Get assigned courses
    $coursesSql = "SELECT COUNT(*) as count FROM faculty_course_assignments 
                   WHERE faculty_id = ? AND status = 'active'";
    $coursesStmt = $conn->prepare($coursesSql);
    $coursesStmt->bind_param("i", $facultyData['faculty_id']);
    $coursesStmt->execute();
    $assignedCourses = $coursesStmt->get_result()->fetch_assoc()['count'];
    $coursesStmt->close();
    
    // Get total students
    $studentsSql = "SELECT COUNT(DISTINCT ce.student_id) as count 
                    FROM course_enrollments ce
                    JOIN faculty_course_assignments fca ON ce.course_id = fca.course_id
                    WHERE fca.faculty_id = ? AND ce.status = 'enrolled'";
    $studentsStmt = $conn->prepare($studentsSql);
    $studentsStmt->bind_param("i", $facultyData['faculty_id']);
    $studentsStmt->execute();
    $totalStudents = $studentsStmt->get_result()->fetch_assoc()['count'];
    $studentsStmt->close();
}

closeDBConnection($conn);

$pageTitle = 'Dashboard';
include __DIR__ . '/includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-tachometer-alt me-2"></i>Dashboard</h2>
        <span class="text-muted"><?php echo date('l, F d, Y'); ?></span>
    </div>
    
    <!-- Welcome Message -->
    <div class="alert alert-primary mb-4">
        <h5 class="mb-1"><i class="fas fa-hand-sparkles me-2"></i>Welcome back, <?php echo getCurrentUserName(); ?>!</h5>
        <p class="mb-0">You are logged in as <strong><?php echo ucfirst($userRole); ?></strong>.</p>
    </div>
    
    <?php if (isAdmin()): ?>
    <!-- Admin Dashboard -->
    <div class="row">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stat-card primary">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="stat-label">Total Students</div>
                        <div class="stat-value"><?php echo number_format($stats['total_students']); ?></div>
                    </div>
                    <i class="fas fa-user-graduate stat-icon text-primary"></i>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stat-card success">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="stat-label">Total Faculty</div>
                        <div class="stat-value"><?php echo number_format($stats['total_faculty']); ?></div>
                    </div>
                    <i class="fas fa-chalkboard-teacher stat-icon text-success"></i>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stat-card info">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="stat-label">Total Courses</div>
                        <div class="stat-value"><?php echo number_format($stats['total_courses']); ?></div>
                    </div>
                    <i class="fas fa-book stat-icon text-info"></i>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card stat-card warning">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="stat-label">Departments</div>
                        <div class="stat-value"><?php echo number_format($stats['total_departments']); ?></div>
                    </div>
                    <i class="fas fa-building stat-icon text-warning"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-history me-2"></i>Recent System Activities
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Time</th>
                                    <th>User</th>
                                    <th>Action</th>
                                    <th>Description</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($activity = $recentActivities->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo date('M d, H:i', strtotime($activity['created_at'])); ?></td>
                                    <td><?php echo htmlspecialchars($activity['username'] ?? 'System'); ?></td>
                                    <td><span class="badge bg-secondary"><?php echo $activity['action']; ?></span></td>
                                    <td><?php echo htmlspecialchars($activity['description']); ?></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-money-bill-wave me-2"></i>Fee Collection (This Month)
                </div>
                <div class="card-body">
                    <h3 class="text-primary">₹<?php echo number_format($feeStats['total_collected'] ?? 0, 2); ?></h3>
                    <p class="text-muted">From <?php echo $feeStats['total_payments'] ?? 0; ?> payments</p>
                    <a href="modules/fee/manage.php" class="btn btn-sm btn-primary">View Details</a>
                </div>
            </div>
            
            <div class="card mt-3">
                <div class="card-header">
                    <i class="fas fa-bolt me-2"></i>Quick Actions
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="modules/user/manage.php" class="btn btn-outline-primary btn-sm">
                            <i class="fas fa-user-plus me-2"></i>Create User
                        </a>
                        <a href="modules/course/courses.php" class="btn btn-outline-success btn-sm">
                            <i class="fas fa-book-medical me-2"></i>Add Course
                        </a>
                        <a href="modules/examination/exams.php" class="btn btn-outline-info btn-sm">
                            <i class="fas fa-calendar-plus me-2"></i>Schedule Exam
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <?php if (isStudent()): ?>
    <!-- Student Dashboard -->
    <div class="row">
        <div class="col-md-3">
            <div class="card stat-card primary">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="stat-label">Current Semester</div>
                        <div class="stat-value"><?php echo $studentData['current_semester']; ?></div>
                    </div>
                    <i class="fas fa-graduation-cap stat-icon text-primary"></i>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card stat-card success">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="stat-label">Attendance</div>
                        <div class="stat-value"><?php echo $attendancePercentage; ?>%</div>
                    </div>
                    <i class="fas fa-clipboard-check stat-icon text-success"></i>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card stat-card info">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="stat-label">CGPA</div>
                        <div class="stat-value"><?php echo $cgpaData['cgpa'] ?? 'N/A'; ?></div>
                    </div>
                    <i class="fas fa-chart-line stat-icon text-info"></i>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card stat-card warning">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="stat-label">Pending Fees</div>
                        <div class="stat-value">₹<?php echo number_format($feeData['pending'] ?? 0, 0); ?></div>
                    </div>
                    <i class="fas fa-dollar-sign stat-icon text-warning"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row mt-4">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-user-graduate me-2"></i>My Academic Info
                </div>
                <div class="card-body">
                    <table class="table table-borderless">
                        <tr>
                            <td><strong>Student ID:</strong></td>
                            <td><?php echo htmlspecialchars($studentData['student_code']); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Enrollment No:</strong></td>
                            <td><?php echo htmlspecialchars($studentData['enrollment_number']); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Program:</strong></td>
                            <td><?php echo htmlspecialchars($studentData['program_name']); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Admission Date:</strong></td>
                            <td><?php echo date('M d, Y', strtotime($studentData['admission_date'])); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Academic Status:</strong></td>
                            <td><span class="badge bg-<?php echo $studentData['academic_status'] === 'active' ? 'success' : 'warning'; ?>">
                                <?php echo ucfirst($studentData['academic_status']); ?></span>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-bolt me-2"></i>Quick Links
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="modules/student/enroll-course.php" class="btn btn-outline-primary">
                            <i class="fas fa-book-open me-2"></i>Enroll in Courses
                        </a>
                        <a href="modules/attendance/view.php" class="btn btn-outline-primary">
                            <i class="fas fa-clipboard-check me-2"></i>View Attendance
                        </a>
                        <a href="modules/examination/results.php" class="btn btn-outline-success">
                            <i class="fas fa-file-alt me-2"></i>View Results
                        </a>
                        <a href="modules/fee/myfees.php" class="btn btn-outline-info">
                            <i class="fas fa-money-bill-wave me-2"></i>View Fees
                        </a>
                        <a href="modules/student/profile.php" class="btn btn-outline-secondary">
                            <i class="fas fa-user-circle me-2"></i>My Profile
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <?php if (isFaculty()): ?>
    <!-- Faculty Dashboard -->
    <div class="row">
        <div class="col-md-4">
            <div class="card stat-card primary">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="stat-label">Assigned Courses</div>
                        <div class="stat-value"><?php echo $assignedCourses; ?></div>
                    </div>
                    <i class="fas fa-book stat-icon text-primary"></i>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card stat-card success">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="stat-label">Total Students</div>
                        <div class="stat-value"><?php echo $totalStudents; ?></div>
                    </div>
                    <i class="fas fa-users stat-icon text-success"></i>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card stat-card info">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="stat-label">Department</div>
                        <div class="stat-value" style="font-size: 1.2rem;"><?php echo htmlspecialchars($facultyData['department_name']); ?></div>
                    </div>
                    <i class="fas fa-building stat-icon text-info"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row mt-4">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-chalkboard-teacher me-2"></i>My Information
                </div>
                <div class="card-body">
                    <table class="table table-borderless">
                        <tr>
                            <td><strong>Faculty ID:</strong></td>
                            <td><?php echo htmlspecialchars($facultyData['faculty_code']); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Designation:</strong></td>
                            <td><?php echo ucwords(str_replace('_', ' ', $facultyData['designation'])); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Department:</strong></td>
                            <td><?php echo htmlspecialchars($facultyData['department_name']); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Joining Date:</strong></td>
                            <td><?php echo date('M d, Y', strtotime($facultyData['joining_date'])); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Specialization:</strong></td>
                            <td><?php echo htmlspecialchars($facultyData['specialization'] ?? 'N/A'); ?></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-bolt me-2"></i>Quick Actions
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="modules/attendance/mark.php" class="btn btn-outline-primary">
                            <i class="fas fa-clipboard-check me-2"></i>Mark Attendance
                        </a>
                        <a href="modules/examination/exams.php" class="btn btn-outline-success">
                            <i class="fas fa-file-alt me-2"></i>Manage Exams
                        </a>
                        <a href="modules/student/list.php" class="btn btn-outline-info">
                            <i class="fas fa-user-graduate me-2"></i>View Students
                        </a>
                        <a href="modules/faculty/profile.php" class="btn btn-outline-secondary">
                            <i class="fas fa-user-circle me-2"></i>My Profile
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
