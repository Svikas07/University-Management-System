<?php
/**
 * Course Enrollment Page
 * Student Module
 */

require_once __DIR__ . '/../../includes/auth.php';
requireStudent();

$conn = getDBConnection();
$userId = getCurrentUserId();
$error = '';
$success = '';

// Get student information
$studentSql = "SELECT s.*, pr.program_id, pr.program_name, pr.total_credits, s.current_semester
               FROM students s
               JOIN programs pr ON s.program_id = pr.program_id
               WHERE s.user_id = ?";
$studentStmt = $conn->prepare($studentSql);
$studentStmt->bind_param("i", $userId);
$studentStmt->execute();
$studentData = $studentStmt->get_result()->fetch_assoc();
$studentStmt->close();

if (!$studentData) {
    header("Location: profile.php");
    exit();
}

$studentId = $studentData['student_id'];
$programId = $studentData['program_id'];
$currentSemester = $studentData['current_semester'];

// Handle course enrollment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enroll_course'])) {
    $courseId = intval($_POST['course_id']);
    $academicYear = $_POST['academic_year'] ?? date('Y') . '-' . (date('Y') + 1);
    
    // Check if course exists and is available
    $courseSql = "SELECT c.* FROM courses c 
                  WHERE c.course_id = ? AND c.status = 'active'";
    $courseStmt = $conn->prepare($courseSql);
    $courseStmt->bind_param("i", $courseId);
    $courseStmt->execute();
    $course = $courseStmt->get_result()->fetch_assoc();
    $courseStmt->close();
    
    if (!$course) {
        $error = 'Course not found or is inactive.';
    } else {
        // Check if already enrolled
        $checkSql = "SELECT enrollment_id FROM course_enrollments 
                     WHERE student_id = ? AND course_id = ? AND academic_year = ? AND semester = ?";
        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->bind_param("iisi", $studentId, $courseId, $academicYear, $currentSemester);
        $checkStmt->execute();
        
        if ($checkStmt->get_result()->num_rows > 0) {
            $error = 'You are already enrolled in this course.';
        } else {
            // Check if course is full
            $enrolledSql = "SELECT COUNT(*) as enrolled_count FROM course_enrollments 
                           WHERE course_id = ? AND status = 'enrolled' AND semester = ?";
            $enrolledStmt = $conn->prepare($enrolledSql);
            $enrolledStmt->bind_param("ii", $courseId, $course['semester']);
            $enrolledStmt->execute();
            $enrolledData = $enrolledStmt->get_result()->fetch_assoc();
            $enrolledStmt->close();
            
            if ($enrolledData['enrolled_count'] >= $course['max_students']) {
                $error = 'This course is full. Maximum students: ' . $course['max_students'];
            } else {
                // Get a faculty member assigned to this course
                $facultySql = "SELECT faculty_id FROM faculty_course_assignments 
                              WHERE course_id = ? AND semester = ? AND status = 'active' 
                              LIMIT 1";
                $facultyStmt = $conn->prepare($facultySql);
                $facultyStmt->bind_param("ii", $courseId, $course['semester']);
                $facultyStmt->execute();
                $facultyData = $facultyStmt->get_result()->fetch_assoc();
                $facultyStmt->close();
                
                if (!$facultyData) {
                    $error = 'No faculty assigned to this course. Please try again later.';
                } else {
                    $facultyId = $facultyData['faculty_id'];
                    
                    // Enroll student
                    $enrollSql = "INSERT INTO course_enrollments 
                                 (student_id, course_id, faculty_id, academic_year, semester, enrollment_date, status) 
                                 VALUES (?, ?, ?, ?, ?, CURDATE(), 'enrolled')";
                    $enrollStmt = $conn->prepare($enrollSql);
                    $enrollStmt->bind_param("iiisi", $studentId, $courseId, $facultyId, $academicYear, $currentSemester);
                    
                    if ($enrollStmt->execute()) {
                        $success = 'Successfully enrolled in course: ' . $course['course_name'];
                        logActivity($userId, 'COURSE_ENROLLMENT', 'Enrolled in course: ' . $course['course_code']);
                    } else {
                        $error = 'Failed to enroll in course. Please try again.';
                    }
                    $enrollStmt->close();
                }
            }
        }
        $checkStmt->close();
    }
}

