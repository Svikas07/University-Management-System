<?php
/**
 * Fee Management Page (Admin)
 * Fee Management Module
 */

require_once __DIR__ . '/../../includes/auth.php';
requireAdmin();

$conn = getDBConnection();
$error = '';
$success = '';

// Handle fee structure creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_fee_structure'])) {
    $programId = intval($_POST['program_id']);
    $categoryId = intval($_POST['category_id']);
    $academicYear = sanitize($conn, $_POST['academic_year']);
    $semester = intval($_POST['semester']);
    $amount = floatval($_POST['amount']);
    $dueDate = $_POST['due_date'];
    $lateFeePerDay = floatval($_POST['late_fee_per_day']);
    $description = sanitize($conn, $_POST['description']);
    
    $insertSql = "INSERT INTO fee_structures (program_id, category_id, academic_year, semester, amount, due_date, late_fee_per_day, description) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $insertStmt = $conn->prepare($insertSql);
    $insertStmt->bind_param("iisidsss", $programId, $categoryId, $academicYear, $semester, $amount, $dueDate, $lateFeePerDay, $description);
    
    if ($insertStmt->execute()) {
        $success = 'Fee structure created successfully!';
        logActivity(getCurrentUserId(), 'FEE_STRUCTURE_CREATE', 'Created fee structure');
    } else {
        $error = 'Failed to create fee structure.';
    }
    $insertStmt->close();
}

// Handle fee assignment to students
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_fees'])) {
    $feeStructureId = intval($_POST['fee_structure_id']);
    
    // Get fee structure details
    $feeSql = "SELECT * FROM fee_structures WHERE fee_structure_id = ?";
    $feeStmt = $conn->prepare($feeSql);
    $feeStmt->bind_param("i", $feeStructureId);
    $feeStmt->execute();
    $feeStructure = $feeStmt->get_result()->fetch_assoc();
    $feeStmt->close();
    
    if ($feeStructure) {
        // Get all students in the program
        $studentsSql = "SELECT student_id FROM students WHERE program_id = ? AND academic_status = 'active'";
        $studentsStmt = $conn->prepare($studentsSql);
        $studentsStmt->bind_param("i", $feeStructure['program_id']);
        $studentsStmt->execute();
        $students = $studentsStmt->get_result();
        $studentsStmt->close();
        
        $conn->begin_transaction();
        
        try {
            while ($student = $students->fetch_assoc()) {
                // Check if fee already assigned
                $checkSql = "SELECT student_fee_id FROM student_fees 
                            WHERE student_id = ? AND fee_structure_id = ?";
                $checkStmt = $conn->prepare($checkSql);
                $checkStmt->bind_param("ii", $student['student_id'], $feeStructureId);
                $checkStmt->execute();
                
                if ($checkStmt->get_result()->num_rows === 0) {
                    $insertSql = "INSERT INTO student_fees (student_id, fee_structure_id, amount, balance_amount, due_date) 
                                  VALUES (?, ?, ?, ?, ?)";
                    $insertStmt = $conn->prepare($insertSql);
                    $insertStmt->bind_param("iidds", $student['student_id'], $feeStructureId, 
                        $feeStructure['amount'], $feeStructure['amount'], $feeStructure['due_date']);
                    $insertStmt->execute();
                    $insertStmt->close();
                }
                $checkStmt->close();
            }
            
            $conn->commit();
            $success = 'Fees assigned to all students successfully!';
            logActivity(getCurrentUserId(), 'FEE_ASSIGN', 'Assigned fees for structure ID: ' . $feeStructureId);
        } catch (Exception $e) {
            $conn->rollback();
            $error = 'Failed to assign fees: ' . $e->getMessage();
        }
    }
}

// Get fee structures
$structuresSql = "SELECT fs.*, p.program_name, fc.category_name 
                  FROM fee_structures fs
                  JOIN programs p ON fs.program_id = p.program_id
                  JOIN fee_categories fc ON fs.category_id = fc.category_id
                  ORDER BY fs.academic_year DESC, fs.semester DESC";
$structures = $conn->query($structuresSql);

// Get pending fees
$pendingSql = "SELECT sf.*, s.student_code, p.first_name, p.last_name, pr.program_name, fc.category_name
               FROM student_fees sf
               JOIN students s ON sf.student_id = s.student_id
               JOIN users u ON s.user_id = u.user_id
               LEFT JOIN user_profiles p ON u.user_id = p.user_id
               JOIN fee_structures fs ON sf.fee_structure_id = fs.fee_structure_id
               JOIN programs pr ON fs.program_id = pr.program_id
               JOIN fee_categories fc ON fs.category_id = fc.category_id
               WHERE sf.status IN ('pending', 'partial', 'overdue')
               ORDER BY sf.due_date ASC
               LIMIT 50";
