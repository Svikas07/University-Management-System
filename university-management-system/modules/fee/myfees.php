<?php
/**
 * Student Fees Page
 * Fee Management Module
 */

require_once __DIR__ . '/../../includes/auth.php';
requireStudent();

$conn = getDBConnection();
$userId = getCurrentUserId();
$error = '';
$success = '';

// Get student ID
$studentSql = "SELECT student_id FROM students WHERE user_id = ?";
$studentStmt = $conn->prepare($studentSql);
$studentStmt->bind_param("i", $userId);
$studentStmt->execute();
$studentId = $studentStmt->get_result()->fetch_assoc()['student_id'];
$studentStmt->close();

// Handle payment submission (demo)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['make_payment'])) {
    $studentFeeId = intval($_POST['student_fee_id']);
    $amount = floatval($_POST['payment_amount']);
    $paymentMethod = $_POST['payment_method'];
    
    // Get fee details
    $feeSql = "SELECT * FROM student_fees WHERE student_fee_id = ? AND student_id = ?";
    $feeStmt = $conn->prepare($feeSql);
    $feeStmt->bind_param("ii", $studentFeeId, $studentId);
    $feeStmt->execute();
    $fee = $feeStmt->get_result()->fetch_assoc();
    $feeStmt->close();
    
    if ($fee && $amount > 0 && $amount <= $fee['balance_amount']) {
        $conn->begin_transaction();
        
        try {
            // Generate receipt number
            $receiptNumber = generateUniqueCode('RCP');
            
            // Create payment record
            $paymentSql = "INSERT INTO fee_payments (student_fee_id, receipt_number, amount_paid, payment_method, payment_date) 
                          VALUES (?, ?, ?, ?, CURDATE())";
            $paymentStmt = $conn->prepare($paymentSql);
            $paymentStmt->bind_param("isds", $studentFeeId, $receiptNumber, $amount, $paymentMethod);
            $paymentStmt->execute();
            $paymentId = $paymentStmt->insert_id;
            $paymentStmt->close();
            
            // Update student fee
            $newPaid = $fee['paid_amount'] + $amount;
            $newBalance = $fee['amount'] - $newPaid;
            $newStatus = $newBalance <= 0 ? 'paid' : ($newPaid > 0 ? 'partial' : 'pending');
            
            $updateSql = "UPDATE student_fees SET paid_amount = ?, balance_amount = ?, status = ?, paid_date = CURDATE() 
                          WHERE student_fee_id = ?";
            $updateStmt = $conn->prepare($updateSql);
            $updateStmt->bind_param("ddsi", $newPaid, $newBalance, $newStatus, $studentFeeId);
            $updateStmt->execute();
            $updateStmt->close();
            
            // Create receipt
            $receiptData = json_encode([
                'student_fee_id' => $studentFeeId,
                'amount_paid' => $amount,
                'payment_method' => $paymentMethod,
                'date' => date('Y-m-d')
            ]);
            
            $receiptSql = "INSERT INTO fee_receipts (payment_id, receipt_number, student_id, receipt_data) 
                          VALUES (?, ?, ?, ?)";
            $receiptStmt = $conn->prepare($receiptSql);
            $receiptStmt->bind_param("isis", $paymentId, $receiptNumber, $studentId, $receiptData);
            $receiptStmt->execute();
            $receiptStmt->close();
            
            $conn->commit();
            $success = 'Payment successful! Receipt Number: ' . $receiptNumber;
            logActivity($userId, 'FEE_PAYMENT', 'Made payment: ' . $receiptNumber);
        } catch (Exception $e) {
            $conn->rollback();
            $error = 'Payment failed: ' . $e->getMessage();
        }
    } else {
        $error = 'Invalid payment amount.';
    }
}

// Get student fees
$feesSql = "SELECT sf.*, fs.amount as total_amount, fs.due_date, fs.late_fee_per_day, 
            fc.category_name, pr.program_name
            FROM student_fees sf
            JOIN fee_structures fs ON sf.fee_structure_id = fs.fee_structure_id
            JOIN fee_categories fc ON fs.category_id = fc.category_id
            JOIN programs pr ON fs.program_id = pr.program_id
            WHERE sf.student_id = ?
            ORDER BY sf.due_date DESC";
$feesStmt = $conn->prepare($feesSql);
$feesStmt->bind_param("i", $studentId);
$feesStmt->execute();
$fees = $feesStmt->get_result();
$feesStmt->close();

// Get payment history
$paymentsSql = "SELECT fp.*, fc.category_name 
                FROM fee_payments fp
                JOIN student_fees sf ON fp.student_fee_id = sf.student_fee_id
                JOIN fee_structures fs ON sf.fee_structure_id = fs.fee_structure_id
                JOIN fee_categories fc ON fs.category_id = fc.category_id
                WHERE sf.student_id = ?
                ORDER BY fp.payment_date DESC";
$paymentsStmt = $conn->prepare($paymentsSql);
$paymentsStmt->bind_param("i", $studentId);
$paymentsStmt->execute();
$payments = $paymentsStmt->get_result();
$paymentsStmt->close();

closeDBConnection($conn);

