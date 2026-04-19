<?php
/**
 * Marks Entry Page
 * Examination & Grading Module
 */

require_once __DIR__ . '/../../includes/auth.php';
requireFaculty();

$conn = getDBConnection();
$error = '';
$success = '';

$examId = intval($_GET['exam_id'] ?? 0);
if ($examId === 0) {
    header("Location: exams.php");
    exit();
}

$userId = getCurrentUserId();

// Get exam details
$examSql = "SELECT e.*, c.course_code, c.course_name, et.type_name, et.weightage
            FROM exams e
            JOIN courses c ON e.course_id = c.course_id
            JOIN exam_types et ON e.exam_type_id = et.exam_type_id
            WHERE e.exam_id = ?";
$examStmt = $conn->prepare($examSql);
$examStmt->bind_param("i", $examId);
$examStmt->execute();
$exam = $examStmt->get_result()->fetch_assoc();
$examStmt->close();

if (!$exam) {
    header("Location: exams.php");
    exit();
}

// Handle marks submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_marks'])) {
    $marksData = $_POST['marks'] ?? [];
    
    $conn->begin_transaction();
    
    try {
        foreach ($marksData as $studentId => $markData) {
            $marksObtained = floatval($markData['marks']);
            $remarks = sanitize($conn, $markData['remarks'] ?? '');
            
            // Get grade based on marks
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
                $updateSql = "UPDATE marks SET marks_obtained = ?, grade = ?, grade_points = ?, remarks = ? 
                              WHERE student_id = ? AND exam_id = ?";
                $updateStmt = $conn->prepare($updateSql);
                $updateStmt->bind_param("dsssii", $marksObtained, $grade, $gradePoints, $remarks, $studentId, $examId);
                $updateStmt->execute();
                $updateStmt->close();
            } else {
                $insertSql = "INSERT INTO marks (student_id, exam_id, marks_obtained, grade, grade_points, remarks) 
                              VALUES (?, ?, ?, ?, ?, ?)";
                $insertStmt = $conn->prepare($insertSql);
                $insertStmt->bind_param("iidsss", $studentId, $examId, $marksObtained, $grade, $gradePoints, $remarks);
                $insertStmt->execute();
                $insertStmt->close();
            }
            $checkStmt->close();
        }
        
        $conn->commit();
        $success = 'Marks saved successfully!';
        logActivity($userId, 'MARKS_SAVE', 'Saved marks for exam: ' . $exam['exam_name']);
    } catch (Exception $e) {
        $conn->rollback();
        $error = 'Failed to save marks: ' . $e->getMessage();
    }
}

// Handle result publication
if (isset($_GET['publish']) && isAdmin()) {
    $publishSql = "UPDATE marks SET is_published = TRUE, published_at = NOW(), published_by = ? WHERE exam_id = ?";
    $publishStmt = $conn->prepare($publishSql);
    $publishStmt->bind_param("ii", $userId, $examId);
    
    if ($publishStmt->execute()) {
        $success = 'Results published successfully!';
        logActivity($userId, 'RESULTS_PUBLISH', 'Published results for exam: ' . $exam['exam_name']);
    }
    $publishStmt->close();
}

// Get enrolled students with marks
$studentsSql = "SELECT s.student_id, s.student_code, p.first_name, p.last_name, 
                m.marks_obtained, m.grade, m.grade_points, m.remarks, m.is_published
                FROM course_enrollments ce
                JOIN students s ON ce.student_id = s.student_id
                JOIN users u ON s.user_id = u.user_id
                LEFT JOIN user_profiles p ON u.user_id = p.user_id
                LEFT JOIN marks m ON s.student_id = m.student_id AND m.exam_id = ?
                WHERE ce.course_id = ? AND ce.status = 'enrolled'
                ORDER BY p.last_name, p.first_name";
$studentsStmt = $conn->prepare($studentsSql);
$studentsStmt->bind_param("ii", $examId, $exam['course_id']);
$studentsStmt->execute();
$students = $studentsStmt->get_result();
$studentsStmt->close();

closeDBConnection($conn);

$pageTitle = 'Enter Marks';
include __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-edit me-2"></i>Enter Marks</h2>
        <a href="exams.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back to Exams
        </a>
    </div>
    
    <!-- Exam Info -->
    <div class="alert alert-info">
        <div class="row">
            <div class="col-md-3"><strong>Exam:</strong> <?php echo htmlspecialchars($exam['exam_name']); ?></div>
            <div class="col-md-3"><strong>Course:</strong> <?php echo htmlspecialchars($exam['course_code'] . ' - ' . $exam['course_name']); ?></div>
            <div class="col-md-3"><strong>Type:</strong> <?php echo htmlspecialchars($exam['type_name']); ?></div>
            <div class="col-md-3"><strong>Max Marks:</strong> <?php echo $exam['max_marks']; ?></div>
        </div>
    </div>
    
    <?php if ($error): ?>
        <?php echo showError($error); ?>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <?php echo showSuccess($success); ?>
    <?php endif; ?>
    
    <!-- Marks Entry Form -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="fas fa-users me-2"></i>Student Marks</span>
            <?php if (isAdmin()): ?>
            <a href="?exam_id=<?php echo $examId; ?>&publish=1" class="btn btn-success btn-sm" 
               onclick="return confirm('Are you sure you want to publish these results?');">
                <i class="fas fa-publish me-2"></i>Publish Results
            </a>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <?php if ($students->num_rows > 0): ?>
            <form method="POST" action="">
                <div class="table-responsive">
                    <table class="table custom-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Student ID</th>
                                <th>Student Name</th>
                                <th>Marks (Max: <?php echo $exam['max_marks']; ?>)</th>
                                <th>Grade</th>
                                <th>Remarks</th>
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
                                    <input type="number" class="form-control form-control-sm" 
                                           name="marks[<?php echo $student['student_id']; ?>][marks]" 
                                           value="<?php echo $student['marks_obtained'] ?? ''; ?>" 
                                           min="0" max="<?php echo $exam['max_marks']; ?>" step="0.01"
                                           style="width: 100px;"
                                           <?php echo ($student['is_published']) ? 'readonly' : ''; ?>>
                                </td>
                                <td>
                                    <?php if ($student['grade']): ?>
                                    <span class="badge bg-<?php echo $student['grade'] === 'F' ? 'danger' : 'success'; ?>">
                                        <?php echo $student['grade']; ?> (<?php echo $student['grade_points']; ?>)
                                    </span>
                                    <?php else: ?>
                                    <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <input type="text" class="form-control form-control-sm" 
                                           name="marks[<?php echo $student['student_id']; ?>][remarks]" 
                                           value="<?php echo htmlspecialchars($student['remarks'] ?? ''); ?>"
                                           placeholder="Optional remarks"
                                           <?php echo ($student['is_published']) ? 'readonly' : ''; ?>>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
                    <button type="submit" name="save_marks" class="btn btn-primary btn-lg">
                        <i class="fas fa-save me-2"></i>Save Marks
                    </button>
                </div>
            </form>
            <?php else: ?>
            <p class="text-muted mb-0">No students enrolled in this course.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
