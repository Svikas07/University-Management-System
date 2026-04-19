<?php
/**
 * Mark Attendance Page
 * Attendance Management Module
 */

require_once __DIR__ . '/../../includes/auth.php';
requireFaculty();

$conn = getDBConnection();
$error = '';
$success = '';

$userId = getCurrentUserId();

// Get faculty ID
$facultySql = "SELECT faculty_id FROM faculty WHERE user_id = ?";
$facultyStmt = $conn->prepare($facultySql);
$facultyStmt->bind_param("i", $userId);
$facultyStmt->execute();
$facultyId = $facultyStmt->get_result()->fetch_assoc()['faculty_id'];
$facultyStmt->close();

// Get assigned courses
$coursesSql = "SELECT fca.*, c.course_code, c.course_name 
               FROM faculty_course_assignments fca
               JOIN courses c ON fca.course_id = c.course_id
               WHERE fca.faculty_id = ? AND fca.status = 'active'
               ORDER BY c.course_name";
$coursesStmt = $conn->prepare($coursesSql);
$coursesStmt->bind_param("i", $facultyId);
$coursesStmt->execute();
$courses = $coursesStmt->get_result();
$coursesStmt->close();

// Handle attendance submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_attendance'])) {
    $courseId = intval($_POST['course_id']);
    $attendanceDate = $_POST['attendance_date'];
    $attendanceData = $_POST['attendance'] ?? [];
    
    if (empty($attendanceData)) {
        $error = 'Please mark attendance for at least one student.';
    } else {
        $conn->begin_transaction();
        
        try {
            foreach ($attendanceData as $enrollmentId => $status) {
                // Check if attendance already exists for this date
                $checkSql = "SELECT attendance_id FROM attendance_records 
                            WHERE enrollment_id = ? AND attendance_date = ?";
                $checkStmt = $conn->prepare($checkSql);
                $checkStmt->bind_param("is", $enrollmentId, $attendanceDate);
                $checkStmt->execute();
                
                if ($checkStmt->get_result()->num_rows > 0) {
                    // Update existing
                    $updateSql = "UPDATE attendance_records SET status = ?, marked_by = ? 
                                  WHERE enrollment_id = ? AND attendance_date = ?";
                    $updateStmt = $conn->prepare($updateSql);
                    $updateStmt->bind_param("siis", $status, $userId, $enrollmentId, $attendanceDate);
                    $updateStmt->execute();
                    $updateStmt->close();
                } else {
                    // Insert new
                    $insertSql = "INSERT INTO attendance_records (enrollment_id, attendance_date, status, marked_by) 
                                  VALUES (?, ?, ?, ?)";
                    $insertStmt = $conn->prepare($insertSql);
                    $insertStmt->bind_param("issi", $enrollmentId, $attendanceDate, $status, $userId);
                    $insertStmt->execute();
                    $insertStmt->close();
                }
                $checkStmt->close();
            }
            
            $conn->commit();
            $success = 'Attendance marked successfully!';
            logActivity($userId, 'ATTENDANCE_MARK', 'Marked attendance for course ID: ' . $courseId);
        } catch (Exception $e) {
            $conn->rollback();
            $error = 'Failed to mark attendance: ' . $e->getMessage();
        }
    }
}

// Get students for selected course
$students = null;
$selectedCourse = null;
if (isset($_GET['course_id']) && isset($_GET['date'])) {
    $courseId = intval($_GET['course_id']);
    $attendanceDate = $_GET['date'];
    
    // Get course info
    $courseSql = "SELECT c.* FROM courses c 
                  JOIN faculty_course_assignments fca ON c.course_id = fca.course_id
                  WHERE c.course_id = ? AND fca.faculty_id = ?";
    $courseStmt = $conn->prepare($courseSql);
    $courseStmt->bind_param("ii", $courseId, $facultyId);
    $courseStmt->execute();
    $selectedCourse = $courseStmt->get_result()->fetch_assoc();
    $courseStmt->close();
    
    if ($selectedCourse) {
        // Get enrolled students with their attendance status
        $studentsSql = "SELECT s.student_id, s.student_code, p.first_name, p.last_name, 
                        ce.enrollment_id, ar.status as attendance_status
                        FROM course_enrollments ce
                        JOIN students s ON ce.student_id = s.student_id
                        JOIN users u ON s.user_id = u.user_id
                        LEFT JOIN user_profiles p ON u.user_id = p.user_id
                        LEFT JOIN attendance_records ar ON ce.enrollment_id = ar.enrollment_id AND ar.attendance_date = ?
                        WHERE ce.course_id = ? AND ce.status = 'enrolled'
                        ORDER BY p.last_name, p.first_name";
        $studentsStmt = $conn->prepare($studentsSql);
        $studentsStmt->bind_param("si", $attendanceDate, $courseId);
        $studentsStmt->execute();
        $students = $studentsStmt->get_result();
        $studentsStmt->close();
    }
}