// Handle course drop
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['drop_course'])) {
    $enrollmentId = intval($_POST['enrollment_id']);
    
    // Check if enrollment exists and belongs to this student
    $checkSql = "SELECT * FROM course_enrollments WHERE enrollment_id = ? AND student_id = ?";
    $checkStmt = $conn->prepare($checkSql);
    $checkStmt->bind_param("ii", $enrollmentId, $studentId);
    $checkStmt->execute();
    $enrollment = $checkStmt->get_result()->fetch_assoc();
    $checkStmt->close();
    
    if (!$enrollment) {
        $error = 'Enrollment not found.';
    } else {
        $dropSql = "UPDATE course_enrollments SET status = 'dropped' WHERE enrollment_id = ?";
        $dropStmt = $conn->prepare($dropSql);
        $dropStmt->bind_param("i", $enrollmentId);
        
        if ($dropStmt->execute()) {
            $success = 'Successfully dropped the course.';
            logActivity($userId, 'COURSE_DROP', 'Dropped course enrollment ID: ' . $enrollmentId);
        } else {
            $error = 'Failed to drop course. Please try again.';
        }
        $dropStmt->close();
    }
}

// Get available courses for student's program and current semester
$availableCourseSql = "SELECT DISTINCT c.*, d.department_name,
                       (SELECT COUNT(*) FROM course_enrollments 
                        WHERE course_id = c.course_id AND status = 'enrolled') as current_enrollment
                       FROM courses c
                       JOIN departments d ON c.department_id = d.department_id
                       WHERE c.semester = ? AND c.status = 'active'
                       AND c.course_id NOT IN (
                           SELECT course_id FROM course_enrollments 
                           WHERE student_id = ? AND status = 'enrolled'
                       )
                       ORDER BY c.course_code";
$availableCourseStmt = $conn->prepare($availableCourseSql);
$availableCourseStmt->bind_param("ii", $currentSemester, $studentId);
$availableCourseStmt->execute();
$availableCourses = $availableCourseStmt->get_result();
$availableCourseStmt->close();

// Get enrolled courses
$enrolledSql = "SELECT ce.*, c.course_code, c.course_name, c.credits, c.max_students, c.semester,
                f.faculty_id, p.first_name as faculty_first, p.last_name as faculty_last
                FROM course_enrollments ce
                JOIN courses c ON ce.course_id = c.course_id
                JOIN faculty f ON ce.faculty_id = f.faculty_id
                JOIN users u ON f.user_id = u.user_id
                LEFT JOIN user_profiles p ON u.user_id = p.user_id
                WHERE ce.student_id = ? AND ce.status = 'enrolled'
                ORDER BY c.course_code";
$enrolledStmt = $conn->prepare($enrolledSql);
$enrolledStmt->bind_param("i", $studentId);
$enrolledStmt->execute();
$enrolledCourses = $enrolledStmt->get_result();
$enrolledStmt->close();

closeDBConnection($conn);

