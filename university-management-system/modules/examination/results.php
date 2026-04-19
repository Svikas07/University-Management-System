<?php
/**
 * Student Results Page
 * Examination & Grading Module
 */

require_once __DIR__ . '/../../includes/auth.php';
requireStudent();

$conn = getDBConnection();
$userId = getCurrentUserId();

// Get student ID
$studentSql = "SELECT student_id FROM students WHERE user_id = ?";
$studentStmt = $conn->prepare($studentSql);
$studentStmt->bind_param("i", $userId);
$studentStmt->execute();
$studentId = $studentStmt->get_result()->fetch_assoc()['student_id'];
$studentStmt->close();

// Get published results
$resultsSql = "SELECT m.*, e.exam_name, e.exam_date, e.max_marks, e.passing_marks,
               c.course_code, c.course_name, c.credits, et.type_name, et.weightage
               FROM marks m
               JOIN exams e ON m.exam_id = e.exam_id
               JOIN courses c ON e.course_id = c.course_id
               JOIN exam_types et ON e.exam_type_id = et.exam_type_id
               WHERE m.student_id = ? AND m.is_published = TRUE
               ORDER BY e.exam_date DESC";
$resultsStmt = $conn->prepare($resultsSql);
$resultsStmt->bind_param("i", $studentId);
$resultsStmt->execute();
$results = $resultsStmt->get_result();
$resultsStmt->close();

// Get all exam results (including unpublished)
$allResultsSql = "SELECT m.*, e.exam_name, e.exam_date, e.max_marks, e.passing_marks,
                  c.course_code, c.course_name, c.credits, et.type_name, et.weightage,
                  m.is_published
                  FROM marks m
                  JOIN exams e ON m.exam_id = e.exam_id
                  JOIN courses c ON e.course_id = c.course_id
                  JOIN exam_types et ON e.exam_type_id = et.exam_type_id
                  WHERE m.student_id = ?
                  ORDER BY e.exam_date DESC";
$allResultsStmt = $conn->prepare($allResultsSql);
$allResultsStmt->bind_param("i", $studentId);
$allResultsStmt->execute();
$allResults = $allResultsStmt->get_result();
$allResultsStmt->close();

// Get CGPA history
$cgpaSql = "SELECT * FROM cgpa_history WHERE student_id = ? ORDER BY academic_year DESC, semester DESC";
$cgpaStmt = $conn->prepare($cgpaSql);
$cgpaStmt->bind_param("i", $studentId);
$cgpaStmt->execute();
$cgpaHistory = $cgpaStmt->get_result();
$cgpaStmt->close();

// Get semester results (SGPA)
$sgpaSql = "SELECT sr.*, pr.program_name 
            FROM semester_results sr
            JOIN students s ON sr.student_id = s.student_id
            JOIN programs pr ON s.program_id = pr.program_id
            WHERE sr.student_id = ?
            ORDER BY sr.academic_year DESC, sr.semester DESC";
$sgpaStmt = $conn->prepare($sgpaSql);
$sgpaStmt->bind_param("i", $studentId);
$sgpaStmt->execute();
$sgpaResults = $sgpaStmt->get_result();
$sgpaStmt->close();

closeDBConnection($conn);