closeDBConnection($conn);

$pageTitle = 'Mark Attendance';
include __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-clipboard-check me-2"></i>Mark Attendance</h2>
    </div>
    
    <?php if ($error): ?>
        <?php echo showError($error); ?>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <?php echo showSuccess($success); ?>
    <?php endif; ?>
    
    <!-- Course Selection -->
    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-filter me-2"></i>Select Course and Date
        </div>
        <div class="card-body">
            <form method="GET" action="" class="row g-3">
                <div class="col-md-5">
                    <label class="form-label">Course</label>
                    <select class="form-select" name="course_id" required>
                        <option value="">Select Course</option>
                        <?php 
                        $courses->data_seek(0);
                        while ($course = $courses->fetch_assoc()): 
                        ?>
                        <option value="<?php echo $course['course_id']; ?>" 
                            <?php echo (isset($_GET['course_id']) && $_GET['course_id'] == $course['course_id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($course['course_code'] . ' - ' . $course['course_name']); ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-5">
                    <label class="form-label">Date</label>
                    <input type="date" class="form-control" name="date" 
                           value="<?php echo $_GET['date'] ?? date('Y-m-d'); ?>" required>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-search me-2"></i>Load Students
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Attendance Form -->
    <?php if ($students && $students->num_rows > 0): ?>
    <div class="card">
        <div class="card-header">
            <div class="row align-items-center">
                <div class="col">
                    <i class="fas fa-users me-2"></i>Student List - 
                    <?php echo htmlspecialchars($selectedCourse['course_name']); ?> | 
                    Date: <?php echo date('M d, Y', strtotime($_GET['date'])); ?>
                </div>
                <div class="col-auto">
                    <span class="badge bg-info"><?php echo $students->num_rows; ?> Students</span>
                </div>
            </div>
        </div>
        <div class="card-body">
            <form method="POST" action="">
                <input type="hidden" name="course_id" value="<?php echo $_GET['course_id']; ?>">
                <input type="hidden" name="attendance_date" value="<?php echo $_GET['date']; ?>">
                
                <div class="table-responsive">
                    <table class="table custom-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Student ID</th>
                                <th>Student Name</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $counter = 1;
                            while ($student = $students->fetch_assoc()): 
                            ?>
                            <tr>
                                <td><?php echo $counter++; ?></td>
                                <td><?php echo htmlspecialchars($student['student_code']); ?></td>
                                <td><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <input type="radio" class="btn-check" 
                                               name="attendance[<?php echo $student['enrollment_id']; ?>]" 
                                               id="present<?php echo $student['enrollment_id']; ?>" 
                                               value="present" autocomplete="off"
                                               <?php echo ($student['attendance_status'] === 'present' || !$student['attendance_status']) ? 'checked' : ''; ?>>
                                        <label class="btn btn-outline-success" for="present<?php echo $student['enrollment_id']; ?>">
                                            <i class="fas fa-check me-1"></i>Present
                                        </label>
                                        
                                        <input type="radio" class="btn-check" 
                                               name="attendance[<?php echo $student['enrollment_id']; ?>]" 
                                               id="absent<?php echo $student['enrollment_id']; ?>" 
                                               value="absent" autocomplete="off"
                                               <?php echo $student['attendance_status'] === 'absent' ? 'checked' : ''; ?>>
                                        <label class="btn btn-outline-danger" for="absent<?php echo $student['enrollment_id']; ?>">
                                            <i class="fas fa-times me-1"></i>Absent
                                        </label>
                                        
                                        <input type="radio" class="btn-check" 
                                               name="attendance[<?php echo $student['enrollment_id']; ?>]" 
                                               id="late<?php echo $student['enrollment_id']; ?>" 
                                               value="late" autocomplete="off"
                                               <?php echo $student['attendance_status'] === 'late' ? 'checked' : ''; ?>>
                                        <label class="btn btn-outline-warning" for="late<?php echo $student['enrollment_id']; ?>">
                                            <i class="fas fa-clock me-1"></i>Late
                                        </label>
                                        
                                        <input type="radio" class="btn-check" 
                                               name="attendance[<?php echo $student['enrollment_id']; ?>]" 
                                               id="excused<?php echo $student['enrollment_id']; ?>" 
                                               value="excused" autocomplete="off"
                                               <?php echo $student['attendance_status'] === 'excused' ? 'checked' : ''; ?>>
                                        <label class="btn btn-outline-info" for="excused<?php echo $student['enrollment_id']; ?>">
                                            <i class="fas fa-file-medical me-1"></i>Excused
                                        </label>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
                    <button type="submit" name="mark_attendance" class="btn btn-primary btn-lg">
                        <i class="fas fa-save me-2"></i>Save Attendance
                    </button>
                </div>
            </form>
        </div>
    </div>
    <?php elseif (isset($_GET['course_id'])): ?>
    <div class="alert alert-info">
        <i class="fas fa-info-circle me-2"></i>No students enrolled in this course.
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
