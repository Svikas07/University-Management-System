<?php
/**
 * View Attendance Page (Student)
 * Attendance Management Module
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

// Get current courses with attendance
$coursesSql = "SELECT ce.*, c.course_code, c.course_name, c.credits,
               COUNT(CASE WHEN ar.status = 'present' THEN 1 END) as present_count,
               COUNT(CASE WHEN ar.status = 'absent' THEN 1 END) as absent_count,
               COUNT(CASE WHEN ar.status = 'late' THEN 1 END) as late_count,
               COUNT(ar.attendance_id) as total_classes
               FROM course_enrollments ce
               JOIN courses c ON ce.course_id = c.course_id
               LEFT JOIN attendance_records ar ON ce.enrollment_id = ar.enrollment_id
               WHERE ce.student_id = ? AND ce.status = 'enrolled'
               GROUP BY ce.enrollment_id
               ORDER BY c.course_name";
$coursesStmt = $conn->prepare($coursesSql);
$coursesStmt->bind_param("i", $studentId);
$coursesStmt->execute();
$courses = $coursesStmt->get_result();
$coursesStmt->close();

// Get attendance alerts
$alertsSql = "SELECT aa.*, c.course_code, c.course_name 
              FROM attendance_alerts aa
              JOIN courses c ON aa.course_id = c.course_id
              WHERE aa.student_id = ? AND aa.is_read = FALSE
              ORDER BY aa.created_at DESC";
$alertsStmt = $conn->prepare($alertsSql);
$alertsStmt->bind_param("i", $studentId);
$alertsStmt->execute();
$alerts = $alertsStmt->get_result();
$alertsStmt->close();

closeDBConnection($conn);

$pageTitle = 'My Attendance';
include __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-clipboard-check me-2"></i>My Attendance</h2>
    </div>
    
    <!-- Attendance Alerts -->
    <?php if ($alerts->num_rows > 0): ?>
    <div class="alert alert-warning">
        <h6><i class="fas fa-exclamation-triangle me-2"></i>Attendance Alerts</h6>
        <ul class="mb-0">
            <?php while ($alert = $alerts->fetch_assoc()): ?>
            <li><?php echo htmlspecialchars($alert['course_code'] . ': ' . $alert['message']); ?></li>
            <?php endwhile; ?>
        </ul>
    </div>
    <?php endif; ?>
    
    <!-- Attendance Summary -->
    <div class="card">
        <div class="card-header">
            <i class="fas fa-chart-bar me-2"></i>Attendance Summary
        </div>
        <div class="card-body">
            <?php if ($courses->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table custom-table">
                    <thead>
                        <tr>
                            <th>Course</th>
                            <th>Total Classes</th>
                            <th>Present</th>
                            <th>Absent</th>
                            <th>Late</th>
                            <th>Attendance %</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($course = $courses->fetch_assoc()): 
                            $attendancePercentage = $course['total_classes'] > 0 
                                ? round((($course['present_count'] + $course['late_count']) / $course['total_classes']) * 100, 2) 
                                : 0;
                            
                            $statusClass = 'success';
                            $statusText = 'Good';
                            if ($attendancePercentage < 75) {
                                $statusClass = 'danger';
                                $statusText = 'Critical';
                            } elseif ($attendancePercentage < 85) {
                                $statusClass = 'warning';
                                $statusText = 'Low';
                            }
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($course['course_code'] . ' - ' . $course['course_name']); ?></td>
                            <td><?php echo $course['total_classes']; ?></td>
                            <td class="text-success"><?php echo $course['present_count']; ?></td>
                            <td class="text-danger"><?php echo $course['absent_count']; ?></td>
                            <td class="text-warning"><?php echo $course['late_count']; ?></td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="progress flex-grow-1 me-2" style="height: 20px;">
                                        <div class="progress-bar bg-<?php echo $statusClass; ?>" 
                                             role="progressbar" 
                                             style="width: <?php echo $attendancePercentage; ?>%">
                                            <?php echo $attendancePercentage; ?>%
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td><span class="badge bg-<?php echo $statusClass; ?>"><?php echo $statusText; ?></span></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="alert alert-info mt-3">
                <h6><i class="fas fa-info-circle me-2"></i>Attendance Policy</h6>
                <ul class="mb-0">
                    <li><span class="badge bg-success">Good</span> - Attendance above 85%</li>
                    <li><span class="badge bg-warning">Low</span> - Attendance between 75% and 85%</li>
                    <li><span class="badge bg-danger">Critical</span> - Attendance below 75% (May affect eligibility for exams)</li>
                </ul>
            </div>
            <?php else: ?>
            <p class="text-muted mb-0">No enrolled courses found.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
