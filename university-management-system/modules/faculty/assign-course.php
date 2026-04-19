<?php
/**
 * Assign Course to Faculty Page
 * Faculty Management Module
 */

require_once __DIR__ . '/../../includes/auth.php';
requireAdmin();

$conn = getDBConnection();
$error = '';
$success = '';

$facultyId = intval($_GET['id'] ?? 0);
if ($facultyId === 0) {
    header("Location: list.php");
    exit();
}

// Get faculty details
$facultySql = "SELECT f.*, p.first_name, p.last_name, d.department_name 
               FROM faculty f
               LEFT JOIN user_profiles p ON f.user_id = p.user_id
               JOIN departments d ON f.department_id = d.department_id
               WHERE f.faculty_id = ?";
$facultyStmt = $conn->prepare($facultySql);
$facultyStmt->bind_param("i", $facultyId);
$facultyStmt->execute();
$faculty = $facultyStmt->get_result()->fetch_assoc();
$facultyStmt->close();

if (!$faculty) {
    header("Location: list.php");
    exit();
}

// Handle course assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_course'])) {
    $courseId = intval($_POST['course_id']);
    $academicYear = sanitize($conn, $_POST['academic_year']);
    $semester = intval($_POST['semester']);
    $section = sanitize($conn, $_POST['section']);
    $scheduleDay = $_POST['schedule_day'];
    $scheduleTimeStart = $_POST['schedule_time_start'];
    $scheduleTimeEnd = $_POST['schedule_time_end'];
    $roomNumber = sanitize($conn, $_POST['room_number']);
    $maxStudents = intval($_POST['max_students']);
    
    // Check for schedule conflicts
    $conflictSql = "SELECT * FROM faculty_course_assignments 
                    WHERE faculty_id = ? AND schedule_day = ? 
                    AND ((schedule_time_start <= ? AND schedule_time_end > ?) 
                    OR (schedule_time_start < ? AND schedule_time_end >= ?))";
    $conflictStmt = $conn->prepare($conflictSql);
    $conflictStmt->bind_param("isssss", $facultyId, $scheduleDay, $scheduleTimeEnd, $scheduleTimeStart, $scheduleTimeEnd, $scheduleTimeStart);
    $conflictStmt->execute();
    
    if ($conflictStmt->get_result()->num_rows > 0) {
        $error = 'Schedule conflict detected. Please choose a different time slot.';
    } else {
        $assignSql = "INSERT INTO faculty_course_assignments 
                      (faculty_id, course_id, academic_year, semester, section, schedule_day, 
                       schedule_time_start, schedule_time_end, room_number, max_students) 
                      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $assignStmt = $conn->prepare($assignSql);
        $assignStmt->bind_param("iisisssssi", $facultyId, $courseId, $academicYear, $semester, 
            $section, $scheduleDay, $scheduleTimeStart, $scheduleTimeEnd, $roomNumber, $maxStudents);
        
        if ($assignStmt->execute()) {
            $success = 'Course assigned successfully!';
            logActivity(getCurrentUserId(), 'COURSE_ASSIGN', 'Assigned course to faculty: ' . $faculty['faculty_code']);
        } else {
            $error = 'Failed to assign course.';
        }
        $assignStmt->close();
    }
    $conflictStmt->close();
}

// Get available courses
$coursesSql = "SELECT c.* FROM courses c 
               WHERE c.department_id = ? AND c.status = 'active'
               AND c.course_id NOT IN (
                   SELECT course_id FROM faculty_course_assignments 
                   WHERE faculty_id = ? AND status = 'active'
               )
               ORDER BY c.course_name";
$coursesStmt = $conn->prepare($coursesSql);
$coursesStmt->bind_param("ii", $faculty['department_id'], $facultyId);
$coursesStmt->execute();
$courses = $coursesStmt->get_result();
$coursesStmt->close();