$pendingFees = $conn->query($pendingSql);

// Get programs and categories for dropdown
$programs = $conn->query("SELECT program_id, program_name FROM programs WHERE status = 'active'");
$categories = $conn->query("SELECT category_id, category_name FROM fee_categories");

closeDBConnection($conn);

$pageTitle = 'Fee Management';
include __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-money-bill-wave me-2"></i>Fee Management</h2>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createFeeModal">
            <i class="fas fa-plus me-2"></i>Create Fee Structure
        </button>
    </div>
    
    <?php if ($error): ?>
        <?php echo showError($error); ?>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <?php echo showSuccess($success); ?>
    <?php endif; ?>
    
    <!-- Fee Structures -->
    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-list me-2"></i>Fee Structures
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table custom-table">
                    <thead>
                        <tr>
                            <th>Program</th>
                            <th>Category</th>
                            <th>Academic Year</th>
                            <th>Semester</th>
                            <th>Amount</th>
                            <th>Due Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($structure = $structures->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($structure['program_name']); ?></td>
                            <td><?php echo htmlspecialchars($structure['category_name']); ?></td>
                            <td><?php echo htmlspecialchars($structure['academic_year']); ?></td>
                            <td><?php echo $structure['semester']; ?></td>
                            <td>₹<?php echo number_format($structure['amount'], 2); ?></td>
                            <td><?php echo date('M d, Y', strtotime($structure['due_date'])); ?></td>
                            <td><span class="badge bg-<?php echo $structure['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                <?php echo ucfirst($structure['status']); ?></span>
                            </td>
                            <td>
                                <form method="POST" action="" class="d-inline">
                                    <input type="hidden" name="fee_structure_id" value="<?php echo $structure['fee_structure_id']; ?>">
                                    <button type="submit" name="assign_fees" class="btn btn-sm btn-success" title="Assign to Students">
                                        <i class="fas fa-user-plus"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Pending Fees -->
    <div class="card">
        <div class="card-header">
            <i class="fas fa-exclamation-triangle me-2"></i>Pending Fees
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table custom-table">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Program</th>
                            <th>Fee Type</th>
                            <th>Amount</th>
                            <th>Paid</th>
                            <th>Balance</th>
                            <th>Due Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($fee = $pendingFees->fetch_assoc()): 
                            $isOverdue = strtotime($fee['due_date']) < time() && $fee['status'] !== 'paid';
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($fee['first_name'] . ' ' . $fee['last_name'] . ' (' . $fee['student_code'] . ')'); ?></td>
                            <td><?php echo htmlspecialchars($fee['program_name']); ?></td>
                            <td><?php echo htmlspecialchars($fee['category_name']); ?></td>
                            <td>₹<?php echo number_format($fee['amount'], 2); ?></td>
                            <td>₹<?php echo number_format($fee['paid_amount'], 2); ?></td>
                            <td>₹<?php echo number_format($fee['balance_amount'], 2); ?></td>
                            <td class="<?php echo $isOverdue ? 'text-danger fw-bold' : ''; ?>">
                                <?php echo date('M d, Y', strtotime($fee['due_date'])); ?>
                                <?php if ($isOverdue): ?>
                                <i class="fas fa-exclamation-circle text-danger"></i>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge bg-<?php 
                                echo $fee['status'] === 'pending' ? 'warning' : 
                                    ($fee['status'] === 'partial' ? 'info' : 'danger'); 
                            ?>"><?php echo ucfirst($fee['status']); ?></span>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Create Fee Structure Modal -->
<div class="modal fade" id="createFeeModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Create Fee Structure</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Program</label>
                        <select class="form-select" name="program_id" required>
                            <option value="">Select Program</option>
                            <?php while ($program = $programs->fetch_assoc()): ?>
                            <option value="<?php echo $program['program_id']; ?>">
                                <?php echo htmlspecialchars($program['program_name']); ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Fee Category</label>
                        <select class="form-select" name="category_id" required>
                            <?php while ($category = $categories->fetch_assoc()): ?>
                            <option value="<?php echo $category['category_id']; ?>">
                                <?php echo htmlspecialchars($category['category_name']); ?>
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
                                <?php for ($i = 1; $i <= 8; $i++): ?>
                                <option value="<?php echo $i; ?>">Semester <?php echo $i; ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Amount ($)</label>
                            <input type="number" class="form-control" name="amount" step="0.01" min="0" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Late Fee/Day ($)</label>
                            <input type="number" class="form-control" name="late_fee_per_day" step="0.01" min="0" value="0">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Due Date</label>
                        <input type="date" class="form-control" name="due_date" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="create_fee_structure" class="btn btn-primary">Create</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
