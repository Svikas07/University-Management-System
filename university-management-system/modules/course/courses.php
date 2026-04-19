<?php
/**
 * Courses Management Page
 * Course & Department Module
 */

require_once __DIR__ . '/../../includes/auth.php';
requireAdmin();

$conn = getDBConnection();
$error = '';
$success = '';

// Handle course creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_course'])) {
    $courseCode = strtoupper(sanitize($conn, $_POST['course_code']));
    $courseName = sanitize($conn, $_POST['course_name']);
    $departmentId = intval($_POST['department_id']);
    $credits = intval($_POST['credits']);
    $semester = intval($_POST['semester']);
    $description = sanitize($conn, $_POST['description']);
    $maxStudents = intval($_POST['max_students']);
    
    // Check if course code exists
    $checkSql = "SELECT course_id FROM courses WHERE course_code = ?";
    $checkStmt = $conn->prepare($checkSql);
    $checkStmt->bind_param("s", $courseCode);
    $checkStmt->execute();
    
    if ($checkStmt->get_result()->num_rows > 0) {
        $error = 'Course code already exists.';
    } else {
        $insertSql = "INSERT INTO courses (course_code, course_name, department_id, credits, semester, description, max_students) 
                      VALUES (?, ?, ?, ?, ?, ?, ?)";
        $insertStmt = $conn->prepare($insertSql);
        $insertStmt->bind_param("ssiiisi", $courseCode, $courseName, $departmentId, $credits, $semester, $description, $maxStudents);
        
        if ($insertStmt->execute()) {
            $success = 'Course created successfully!';
            logActivity(getCurrentUserId(), 'COURSE_CREATE', 'Created course: ' . $courseCode);
        } else {
            $error = 'Failed to create course.';
        }
        $insertStmt->close();
    }
    $checkStmt->close();
}

// Handle course update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_course'])) {
    $courseId = intval($_POST['course_id']);
    $courseName = sanitize($conn, $_POST['course_name']);
    $credits = intval($_POST['credits']);
    $semester = intval($_POST['semester']);
    $description = sanitize($conn, $_POST['description']);
    $maxStudents = intval($_POST['max_students']);
    $status = $_POST['status'];
    
    $updateSql = "UPDATE courses SET course_name = ?, credits = ?, semester = ?, description = ?, max_students = ?, status = ? 
                  WHERE course_id = ?";
    $updateStmt = $conn->prepare($updateSql);
    $updateStmt->bind_param("siissii", $courseName, $credits, $semester, $description, $maxStudents, $status, $courseId);
    
    if ($updateStmt->execute()) {
        $success = 'Course updated successfully!';
        logActivity(getCurrentUserId(), 'COURSE_UPDATE', 'Updated course ID: ' . $courseId);
    } else {
        $error = 'Failed to update course.';
    }
    $updateStmt->close();
}

// Get all courses with department info
$coursesSql = "SELECT c.*, d.department_code, d.department_name 
               FROM courses c
               JOIN departments d ON c.department_id = d.department_id
               ORDER BY c.course_code";
$courses = $conn->query($coursesSql);

// Get departments for dropdown
$deptsSql = "SELECT department_id, department_name FROM departments WHERE status = 'active' ORDER BY department_name";
$departments = $conn->query($deptsSql);

closeDBConnection($conn);