// Get current assignments
$assignmentsSql = "SELECT fca.*, c.course_code, c.course_name, c.credits 
                   FROM faculty_course_assignments fca
                   JOIN courses c ON fca.course_id = c.course_id
                   WHERE fca.faculty_id = ? AND fca.status = 'active'
                   ORDER BY fca.academic_year DESC, fca.semester DESC";
$assignmentsStmt = $conn->prepare($assignmentsSql);
$assignmentsStmt->bind_param("i", $facultyId);
$assignmentsStmt->execute();
$assignments = $assignmentsStmt->get_result();
$assignmentsStmt->close();

closeDBConnection($conn);

$pageTitle = 'Assign Course';
include __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-book me-2"></i>Assign Course</h2>
        <a href="list.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back to List
        </a>
    </div>
    
    <div class="alert alert-info">
        <strong>Faculty:</strong> <?php echo htmlspecialchars($faculty['first_name'] . ' ' . $faculty['last_name']); ?> | 
        <strong>Department:</strong> <?php echo htmlspecialchars($faculty['department_name']); ?>
    </div>
    
    <?php if ($error): ?>
        <?php echo showError($error); ?>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <?php echo showSuccess($success); ?>
    <?php endif; ?>
    
    <div class="row">
        <div class="col-md-5">
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-plus-circle me-2"></i>Assign New Course
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label class="form-label">Course</label>
                            <select class="form-select" name="course_id" required>
                                <option value="">Select Course</option>
                                <?php while ($course = $courses->fetch_assoc()): ?>
                                <option value="<?php echo $course['course_id']; ?>">
                                    <?php echo htmlspecialchars($course['course_code'] . ' - ' . $course['course_name']); ?>
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Academic Year</label>
                                <input type="text" class="form-control" name="academic_year" 
                                       value="<?php echo date('Y') . '-' . (date('Y') + 1); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Semester</label>
                                <select class="form-select" name="semester" required>
                                    <option value="1">1</option>
                                    <option value="2">2</option>
                                    <option value="3">3</option>
                                    <option value="4">4</option>
                                    <option value="5">5</option>
                                    <option value="6">6</option>
                                    <option value="7">7</option>
                                    <option value="8">8</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Section</label>
                                <input type="text" class="form-control" name="section" value="A" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Max Students</label>
                                <input type="number" class="form-control" name="max_students" value="60" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Schedule Day</label>
                            <select class="form-select" name="schedule_day" required>
                                <option value="monday">Monday</option>
                                <option value="tuesday">Tuesday</option>
                                <option value="wednesday">Wednesday</option>
                                <option value="thursday">Thursday</option>
                                <option value="friday">Friday</option>
                                <option value="saturday">Saturday</option>
                            </select>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Start Time</label>
                                <input type="time" class="form-control" name="schedule_time_start" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">End Time</label>
                                <input type="time" class="form-control" name="schedule_time_end" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Room Number</label>
                            <input type="text" class="form-control" name="room_number" placeholder="e.g., Room 101">
                        </div>
                        
                        <button type="submit" name="assign_course" class="btn btn-primary w-100">
                            <i class="fas fa-plus me-2"></i>Assign Course
                        </button>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-md-7">
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-list me-2"></i>Current Assignments
                </div>
                <div class="card-body">
                    <?php if ($assignments->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Course</th>
                                    <th>Year/Sem</th>
                                    <th>Schedule</th>
                                    <th>Room</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($assignment = $assignments->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($assignment['course_code'] . ' - ' . $assignment['course_name']); ?></td>
                                    <td><?php echo $assignment['academic_year']; ?> / Sem <?php echo $assignment['semester']; ?></td>
                                    <td><?php echo ucfirst($assignment['schedule_day']) . ' ' . $assignment['schedule_time_start'] . '-' . $assignment['schedule_time_end']; ?></td>
                                    <td><?php echo htmlspecialchars($assignment['room_number'] ?? 'N/A'); ?></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <p class="text-muted mb-0">No courses assigned.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
