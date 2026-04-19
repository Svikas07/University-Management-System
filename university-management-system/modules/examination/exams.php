<?php
/**
 * Examination Management Page
 * Examination & Grading Module
 */

require_once __DIR__ . '/../../includes/auth.php';
requireFaculty();

$conn = getDBConnection();
$error = '';
$success = '';

$userId = getCurrentUserId();

// Get faculty ID if faculty
$facultyId = null;
if (isFaculty()) {
    $facultySql = "SELECT faculty_id FROM faculty WHERE user_id = ?";
    $facultyStmt = $conn->prepare($facultySql);
    $facultyStmt->bind_param("i", $userId);
    $facultyStmt->execute();
    $facultyId = $facultyStmt->get_result()->fetch_assoc()['faculty_id'];
    $facultyStmt->close();
}

// Handle exam creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_exam']) && isAdmin()) {
    $examName = sanitize($conn, $_POST['exam_name']);
    $courseId = intval($_POST['course_id']);
    $examTypeId = intval($_POST['exam_type_id']);
    $academicYear = sanitize($conn, $_POST['academic_year']);
    $semester = intval($_POST['semester']);
    $examDate = $_POST['exam_date'];
    $examTimeStart = $_POST['exam_time_start'];
    $examTimeEnd = $_POST['exam_time_end'];
    $venue = sanitize($conn, $_POST['venue']);
    $maxMarks = floatval($_POST['max_marks']);
    $passingMarks = floatval($_POST['passing_marks']);
    
    $insertSql = "INSERT INTO exams (exam_name, course_id, exam_type_id, academic_year, semester, 
                  exam_date, exam_time_start, exam_time_end, venue, max_marks, passing_marks, created_by) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $insertStmt = $conn->prepare($insertSql);
    $insertStmt->bind_param("siisssssssdi", $examName, $courseId, $examTypeId, $academicYear, $semester,
        $examDate, $examTimeStart, $examTimeEnd, $venue, $maxMarks, $passingMarks, $userId);
    
    if ($insertStmt->execute()) {
        $success = 'Exam scheduled successfully!';
        logActivity($userId, 'EXAM_CREATE', 'Created exam: ' . $examName);
    } else {
        $error = 'Failed to schedule exam.';
    }
    $insertStmt->close();
}

// Handle marks entry
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enter_marks'])) {
    $examId = intval($_POST['exam_id']);
    $marksData = $_POST['marks'] ?? [];
    
    $conn->begin_transaction();
    
    try {
        foreach ($marksData as $studentId => $marks) {
            if ($marks !== '') {
                $marksObtained = floatval($marks);
                
                // Get grading scale
                $gradeSql = "SELECT grade, grade_points FROM grading_scale 
                            WHERE ? BETWEEN min_marks AND max_marks LIMIT 1";
                $gradeStmt = $conn->prepare($gradeSql);
                $gradeStmt->bind_param("d", $marksObtained);
                $gradeStmt->execute();
                $gradeResult = $gradeStmt->get_result()->fetch_assoc();
                $gradeStmt->close();
                
                $grade = $gradeResult['grade'] ?? 'F';
                $gradePoints = $gradeResult['grade_points'] ?? 0;
                
                // Check if marks already exist
                $checkSql = "SELECT mark_id FROM marks WHERE student_id = ? AND exam_id = ?";
                $checkStmt = $conn->prepare($checkSql);
                $checkStmt->bind_param("ii", $studentId, $examId);
                $checkStmt->execute();
                
                if ($checkStmt->get_result()->num_rows > 0) {
                    $updateSql = "UPDATE marks SET marks_obtained = ?, grade = ?, grade_points = ? 
                                  WHERE student_id = ? AND exam_id = ?";
                    $updateStmt = $conn->prepare($updateSql);
                    $updateStmt->bind_param("dsdii", $marksObtained, $grade, $gradePoints, $studentId, $examId);
                    $updateStmt->execute();
                    $updateStmt->close();
                } else {
                    $insertSql = "INSERT INTO marks (student_id, exam_id, marks_obtained, grade, grade_points) 
                                  VALUES (?, ?, ?, ?, ?)";
                    $insertStmt = $conn->prepare($insertSql);
                    $insertStmt->bind_param("iidss", $studentId, $examId, $marksObtained, $grade, $gradePoints);
                    $insertStmt->execute();
                    $insertStmt->close();
                }
                $checkStmt->close();
            }
        }
        
        $conn->commit();
        $success = 'Marks entered successfully!';
        logActivity($userId, 'MARKS_ENTER', 'Entered marks for exam ID: ' . $examId);
    } catch (Exception $e) {
        $conn->rollback();
        $error = 'Failed to enter marks: ' . $e->getMessage();
    }
}