$pageTitle = 'My Fees';
include __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-money-bill-wave me-2"></i>My Fees</h2>
    </div>
    
    <?php if ($error): ?>
        <?php echo showError($error); ?>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <?php echo showSuccess($success); ?>
    <?php endif; ?>
    
    <!-- Fee Summary -->
    <div class="row mb-4">
        <?php
        $totalFees = 0;
        $totalPaid = 0;
        $totalPending = 0;
        $fees->data_seek(0);
        while ($fee = $fees->fetch_assoc()) {
            $totalFees += $fee['total_amount'];
            $totalPaid += $fee['paid_amount'];
            $totalPending += $fee['balance_amount'];
        }
        ?>
        <div class="col-md-4">
            <div class="card stat-card primary">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="stat-label">Total Fees</div>
                        <div class="stat-value">₹<?php echo number_format($totalFees, 0); ?></div>
                    </div>
                    <i class="fas fa-file-invoice-dollar stat-icon text-primary"></i>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card stat-card success">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="stat-label">Paid</div>
                        <div class="stat-value">₹<?php echo number_format($totalPaid, 0); ?></div>
                    </div>
                    <i class="fas fa-check-circle stat-icon text-success"></i>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card stat-card warning">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="stat-label">Pending</div>
                        <div class="stat-value">₹<?php echo number_format($totalPending, 0); ?></div>
                    </div>
                    <i class="fas fa-exclamation-circle stat-icon text-warning"></i>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Current Fees -->
    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-list me-2"></i>Current Fees
        </div>
        <div class="card-body">
            <?php 
            $fees->data_seek(0);
            if ($fees->num_rows > 0): 
            ?>
            <div class="table-responsive">
                <table class="table custom-table">
                    <thead>
                        <tr>
                            <th>Fee Type</th>
                            <th>Program</th>
                            <th>Total Amount</th>
                            <th>Paid</th>
                            <th>Balance</th>
                            <th>Due Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($fee = $fees->fetch_assoc()): 
                            $isOverdue = strtotime($fee['due_date']) < time() && $fee['status'] !== 'paid';
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($fee['category_name']); ?></td>
                            <td><?php echo htmlspecialchars($fee['program_name']); ?></td>
                            <td>₹<?php echo number_format($fee['total_amount'], 2); ?></td>
                            <td>₹<?php echo number_format($fee['paid_amount'], 2); ?></td>
                            <td>₹<?php echo number_format($fee['balance_amount'], 2); ?></td>
                            <td class="<?php echo $isOverdue ? 'text-danger fw-bold' : ''; ?>">
                                <?php echo date('M d, Y', strtotime($fee['due_date'])); ?>
                            </td>
                            <td><span class="badge bg-<?php 
                                echo $fee['status'] === 'paid' ? 'success' : 
                                    ($fee['status'] === 'partial' ? 'info' : 
                                    ($fee['status'] === 'overdue' ? 'danger' : 'warning')); 
                            ?>"><?php echo ucfirst($fee['status']); ?></span>
                            </td>
                            <td>
                                <?php if ($fee['status'] !== 'paid'): ?>
                                <button class="btn btn-sm btn-primary" data-bs-toggle="modal" 
                                        data-bs-target="#paymentModal<?php echo $fee['student_fee_id']; ?>">
                                    <i class="fas fa-credit-card me-1"></i>Pay
                                </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        
                        <!-- Payment Modal -->
                        <div class="modal fade" id="paymentModal<?php echo $fee['student_fee_id']; ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title"><i class="fas fa-credit-card me-2"></i>Make Payment</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form method="POST" action="">
                                        <div class="modal-body">
                                            <input type="hidden" name="student_fee_id" value="<?php echo $fee['student_fee_id']; ?>">
                                            
                                            <div class="alert alert-info">
                                                <strong>Fee Type:</strong> <?php echo htmlspecialchars($fee['category_name']); ?><br>
                                                <strong>Total Amount:</strong> ₹<?php echo number_format($fee['total_amount'], 2); ?><br>
                                                <strong>Paid:</strong> ₹<?php echo number_format($fee['paid_amount'], 2); ?><br>
                                                <strong>Balance:</strong> ₹<?php echo number_format($fee['balance_amount'], 2); ?>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label class="form-label">Payment Amount ($)</label>
                                                <input type="number" class="form-control" name="payment_amount" 
                                                       max="<?php echo $fee['balance_amount']; ?>" step="0.01" required>
                                            </div>
                                            
                                            <div class="mb-3">
                                                <label class="form-label">Payment Method</label>
                                                <select class="form-select" name="payment_method" required>
                                                    <option value="online">Online Payment</option>
                                                    <option value="card">Credit/Debit Card</option>
                                                    <option value="bank_transfer">Bank Transfer</option>
                                                    <option value="cash">Cash</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" name="make_payment" class="btn btn-primary">Make Payment</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <p class="text-muted mb-0">No fees assigned.</p>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Payment History -->
    <div class="card">
        <div class="card-header">
            <i class="fas fa-history me-2"></i>Payment History
        </div>
        <div class="card-body">
            <?php if ($payments->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table custom-table">
                    <thead>
                        <tr>
                            <th>Receipt No</th>
                            <th>Fee Type</th>
                            <th>Amount</th>
                            <th>Method</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($payment = $payments->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($payment['receipt_number']); ?></td>
                            <td><?php echo htmlspecialchars($payment['category_name']); ?></td>
                            <td>₹<?php echo number_format($payment['amount_paid'], 2); ?></td>
                            <td><?php echo ucwords(str_replace('_', ' ', $payment['payment_method'])); ?></td>
                            <td><?php echo date('M d, Y', strtotime($payment['payment_date'])); ?></td>
                            <td>
                                <a href="download-receipt.php?payment_id=<?php echo $payment['payment_id']; ?>" class="btn btn-sm btn-info" target="_blank">
                                    <i class="fas fa-download me-1"></i>Download
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <p class="text-muted mb-0">No payment history.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