$pageTitle = 'Course Enrollment';
include __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-book me-2"></i>Course Enrollment</h2>
        <div>
            <span class="badge bg-primary">Semester <?php echo $currentSemester; ?></span>
        </div>
    </div>
    
    <?php if ($error): ?>
        <?php echo showError($error); ?>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <?php echo showSuccess($success); ?>
    <?php endif; ?>
    
    <div class="row">
        <!-- Enrolled Courses -->
        <div class="col-lg-6 mb-4">
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-graduation-cap me-2"></i>Enrolled Courses
                </div>
                <div class="card-body">
                    <?php if ($enrolledCourses->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-sm custom-table">
                            <thead>
                                <tr>
                                    <th>Code</th>
                                    <th>Course Name</th>
                                    <th>Credits</th>
                                    <th>Instructor</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($enrolled = $enrolledCourses->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($enrolled['course_code']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($enrolled['course_name']); ?></td>
                                    <td><?php echo $enrolled['credits']; ?></td>
                                    <td><?php echo htmlspecialchars($enrolled['faculty_first'] . ' ' . $enrolled['faculty_last']); ?></td>
                                    <td>
                                        <form method="POST" action="" style="display: inline;">
                                            <input type="hidden" name="enrollment_id" value="<?php echo $enrolled['enrollment_id']; ?>">
                                            <button type="submit" name="drop_course" class="btn btn-sm btn-danger" 
                                                    onclick="return confirm('Are you sure you want to drop this course?')">
                                                <i class="fas fa-trash me-1"></i>Drop
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <p class="text-muted mb-0">No courses enrolled yet.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Available Courses -->
        <div class="col-lg-6 mb-4">
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-list me-2"></i>Available Courses (Semester <?php echo $currentSemester; ?>)
                </div>
                <div class="card-body">
                    <?php if ($availableCourses->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-sm custom-table">
                            <thead>
                                <tr>
                                    <th>Code</th>
                                    <th>Course Name</th>
                                    <th>Credits</th>
                                    <th>Capacity</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($available = $availableCourses->fetch_assoc()): 
                                    $isFull = $available['current_enrollment'] >= $available['max_students'];
                                ?>
                                <tr <?php echo $isFull ? 'class="table-danger opacity-50"' : ''; ?>>
                                    <td><strong><?php echo htmlspecialchars($available['course_code']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($available['course_name']); ?></td>
                                    <td><?php echo $available['credits']; ?></td>
                                    <td>
                                        <small class="<?php echo $isFull ? 'text-danger fw-bold' : ''; ?>">
                                            <?php echo $available['current_enrollment']; ?>/<?php echo $available['max_students']; ?>
                                        </small>
                                    </td>
                                    <td>
                                        <form method="POST" action="" style="display: inline;">
                                            <input type="hidden" name="course_id" value="<?php echo $available['course_id']; ?>">
                                            <input type="hidden" name="academic_year" value="<?php echo date('Y') . '-' . (date('Y') + 1); ?>">
                                            <button type="submit" name="enroll_course" class="btn btn-sm btn-success" 
                                                    <?php echo $isFull ? 'disabled' : ''; ?>>
                                                <i class="fas fa-plus me-1"></i>Enroll
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <p class="text-muted mb-0">No courses available for your semester.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Course Details -->
    <div class="card">
        <div class="card-header">
            <i class="fas fa-info-circle me-2"></i>Enrollment Information
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <p><strong>Current Semester:</strong> <?php echo $currentSemester; ?></p>
                    <p><strong>Program:</strong> <?php echo htmlspecialchars($studentData['program_name'] ?? 'N/A'); ?></p>
                </div>
                <div class="col-md-6">
                    <p><strong>Total Credits Required:</strong> <?php echo $studentData['total_credits']; ?></p>
                    <p><strong>Enrolled Credits:</strong> 
                        <?php 
                        $enrolledCourses->data_seek(0);
                        $totalEnrolledCredits = 0;
                        while ($course = $enrolledCourses->fetch_assoc()) {
                            $totalEnrolledCredits += $course['credits'];
                        }
                        echo $totalEnrolledCredits;
                        ?>
                    </p>
                </div>
            </div>
            <div class="alert alert-info mt-3 mb-0">
                <i class="fas fa-lightbulb me-2"></i>
                <strong>Note:</strong> You can enroll in courses for your current semester. Once a course is full, you won't be able to enroll. 
                You can drop courses using the "Drop" button if you change your mind.
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
