<?php
/**
 * Faculty Profile Page
 * Faculty Management Module
 */

require_once __DIR__ . '/../../includes/auth.php';
requireLogin();

$conn = getDBConnection();
$error = '';
$success = '';

// Get faculty ID
if (isFaculty()) {
    $sql = "SELECT faculty_id FROM faculty WHERE user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 0) {
        header("Location: /university-management-system/index.php");
        exit();
    }
    $facultyId = $result->fetch_assoc()['faculty_id'];
    $stmt->close();
} else {
    $facultyId = intval($_GET['id'] ?? 0);
    if ($facultyId === 0) {
        header("Location: list.php");
        exit();
    }
}

// Get faculty details
$facultySql = "SELECT f.*, u.email, u.username, u.status as user_status, u.created_at, u.last_login,
               p.first_name, p.last_name, p.phone, p.address, p.city, p.state, p.country, 
               p.postal_code, p.date_of_birth, p.gender, p.profile_image, p.bio,
               d.department_name
               FROM faculty f
               JOIN users u ON f.user_id = u.user_id
               LEFT JOIN user_profiles p ON u.user_id = p.user_id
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

// Get assigned courses
$coursesSql = "SELECT fca.*, c.course_code, c.course_name, c.credits, c.semester,
               (SELECT COUNT(*) FROM course_enrollments ce WHERE ce.course_id = c.course_id AND ce.status = 'enrolled') as enrolled_students
               FROM faculty_course_assignments fca
               JOIN courses c ON fca.course_id = c.course_id
               WHERE fca.faculty_id = ? AND fca.status = 'active'
               ORDER BY fca.academic_year DESC, fca.semester DESC";
$coursesStmt = $conn->prepare($coursesSql);
$coursesStmt->bind_param("i", $facultyId);
$coursesStmt->execute();
$assignedCourses = $coursesStmt->get_result();
$coursesStmt->close();

// Get workload
$workloadSql = "SELECT * FROM faculty_workload WHERE faculty_id = ? ORDER BY academic_year DESC, semester DESC LIMIT 1";
$workloadStmt = $conn->prepare($workloadSql);
$workloadStmt->bind_param("i", $facultyId);
$workloadStmt->execute();
$workload = $workloadStmt->get_result()->fetch_assoc();
$workloadStmt->close();

closeDBConnection($conn);

$pageTitle = 'Faculty Profile';
include __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-chalkboard-teacher me-2"></i>Faculty Profile</h2>
        <?php if (isAdmin()): ?>
        <a href="list.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back to List
        </a>
        <?php endif; ?>
    </div>
    
    <div class="row">
        <!-- Left Column -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-body text-center">
                    <img src="<?php echo $faculty['profile_image'] ?? '/university-management-system/assets/images/default-avatar.png'; ?>" 
                         alt="Profile" class="rounded-circle mb-3" style="width: 150px; height: 150px; object-fit: cover;">
                    <h4><?php echo htmlspecialchars($faculty['first_name'] . ' ' . $faculty['last_name']); ?></h4>
                    <p class="text-muted"><?php echo ucwords(str_replace('_', ' ', $faculty['designation'])); ?></p>
                    <span class="badge bg-<?php echo $faculty['status'] === 'active' ? 'success' : 'warning'; ?> mb-3">
                        <?php echo ucfirst($faculty['status']); ?>
                    </span>
                    
                    <hr>
                    
                    <table class="table table-borderless text-start">
                        <tr>
                            <td><strong>Faculty ID:</strong></td>
                            <td><?php echo htmlspecialchars($faculty['faculty_code']); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Department:</strong></td>
                            <td><?php echo htmlspecialchars($faculty['department_name']); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Email:</strong></td>
                            <td><?php echo htmlspecialchars($faculty['email']); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Phone:</strong></td>
                            <td><?php echo htmlspecialchars($faculty['phone'] ?? 'N/A'); ?></td>
                        </tr>
                        <tr>
                            <td><strong>Joining Date:</strong></td>
                            <td><?php echo date('M d, Y', strtotime($faculty['joining_date'])); ?></td>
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
                            <h5 class="text-primary"><?php echo $assignedCourses->num_rows; ?></h5>
                            <small class="text-muted">Active Courses</small>
                        </div>
                        <div class="col-6 mb-3">
                            <h5 class="text-success"><?php echo $faculty['experience_years']; ?></h5>
                            <small class="text-muted">Years Experience</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Right Column -->
        <div class="col-md-8">
            <!-- Professional Information -->
            <div class="card mb-3">
                <div class="card-header">
                    <i class="fas fa-briefcase me-2"></i>Professional Information
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <td><strong>Designation:</strong></td>
                                    <td><?php echo ucwords(str_replace('_', ' ', $faculty['designation'])); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Specialization:</strong></td>
                                    <td><?php echo htmlspecialchars($faculty['specialization'] ?? 'N/A'); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Qualifications:</strong></td>
                                    <td><?php echo htmlspecialchars($faculty['qualifications'] ?? 'N/A'); ?></td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <td><strong>Experience:</strong></td>
                                    <td><?php echo $faculty['experience_years']; ?> years</td>
                                </tr>
                                <tr>
                                    <td><strong>Office Room:</strong></td>
                                    <td><?php echo htmlspecialchars($faculty['office_room'] ?? 'N/A'); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Office Hours:</strong></td>
                                    <td><?php echo htmlspecialchars($faculty['office_hours'] ?? 'N/A'); ?></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    
                    <?php if ($faculty['research_interests']): ?>
                    <div class="mt-3">
                        <strong>Research Interests:</strong>
                        <p class="mb-0"><?php echo nl2br(htmlspecialchars($faculty['research_interests'])); ?></p>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($faculty['publications']): ?>
                    <div class="mt-3">
                        <strong>Publications:</strong>
                        <p class="mb-0"><?php echo nl2br(htmlspecialchars($faculty['publications'])); ?></p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Assigned Courses -->
            <div class="card mb-3">
                <div class="card-header">
                    <i class="fas fa-book me-2"></i>Assigned Courses
                </div>
                <div class="card-body">
                    <?php if ($assignedCourses->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Course Code</th>
                                    <th>Course Name</th>
                                    <th>Semester</th>
                                    <th>Section</th>
                                    <th>Schedule</th>
                                    <th>Students</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($course = $assignedCourses->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($course['course_code']); ?></td>
                                    <td><?php echo htmlspecialchars($course['course_name']); ?></td>
                                    <td><?php echo $course['semester']; ?></td>
                                    <td><?php echo $course['section']; ?></td>
                                    <td><?php echo ucfirst($course['schedule_day']) . ' ' . $course['schedule_time_start'] . '-' . $course['schedule_time_end']; ?></td>
                                    <td><?php echo $course['enrolled_students']; ?>/<?php echo $course['max_students']; ?></td>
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
            
            <!-- Bio -->
            <?php if ($faculty['bio']): ?>
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-info-circle me-2"></i>Bio
                </div>
                <div class="card-body">
                    <p class="mb-0"><?php echo nl2br(htmlspecialchars($faculty['bio'])); ?></p>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