$pageTitle = 'Course Management';
include __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-book me-2"></i>Course Management</h2>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createCourseModal">
            <i class="fas fa-plus me-2"></i>Add New Course
        </button>
    </div>
    
    <?php if ($error): ?>
        <?php echo showError($error); ?>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <?php echo showSuccess($success); ?>
    <?php endif; ?>
    
    <!-- Courses Table -->
    <div class="card">
        <div class="card-header">
            <div class="row align-items-center">
                <div class="col">
                    <i class="fas fa-list me-2"></i>All Courses
                </div>
                <div class="col-auto">
                    <input type="text" class="form-control form-control-sm" id="searchCourses" 
                           placeholder="Search courses..." onkeyup="searchTable('searchCourses', 'coursesTable')">
                </div>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table custom-table" id="coursesTable">
                    <thead>
                        <tr>
                            <th>Course Code</th>
                            <th>Course Name</th>
                            <th>Department</th>
                            <th>Credits</th>
                            <th>Semester</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($course = $courses->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($course['course_code']); ?></td>
                            <td><?php echo htmlspecialchars($course['course_name']); ?></td>
                            <td><?php echo htmlspecialchars($course['department_name']); ?></td>
                            <td><?php echo $course['credits']; ?></td>
                            <td><?php echo $course['semester']; ?></td>
                            <td><span class="badge bg-<?php echo $course['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                <?php echo ucfirst($course['status']); ?></span>
                            </td>
                            <td>
                                <button class="btn btn-sm btn-primary" data-bs-toggle="modal" 
                                        data-bs-target="#editCourseModal<?php echo $course['course_id']; ?>">
                                    <i class="fas fa-edit"></i>
                                </button>
                            </td>
                        </tr>
                        
                        <!-- Edit Course Modal -->
                        <div class="modal fade" id="editCourseModal<?php echo $course['course_id']; ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Course</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form method="POST" action="">
                                        <div class="modal-body">
                                            <input type="hidden" name="course_id" value="<?php echo $course['course_id']; ?>">
                                            
                                            <div class="mb-3">
                                                <label class="form-label">Course Code</label>
                                                <input type="text" class="form-control" 
                                                       value="<?php echo htmlspecialchars($course['course_code']); ?>" disabled>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label class="form-label">Course Name</label>
                                                <input type="text" class="form-control" name="course_name" 
                                                       value="<?php echo htmlspecialchars($course['course_name']); ?>" required>
                                            </div>
                                            
                                            <div class="row">
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label">Credits</label>
                                                    <input type="number" class="form-control" name="credits" 
                                                           value="<?php echo $course['credits']; ?>" min="1" max="10" required>
                                                </div>
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label">Semester</label>
                                                    <select class="form-select" name="semester" required>
                                                        <?php for ($i = 1; $i <= 8; $i++): ?>
                                                        <option value="<?php echo $i; ?>" <?php echo $course['semester'] == $i ? 'selected' : ''; ?>>
                                                            Semester <?php echo $i; ?>
                                                        </option>
                                                        <?php endfor; ?>
                                                    </select>
                                                </div>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label class="form-label">Description</label>
                                                <textarea class="form-control" name="description" rows="3"><?php echo htmlspecialchars($course['description'] ?? ''); ?></textarea>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label class="form-label">Max Students</label>
                                                <input type="number" class="form-control" name="max_students" 
                                                       value="<?php echo $course['max_students']; ?>" min="1">
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label class="form-label">Status</label>
                                                <select class="form-select" name="status">
                                                    <option value="active" <?php echo $course['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                                                    <option value="inactive" <?php echo $course['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" name="update_course" class="btn btn-primary">Save Changes</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Create Course Modal -->
<div class="modal fade" id="createCourseModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Add New Course</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Course Code</label>
                        <input type="text" class="form-control" name="course_code" 
                               placeholder="e.g., CS101" maxlength="20" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Course Name</label>
                        <input type="text" class="form-control" name="course_name" 
                               placeholder="e.g., Introduction to Programming" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Department</label>
                        <select class="form-select" name="department_id" required>
                            <option value="">Select Department</option>
                            <?php while ($dept = $departments->fetch_assoc()): ?>
                            <option value="<?php echo $dept['department_id']; ?>">
                                <?php echo htmlspecialchars($dept['department_name']); ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Credits</label>
                            <input type="number" class="form-control" name="credits" value="3" min="1" max="10" required>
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
                    
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" rows="3"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Max Students</label>
                        <input type="number" class="form-control" name="max_students" value="60" min="1">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="create_course" class="btn btn-primary">Create Course</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