$pageTitle = 'My Results';
include __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-file-alt me-2"></i>My Results</h2>
    </div>
    
    <!-- CGPA Summary -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card stat-card info">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="stat-label">Current CGPA</div>
                        <div class="stat-value">
                            <?php 
                            $cgpaHistory->data_seek(0);
                            $latestCgpa = $cgpaHistory->fetch_assoc();
                            echo $latestCgpa ? $latestCgpa['cgpa'] : 'N/A'; 
                            ?>
                        </div>
                    </div>
                    <i class="fas fa-graduation-cap stat-icon text-info"></i>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card stat-card success">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="stat-label">Credits Earned</div>
                        <div class="stat-value">
                            <?php 
                            echo $latestCgpa ? $latestCgpa['total_credits_earned'] : '0'; 
                            ?>
                        </div>
                    </div>
                    <i class="fas fa-certificate stat-icon text-success"></i>
                </div>
            </div>
        </div>
    </div>
    
    <!-- SGPA History -->
    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-chart-line me-2"></i>Semester Performance (SGPA)
        </div>
        <div class="card-body">
            <?php if ($sgpaResults->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table custom-table">
                    <thead>
                        <tr>
                            <th>Academic Year</th>
                            <th>Semester</th>
                            <th>Total Credits</th>
                            <th>Earned Credits</th>
                            <th>SGPA</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($sgpa = $sgpaResults->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($sgpa['academic_year']); ?></td>
                            <td><?php echo $sgpa['semester']; ?></td>
                            <td><?php echo $sgpa['total_credits']; ?></td>
                            <td><?php echo $sgpa['earned_credits']; ?></td>
                            <td><span class="badge bg-<?php echo $sgpa['sgpa'] >= 3.5 ? 'success' : ($sgpa['sgpa'] >= 2.5 ? 'info' : 'warning'); ?>">
                                <?php echo number_format($sgpa['sgpa'], 2); ?></span>
                            </td>
                            <td><span class="badge bg-<?php echo $sgpa['status'] === 'pass' ? 'success' : 'danger'; ?>">
                                <?php echo ucfirst($sgpa['status']); ?></span>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <p class="text-muted mb-0">No semester results available yet.</p>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Exam Results Statistics -->
    <div class="row mb-4">
        <?php
        $allResults->data_seek(0);
        $totalExams = 0;
        $totalMarks = 0;
        $marksObtained = 0;
        $passedExams = 0;
        $failedExams = 0;
        
        while ($row = $allResults->fetch_assoc()) {
            $totalExams++;
            $totalMarks += $row['max_marks'];
            $marksObtained += $row['marks_obtained'];
            if ($row['marks_obtained'] >= $row['passing_marks']) {
                $passedExams++;
            } else {
                $failedExams++;
            }
        }
        
        $overallPercentage = $totalMarks > 0 ? ($marksObtained / $totalMarks) * 100 : 0;
        ?>
        <div class="col-md-3">
            <div class="card stat-card primary">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="stat-label">Total Exams</div>
                        <div class="stat-value"><?php echo $totalExams; ?></div>
                    </div>
                    <i class="fas fa-file-alt stat-icon text-primary"></i>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card success">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="stat-label">Passed</div>
                        <div class="stat-value"><?php echo $passedExams; ?></div>
                    </div>
                    <i class="fas fa-check-circle stat-icon text-success"></i>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card danger">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="stat-label">Failed</div>
                        <div class="stat-value"><?php echo $failedExams; ?></div>
                    </div>
                    <i class="fas fa-times-circle stat-icon text-danger"></i>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stat-card info">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="stat-label">Overall %</div>
                        <div class="stat-value"><?php echo number_format($overallPercentage, 1); ?>%</div>
                    </div>
                    <i class="fas fa-chart-pie stat-icon text-info"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- All Exam Results -->
    <div class="card">
        <div class="card-header">
            <i class="fas fa-book me-2"></i>All Exam Results (<?php echo $totalExams; ?> exams)
        </div>
        <div class="card-body">
            <?php if ($allResults->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table custom-table">
                    <thead>
                        <tr>
                            <th>Course</th>
                            <th>Exam Name</th>
                            <th>Type</th>
                            <th>Date</th>
                            <th>Marks</th>
                            <th>Percentage</th>
                            <th>Grade</th>
                            <th>Status</th>
                            <th>Published</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $allResults->data_seek(0);
                        while ($result = $allResults->fetch_assoc()): 
                            $percentage = ($result['marks_obtained'] / $result['max_marks']) * 100;
                            $passed = $result['marks_obtained'] >= $result['passing_marks'];
                            
                            // Calculate correct grade based on percentage
                            if ($percentage >= 80) {
                                $displayGrade = 'A';
                            } elseif ($percentage >= 60) {
                                $displayGrade = 'B';
                            } elseif ($percentage >= 40) {
                                $displayGrade = 'C';
                            } else {
                                $displayGrade = $passed ? 'D' : 'F';
                            }
                        ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($result['course_code']); ?></strong><br><small class="text-muted"><?php echo htmlspecialchars($result['course_name']); ?></small></td>
                            <td><?php echo htmlspecialchars($result['exam_name']); ?></td>
                            <td><?php echo htmlspecialchars($result['type_name']); ?></td>
                            <td><?php echo date('M d, Y', strtotime($result['exam_date'])); ?></td>
                            <td>
                                <strong><?php echo $result['marks_obtained']; ?>/<?php echo $result['max_marks']; ?></strong>
                            </td>
                            <td>
                                <div class="progress" style="height: 20px;">
                                    <div class="progress-bar bg-<?php echo $percentage >= 80 ? 'success' : ($percentage >= 60 ? 'info' : ($percentage >= 40 ? 'warning' : 'danger')); ?>" 
                                         role="progressbar" 
                                         style="width: <?php echo $percentage; ?>%"
                                         aria-valuenow="<?php echo $percentage; ?>" 
                                         aria-valuemin="0" 
                                         aria-valuemax="100">
                                        <?php echo number_format($percentage, 1); ?>%
                                    </div>
                                </div>
                            </td>
                            <td><span class="badge bg-<?php echo $displayGrade === 'A' || $displayGrade === 'B' ? 'success' : ($displayGrade === 'C' ? 'info' : ($displayGrade === 'D' ? 'warning' : 'danger')); ?>">
                                <?php echo $displayGrade; ?></span>
                            </td>
                            <td><span class="badge bg-<?php echo $passed ? 'success' : 'danger'; ?>">
                                <?php echo $passed ? 'Pass' : 'Fail'; ?></span>
                            </td>
                            <td><span class="badge bg-<?php echo $result['is_published'] ? 'primary' : 'secondary'; ?>">
                                <?php echo $result['is_published'] ? 'Yes' : 'No'; ?></span>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <p class="text-muted mb-0">No exam results available yet.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
