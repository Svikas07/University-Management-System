<?php
/**
 * Admin Dashboard & Reports
 * Admin Dashboard & Reports Module
 */

require_once __DIR__ . '/../../includes/auth.php';
requireAdmin();

$conn = getDBConnection();

// Get statistics
$stats = [
    'total_students' => $conn->query("SELECT COUNT(*) as count FROM students WHERE academic_status = 'active'")->fetch_assoc()['count'],
    'total_faculty' => $conn->query("SELECT COUNT(*) as count FROM faculty WHERE status = 'active'")->fetch_assoc()['count'],
    'total_courses' => $conn->query("SELECT COUNT(*) as count FROM courses WHERE status = 'active'")->fetch_assoc()['count'],
    'total_departments' => $conn->query("SELECT COUNT(*) as count FROM departments WHERE status = 'active'")->fetch_assoc()['count'],
    'total_users' => $conn->query("SELECT COUNT(*) as count FROM users WHERE status = 'active'")->fetch_assoc()['count'],
];

// Get fee collection stats
$feeStats = $conn->query("SELECT 
    SUM(sf.amount) as total_fees,
    SUM(sf.paid_amount) as total_paid,
    SUM(sf.balance_amount) as total_pending
    FROM student_fees sf")->fetch_assoc();

// Get monthly fee collection
$monthlyFees = $conn->query("SELECT 
    DATE_FORMAT(payment_date, '%Y-%m') as month,
    SUM(amount_paid) as total
    FROM fee_payments
    WHERE payment_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(payment_date, '%Y-%m')
    ORDER BY month DESC");

// Get recent system logs
$logsSql = "SELECT sl.*, u.username FROM system_logs sl 
            LEFT JOIN users u ON sl.user_id = u.user_id 
            ORDER BY sl.created_at DESC LIMIT 20";
$logs = $conn->query($logsSql);

// Get student enrollment by department
$enrollmentSql = "SELECT d.department_name, COUNT(s.student_id) as student_count
                  FROM departments d
                  LEFT JOIN programs p ON d.department_id = p.department_id
                  LEFT JOIN students s ON p.program_id = s.program_id AND s.academic_status = 'active'
                  GROUP BY d.department_id
                  ORDER BY student_count DESC";
$enrollmentByDept = $conn->query($enrollmentSql);

// Get attendance summary
$attendanceSql = "SELECT 
    COUNT(CASE WHEN status = 'present' THEN 1 END) as present_count,
    COUNT(CASE WHEN status = 'absent' THEN 1 END) as absent_count,
    COUNT(*) as total_records
    FROM attendance_records
    WHERE attendance_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
$attendanceSummary = $conn->query($attendanceSql)->fetch_assoc();

$attendanceRate = $attendanceSummary['total_records'] > 0 
    ? round(($attendanceSummary['present_count'] / $attendanceSummary['total_records']) * 100, 2) 
    : 0;

closeDBConnection($conn);

$pageTitle = 'Admin Dashboard';
include __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-user-shield me-2"></i>Admin Dashboard</h2>
        <span class="text-muted"><?php echo date('l, F d, Y'); ?></span>
    </div>
    
    <!-- Statistics Cards -->
    <div class="row">
        <div class="col-xl-2 col-md-4 mb-4">
            <div class="card stat-card primary">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="stat-label">Students</div>
                        <div class="stat-value"><?php echo number_format($stats['total_students']); ?></div>
                    </div>
                    <i class="fas fa-user-graduate stat-icon text-primary"></i>
                </div>
            </div>
        </div>
        
        <div class="col-xl-2 col-md-4 mb-4">
            <div class="card stat-card success">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="stat-label">Faculty</div>
                        <div class="stat-value"><?php echo number_format($stats['total_faculty']); ?></div>
                    </div>
                    <i class="fas fa-chalkboard-teacher stat-icon text-success"></i>
                </div>
            </div>
        </div>
        
        <div class="col-xl-2 col-md-4 mb-4">
            <div class="card stat-card info">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="stat-label">Courses</div>
                        <div class="stat-value"><?php echo number_format($stats['total_courses']); ?></div>
                    </div>
                    <i class="fas fa-book stat-icon text-info"></i>
                </div>
            </div>
        </div>
        
        <div class="col-xl-2 col-md-4 mb-4">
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
        
        <div class="col-xl-2 col-md-4 mb-4">
            <div class="card stat-card danger">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="stat-label">Total Users</div>
                        <div class="stat-value"><?php echo number_format($stats['total_users']); ?></div>
                    </div>
                    <i class="fas fa-users stat-icon text-danger"></i>
                </div>
            </div>
        </div>
        
        <div class="col-xl-2 col-md-4 mb-4">
            <div class="card stat-card primary">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="stat-label">Attendance</div>
                        <div class="stat-value"><?php echo $attendanceRate; ?>%</div>
                    </div>
                    <i class="fas fa-clipboard-check stat-icon text-primary"></i>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Financial Overview -->
    <div class="row">
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-dollar-sign me-2"></i>Financial Overview
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <div class="d-flex justify-content-between">
                            <span>Total Fees</span>
                            <strong>₹<?php echo number_format($feeStats['total_fees'] ?? 0, 2); ?></strong>
                        </div>
                        <div class="progress mt-1" style="height: 10px;">
                            <div class="progress-bar bg-primary" style="width: 100%"></div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between">
                            <span>Collected</span>
                            <strong class="text-success">₹<?php echo number_format($feeStats['total_paid'] ?? 0, 2); ?></strong>
                        </div>
                        <div class="progress mt-1" style="height: 10px;">
                            <?php 
                            $collectionRate = ($feeStats['total_fees'] ?? 0) > 0 
                                ? (($feeStats['total_paid'] ?? 0) / $feeStats['total_fees']) * 100 
                                : 0;
                            ?>
                            <div class="progress-bar bg-success" style="width: <?php echo $collectionRate; ?>%"></div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between">
                            <span>Pending</span>
                            <strong class="text-warning">₹<?php echo number_format($feeStats['total_pending'] ?? 0, 2); ?></strong>
                        </div>
                        <div class="progress mt-1" style="height: 10px;">
                            <div class="progress-bar bg-warning" style="width: <?php echo 100 - $collectionRate; ?>%"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-chart-bar me-2"></i>Enrollment by Department
                </div>
                <div class="card-body">
                    <?php while ($dept = $enrollmentByDept->fetch_assoc()): ?>
                    <div class="mb-2">
                        <div class="d-flex justify-content-between">
                            <span><?php echo htmlspecialchars($dept['department_name']); ?></span>
                            <strong><?php echo $dept['student_count']; ?></strong>
                        </div>
                        <div class="progress mt-1" style="height: 8px;">
                            <?php 
                            $percentage = $stats['total_students'] > 0 
                                ? ($dept['student_count'] / $stats['total_students']) * 100 
                                : 0;
                            ?>
                            <div class="progress-bar bg-info" style="width: <?php echo $percentage; ?>%"></div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-money-bill-wave me-2"></i>Monthly Fee Collection
                </div>
                <div class="card-body">
                    <?php while ($month = $monthlyFees->fetch_assoc()): ?>
                    <div class="d-flex justify-content-between mb-2">
                        <span><?php echo date('M Y', strtotime($month['month'] . '-01')); ?></span>
                        <strong class="text-success">₹<?php echo number_format($month['total'], 2); ?></strong>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- System Logs -->
    <div class="card mt-4">
        <div class="card-header">
            <i class="fas fa-history me-2"></i>Recent System Activity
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
                            <th>IP Address</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($log = $logs->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo date('M d, H:i:s', strtotime($log['created_at'])); ?></td>
                            <td><?php echo htmlspecialchars($log['username'] ?? 'System'); ?></td>
                            <td><span class="badge bg-secondary"><?php echo $log['action']; ?></span></td>
                            <td><?php echo htmlspecialchars($log['description']); ?></td>
                            <td><?php echo $log['ip_address']; ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Quick Actions -->
    <div class="card mt-4">
        <div class="card-header">
            <i class="fas fa-bolt me-2"></i>Quick Actions
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-3 mb-2">
                    <a href="../user/manage.php" class="btn btn-outline-primary w-100">
                        <i class="fas fa-users-cog me-2"></i>Manage Users
                    </a>
                </div>
                <div class="col-md-3 mb-2">
                    <a href="../student/list.php" class="btn btn-outline-success w-100">
                        <i class="fas fa-user-graduate me-2"></i>Manage Students
                    </a>
                </div>
                <div class="col-md-3 mb-2">
                    <a href="../faculty/list.php" class="btn btn-outline-info w-100">
                        <i class="fas fa-chalkboard-teacher me-2"></i>Manage Faculty
                    </a>
                </div>
                <div class="col-md-3 mb-2">
                    <a href="../course/departments.php" class="btn btn-outline-warning w-100">
                        <i class="fas fa-building me-2"></i>Manage Departments
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
