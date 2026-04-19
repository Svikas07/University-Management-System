<?php
/**
 * Unauthorized Access Page
 * User Management Module
 */

require_once __DIR__ . '/../../includes/auth.php';

$pageTitle = 'Unauthorized Access';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - University Management System</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f8f9fc;
        }
        
        .unauthorized-container {
            text-align: center;
            padding: 40px;
        }
        
        .unauthorized-icon {
            font-size: 120px;
            color: #e74a3b;
            margin-bottom: 30px;
        }
        
        .unauthorized-title {
            font-size: 48px;
            font-weight: 700;
            color: #333;
            margin-bottom: 20px;
        }
        
        .unauthorized-message {
            font-size: 18px;
            color: #666;
            margin-bottom: 30px;
        }
        
        .btn-home {
            background: #4e73df;
            color: white;
            padding: 12px 30px;
            border-radius: 30px;
            font-weight: 500;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
        }
        
        .btn-home:hover {
            background: #224abe;
            color: white;
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <div class="unauthorized-container">
        <i class="fas fa-exclamation-triangle unauthorized-icon"></i>
        <h1 class="unauthorized-title">403</h1>
        <p class="unauthorized-message">
            Sorry, you don't have permission to access this page.<br>
            Please contact your administrator if you believe this is an error.
        </p>
        <a href="/university-management-system/index.php" class="btn-home">
            <i class="fas fa-home me-2"></i>Go to Dashboard
        </a>
    </div>
</body>
</html>
