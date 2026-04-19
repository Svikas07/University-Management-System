<?php
/**
 * Download Fee Receipt
 * Fee Management Module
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
$studentResult = $studentStmt->get_result()->fetch_assoc();
$studentId = $studentResult['student_id'];
$studentStmt->close();

// Get receipt details
$paymentId = intval($_GET['payment_id'] ?? 0);

$receiptSql = "SELECT fp.*, sf.amount, fc.category_name, pr.program_name, 
               sp.first_name, sp.last_name, s.student_code, s.enrollment_number
               FROM fee_payments fp
               JOIN student_fees sf ON fp.student_fee_id = sf.student_fee_id
               JOIN fee_structures fs ON sf.fee_structure_id = fs.fee_structure_id
               JOIN fee_categories fc ON fs.category_id = fc.category_id
               JOIN programs pr ON fs.program_id = pr.program_id
               JOIN students s ON sf.student_id = s.student_id
               JOIN user_profiles sp ON s.user_id = sp.user_id
               WHERE fp.payment_id = ? AND sf.student_id = ?";

$receiptStmt = $conn->prepare($receiptSql);
$receiptStmt->bind_param("ii", $paymentId, $studentId);
$receiptStmt->execute();
$receipt = $receiptStmt->get_result()->fetch_assoc();
$receiptStmt->close();

if (!$receipt) {
    die('Receipt not found.');
}

closeDBConnection($conn);

// Generate HTML for receipt
$html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Fee Receipt - ' . $receipt['receipt_number'] . '</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f5f5f5;
        }
        .receipt-container {
            max-width: 800px;
            margin: 0 auto;
            background-color: white;
            padding: 40px;
            border: 2px solid #333;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .header {
            text-align: center;
            border-bottom: 3px solid #333;
            padding-bottom: 20px;
            margin-bottom: 20px;
        }
        .header h1 {
            margin: 0;
            color: #333;
            font-size: 28px;
        }
        .header p {
            margin: 5px 0;
            color: #666;
        }
        .receipt-number {
            text-align: right;
            margin-bottom: 20px;
            font-weight: bold;
            color: #333;
        }
        .student-info {
            margin-bottom: 30px;
            border: 1px solid #ddd;
            padding: 15px;
            background-color: #f9f9f9;
        }
        .student-info h3 {
            margin-top: 0;
            color: #333;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #eee;
        }
        .info-row:last-child {
            border-bottom: none;
        }
        .info-label {
            font-weight: bold;
            color: #555;
        }
        .info-value {
            text-align: right;
            color: #333;
        }
        .payment-details {
            margin-bottom: 30px;
        }
        .payment-details h3 {
            color: #333;
            margin-bottom: 15px;
        }
        .payment-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .payment-table th {
            background-color: #333;
            color: white;
            padding: 12px;
            text-align: left;
            font-weight: bold;
        }
        .payment-table td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
        }
        .payment-table tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        .total-row {
            background-color: #e8e8e8;
            font-weight: bold;
            font-size: 16px;
        }
        .total-row td {
            padding: 15px 12px;
            border-top: 2px solid #333;
            border-bottom: 2px solid #333;
        }
        .footer {
            text-align: center;
            margin-top: 40px;
            padding-top: 20px;
            border-top: 2px solid #ddd;
            color: #666;
            font-size: 12px;
        }
        .print-button {
            text-align: center;
            margin: 20px 0;
        }
        .print-button button {
            padding: 10px 30px;
            font-size: 14px;
            background-color: #333;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        .print-button button:hover {
            background-color: #555;
        }
        @media print {
            body {
                background-color: white;
                padding: 0;
            }
            .receipt-container {
                box-shadow: none;
                border: 1px solid #333;
            }
            .print-button {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="receipt-container">
        <div class="header">
            <h1>UNIVERSITY MANAGEMENT SYSTEM</h1>
            <p>Fee Payment Receipt</p>
        </div>
        
        <div class="receipt-number">
            Receipt #: ' . htmlspecialchars($receipt['receipt_number']) . '
        </div>
        
        <div class="student-info">
            <h3>Student Information</h3>
            <div class="info-row">
                <span class="info-label">Name:</span>
                <span class="info-value">' . htmlspecialchars($receipt['first_name'] . ' ' . $receipt['last_name']) . '</span>
            </div>
            <div class="info-row">
                <span class="info-label">Student Code:</span>
                <span class="info-value">' . htmlspecialchars($receipt['student_code']) . '</span>
            </div>
            <div class="info-row">
                <span class="info-label">Enrollment Number:</span>
                <span class="info-value">' . htmlspecialchars($receipt['enrollment_number']) . '</span>
            </div>
            <div class="info-row">
                <span class="info-label">Program:</span>
                <span class="info-value">' . htmlspecialchars($receipt['program_name']) . '</span>
            </div>
        </div>
        
        <div class="payment-details">
            <h3>Payment Details</h3>
            <table class="payment-table">
                <thead>
                    <tr>
                        <th>Description</th>
                        <th>Category</th>
                        <th>Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>' . htmlspecialchars($receipt['category_name']) . '</td>
                        <td>' . htmlspecialchars($receipt['program_name']) . '</td>
                        <td style="text-align: right;">₹' . number_format($receipt['amount'], 2) . '</td>
                    </tr>
                    <tr class="total-row">
                        <td colspan="2">Amount Paid</td>
                        <td style="text-align: right;">₹' . number_format($receipt['amount_paid'], 2) . '</td>
                    </tr>
                </tbody>
            </table>
        </div>
        
        <div class="student-info">
            <h3>Transaction Information</h3>
            <div class="info-row">
                <span class="info-label">Payment Method:</span>
                <span class="info-value">' . ucwords(str_replace('_', ' ', htmlspecialchars($receipt['payment_method']))) . '</span>
            </div>
            <div class="info-row">
                <span class="info-label">Payment Date:</span>
                <span class="info-value">' . date('d-m-Y', strtotime($receipt['payment_date'])) . '</span>
            </div>
            <div class="info-row">
                <span class="info-label">Date & Time Generated:</span>
                <span class="info-value">' . date('d-m-Y H:i:s') . '</span>
            </div>
        </div>
        
        <div class="footer">
            <p>This is an electronically generated receipt. No signature required.</p>
            <p>For queries, please contact the Finance Department.</p>
            <p>&copy; ' . date('Y') . ' University Management System. All rights reserved.</p>
        </div>
    </div>
    
    <div class="print-button">
        <button onclick="window.print();">Print Receipt</button>
    </div>
</body>
</html>';

// Output as HTML
header('Content-Type: text/html; charset=utf-8');
echo $html;
?>