// Get exams
if (isAdmin()) {
    $examsSql = "SELECT e.*, c.course_code, c.course_name, et.type_name, et.weightage
                 FROM exams e
                 JOIN courses c ON e.course_id = c.course_id
                 JOIN exam_types et ON e.exam_type_id = et.exam_type_id
                 ORDER BY e.exam_date DESC";
    $exams = $conn->query($examsSql);
} else {
    $examsSql = "SELECT e.*, c.course_code, c.course_name, et.type_name, et.weightage
                 FROM exams e
                 JOIN courses c ON e.course_id = c.course_id
                 JOIN exam_types et ON e.exam_type_id = et.exam_type_id
                 JOIN faculty_course_assignments fca ON c.course_id = fca.course_id
                 WHERE fca.faculty_id = ?
                 ORDER BY e.exam_date DESC";
    $examsStmt = $conn->prepare($examsSql);
    $examsStmt->bind_param("i", $facultyId);
    $examsStmt->execute();
    $exams = $examsStmt->get_result();
    $examsStmt->close();
}

// Get courses and exam types for admin
$courses = null;
$examTypes = null;
if (isAdmin()) {
    $coursesSql = "SELECT c.course_id, c.course_code, c.course_name FROM courses c WHERE c.status = 'active'";
    $courses = $conn->query($coursesSql);
    
    $examTypesSql = "SELECT * FROM exam_types";
    $examTypes = $conn->query($examTypesSql);
}

closeDBConnection($conn);

$pageTitle = 'Examination Management';
include __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-file-alt me-2"></i>Examination Management</h2>
        <?php if (isAdmin()): ?>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createExamModal">
            <i class="fas fa-plus me-2"></i>Schedule Exam
        </button>
        <?php endif; ?>
    </div>
    
    <?php if ($error): ?>
        <?php echo showError($error); ?>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <?php echo showSuccess($success); ?>
    <?php endif; ?>
    
    <!-- Exams Table -->
    <div class="card">
        <div class="card-header">
            <i class="fas fa-list me-2"></i>Scheduled Exams
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table custom-table">
                    <thead>
                        <tr>
                            <th>Exam Name</th>
                            <th>Course</th>
                            <th>Type</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Venue</th>
                            <th>Max Marks</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($exam = $exams->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($exam['exam_name']); ?></td>
                            <td><?php echo htmlspecialchars($exam['course_code']); ?></td>
                            <td><?php echo htmlspecialchars($exam['type_name']); ?> (<?php echo $exam['weightage']; ?>%)</td>
                            <td><?php echo date('M d, Y', strtotime($exam['exam_date'])); ?></td>
                            <td><?php echo $exam['exam_time_start'] . ' - ' . $exam['exam_time_end']; ?></td>
                            <td><?php echo htmlspecialchars($exam['venue']); ?></td>
                            <td><?php echo $exam['max_marks']; ?></td>
                            <td><span class="badge bg-<?php 
                                echo $exam['status'] === 'scheduled' ? 'info' : 
                                    ($exam['status'] === 'completed' ? 'success' : 'secondary'); 
                            ?>"><?php echo ucfirst($exam['status']); ?></span></td>
                            <td>
                                <a href="marks.php?exam_id=<?php echo $exam['exam_id']; ?>" class="btn btn-sm btn-success" title="Enter Marks">
                                    <i class="fas fa-edit"></i>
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
<!-- Create Exam Modal -->
<div class="modal fade" id="createExamModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Schedule New Exam</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Exam Name</label>
                        <input type="text" class="form-control" name="exam_name" placeholder="e.g., Mid Term Examination" required>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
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
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Exam Type</label>
                            <select class="form-select" name="exam_type_id" required>
                                <?php while ($type = $examTypes->fetch_assoc()): ?>
                                <option value="<?php echo $type['exam_type_id']; ?>">
                                    <?php echo htmlspecialchars($type['type_name'] . ' (' . $type['weightage'] . '%)'); ?>
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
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
                                <?php for ($i = 1; $i <= 8; $i++): ?>
                                <option value="<?php echo $i; ?>">Semester <?php echo $i; ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Exam Date</label>
                            <input type="date" class="form-control" name="exam_date" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Start Time</label>
                            <input type="time" class="form-control" name="exam_time_start" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">End Time</label>
                            <input type="time" class="form-control" name="exam_time_end" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Venue</label>
                        <input type="text" class="form-control" name="venue" placeholder="e.g., Examination Hall A">
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Maximum Marks</label>
                            <input type="number" class="form-control" name="max_marks" value="100" step="0.01" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Passing Marks</label>
                            <input type="number" class="form-control" name="passing_marks" value="40" step="0.01" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="create_exam" class="btn btn-primary">Schedule Exam</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
