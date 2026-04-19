<?php
/**
 * Header Template
 * University Management System
 */

// Include authentication
require_once __DIR__ . '/auth.php';

// Get current page for active menu highlighting
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
$currentModule = basename(dirname($_SERVER['PHP_SELF']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - ' : ''; ?>University Management System</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Custom CSS -->
    <style>
        :root {
            --primary-color: #4e73df;
            --secondary-color: #858796;
            --success-color: #1cc88a;
            --info-color: #36b9cc;
            --warning-color: #f6c23e;
            --danger-color: #e74a3b;
            --light-color: #f8f9fc;
            --dark-color: #5a5c69;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f8f9fc;
            min-height: 100vh;
        }
        
        /* Sidebar Styles */
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, var(--primary-color) 0%, #224abe 100%);
            color: white;
            position: fixed;
            left: 0;
            top: 0;
            width: 250px;
            z-index: 1000;
            transition: all 0.3s ease;
        }
        
        .sidebar.collapsed {
            width: 70px;
        }
        
        .sidebar-brand {
            padding: 1.5rem 1rem;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .sidebar-brand h4 {
            font-weight: 700;
            margin: 0;
            font-size: 1.1rem;
        }
        
        .sidebar-brand i {
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }
        
        .sidebar-menu {
            padding: 1rem 0;
        }
        
        .sidebar-menu a {
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            padding: 0.8rem 1.5rem;
            display: flex;
            align-items: center;
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
        }
        
        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            color: white;
            background: rgba(255,255,255,0.1);
            border-left-color: white;
        }
        
        .sidebar-menu i {
            width: 25px;
            margin-right: 10px;
            font-size: 1rem;
        }
        
        .sidebar-menu span {
            font-size: 0.9rem;
        }
        
        .sidebar.collapsed .sidebar-menu span,
        .sidebar.collapsed .sidebar-brand h4 {
            display: none;
        }
        
        /* Main Content */
        .main-content {
            margin-left: 250px;
            transition: all 0.3s ease;
        }
        
        .sidebar.collapsed + .main-content {
            margin-left: 70px;
        }
        
        /* Top Navbar */
        .top-navbar {
            background: white;
            padding: 1rem 1.5rem;
            box-shadow: 0 0.15rem 1.75rem rgba(58, 59, 69, 0.15);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .toggle-sidebar {
            background: none;
            border: none;
            color: var(--secondary-color);
            font-size: 1.2rem;
            cursor: pointer;
        }
        
        .user-dropdown {
            display: flex;
            align-items: center;
            cursor: pointer;
        }
        
        .user-dropdown img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            margin-right: 10px;
            object-fit: cover;
        }
        
        .user-dropdown .user-info {
            text-align: right;
        }
        
        .user-dropdown .user-name {
            font-weight: 600;
            color: var(--dark-color);
            font-size: 0.9rem;
        }
        
        .user-dropdown .user-role {
            color: var(--secondary-color);
            font-size: 0.75rem;
            text-transform: uppercase;
        }
        
        /* Content Area */
        .content-area {
            padding: 1.5rem;
        }
        
        /* Cards */
        .card {
            border: none;
            border-radius: 0.5rem;
            box-shadow: 0 0.15rem 1.75rem rgba(58, 59, 69, 0.1);
            margin-bottom: 1.5rem;
        }
        
        .card-header {
            background: white;
            border-bottom: 1px solid #e3e6f0;
            padding: 1rem 1.25rem;
            font-weight: 600;
            color: var(--primary-color);
        }
        
        .card-header i {
            margin-right: 0.5rem;
        }
        
        /* Dashboard Stats Cards */
        .stat-card {
            border-left: 4px solid;
            padding: 1.5rem;
        }
        
        .stat-card.primary { border-left-color: var(--primary-color); }
        .stat-card.success { border-left-color: var(--success-color); }
        .stat-card.info { border-left-color: var(--info-color); }
        .stat-card.warning { border-left-color: var(--warning-color); }
        .stat-card.danger { border-left-color: var(--danger-color); }
        
        .stat-card .stat-label {
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            color: var(--primary-color);
            margin-bottom: 0.25rem;
        }
        
        .stat-card .stat-value {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--dark-color);
        }
        
        .stat-card .stat-icon {
            font-size: 2rem;
            opacity: 0.3;
        }
        
        /* Tables */
        .table-container {
            background: white;
            border-radius: 0.5rem;
            overflow: hidden;
        }
        
        .custom-table {
            width: 100%;
            margin-bottom: 0;
        }
        
        .custom-table th {
            background: var(--primary-color);
            color: white;
            font-weight: 600;
            font-size: 0.8rem;
            text-transform: uppercase;
            padding: 1rem;
            border: none;
        }
        
        .custom-table td {
            padding: 1rem;
            vertical-align: middle;
            border-bottom: 1px solid #e3e6f0;
        }
        
        .custom-table tbody tr:hover {
            background: #f8f9fc;
        }
        
        /* Buttons */
        .btn {
            font-weight: 500;
            padding: 0.5rem 1rem;
            border-radius: 0.35rem;
            transition: all 0.3s ease;
        }
        
        .btn-primary {
            background: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-primary:hover {
            background: #224abe;
            border-color: #224abe;
        }
        
        /* Forms */
        .form-label {
            font-weight: 500;
            color: var(--dark-color);
            font-size: 0.9rem;
        }
        
        .form-control {
            border-radius: 0.35rem;
            border: 1px solid #d1d3e2;
            padding: 0.75rem;
        }
        
        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(78, 115, 223, 0.25);
        }
        
        /* Alerts */
        .alert {
            border-radius: 0.35rem;
            border: none;
        }
        
        /* Badges */
        .badge {
            padding: 0.5em 0.75em;
            font-weight: 500;
        }
        
        /* Login Page */
        .login-page {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, var(--primary-color) 0%, #224abe 100%);
        }
        
        .login-card {
            background: white;
            border-radius: 1rem;
            box-shadow: 0 1rem 3rem rgba(0,0,0,0.2);
            overflow: hidden;
            width: 100%;
            max-width: 450px;
        }
        
        .login-header {
            background: var(--primary-color);
            color: white;
            padding: 2rem;
            text-align: center;
        }
        
        .login-header i {
            font-size: 3rem;
            margin-bottom: 1rem;
        }
        
        .login-body {
            padding: 2rem;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                width: 70px;
            }
            
            .sidebar .sidebar-menu span,
            .sidebar .sidebar-brand h4 {
                display: none;
            }
            
            .main-content {
                margin-left: 70px;
            }
        }
        
        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .fade-in {
            animation: fadeIn 0.3s ease;
        }
    </style>
    
    <?php if (isset($extraCSS)): ?>
    <?php echo $extraCSS; ?>
    <?php endif; ?>
</head>
<body>
    <?php if (isLoggedIn()): ?>
    <!-- Sidebar -->
    <nav class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <i class="fas fa-university"></i>
            <h4>University<br>Management</h4>
        </div>
        
        <div class="sidebar-menu">
            <!-- Dashboard -->
            <a href="/university-management-system/index.php" class="<?php echo $currentPage == 'index' ? 'active' : ''; ?>">
                <i class="fas fa-tachometer-alt"></i>
                <span>Dashboard</span>
            </a>
            
            <?php if (isAdmin()): ?>
            <!-- Admin Menu -->
            <a href="/university-management-system/modules/admin/dashboard.php" class="<?php echo $currentModule == 'admin' ? 'active' : ''; ?>">
                <i class="fas fa-user-shield"></i>
                <span>Admin Panel</span>
            </a>
            <a href="/university-management-system/modules/user/manage.php" class="<?php echo $currentPage == 'manage' && $currentModule == 'user' ? 'active' : ''; ?>">
                <i class="fas fa-users-cog"></i>
                <span>User Management</span>
            </a>
            <?php endif; ?>
            
            <!-- Student Management -->
            <?php if (isAdmin() || isFaculty()): ?>
            <a href="/university-management-system/modules/student/list.php" class="<?php echo $currentModule == 'student' ? 'active' : ''; ?>">
                <i class="fas fa-user-graduate"></i>
                <span>Students</span>
            </a>
            <?php endif; ?>
            
            <?php if (isStudent()): ?>
            <a href="/university-management-system/modules/student/profile.php" class="<?php echo $currentModule == 'student' ? 'active' : ''; ?>">
                <i class="fas fa-user-graduate"></i>
                <span>My Profile</span>
            </a>
            <a href="/university-management-system/modules/student/enroll-course.php" class="<?php echo $currentPage == 'enroll-course' ? 'active' : ''; ?>">
                <i class="fas fa-book-open"></i>
                <span>Enroll Courses</span>
            </a>
            <?php endif; ?>
            
            <!-- Faculty Management -->
            <?php if (isAdmin()): ?>
            <a href="/university-management-system/modules/faculty/list.php" class="<?php echo $currentModule == 'faculty' ? 'active' : ''; ?>">
                <i class="fas fa-chalkboard-teacher"></i>
                <span>Faculty</span>
            </a>
            <?php endif; ?>
            
            <?php if (isFaculty()): ?>
            <a href="/university-management-system/modules/faculty/profile.php" class="<?php echo $currentModule == 'faculty' ? 'active' : ''; ?>">
                <i class="fas fa-chalkboard-teacher"></i>
                <span>My Profile</span>
            </a>
            <?php endif; ?>
            
            <!-- Course & Department -->
            <?php if (isAdmin()): ?>
            <a href="/university-management-system/modules/course/departments.php" class="<?php echo $currentModule == 'course' ? 'active' : ''; ?>">
                <i class="fas fa-building"></i>
                <span>Departments</span>
            </a>
            <a href="/university-management-system/modules/course/courses.php" class="<?php echo $currentPage == 'courses' ? 'active' : ''; ?>">
                <i class="fas fa-book"></i>
                <span>Courses</span>
            </a>
            <?php endif; ?>
            
            <!-- Attendance -->
            <?php if (isFaculty()): ?>
            <a href="/university-management-system/modules/attendance/mark.php" class="<?php echo $currentModule == 'attendance' ? 'active' : ''; ?>">
                <i class="fas fa-clipboard-check"></i>
                <span>Mark Attendance</span>
            </a>
            <?php endif; ?>
            
            <?php if (isStudent()): ?>
            <a href="/university-management-system/modules/attendance/view.php" class="<?php echo $currentModule == 'attendance' ? 'active' : ''; ?>">
                <i class="fas fa-clipboard-check"></i>
                <span>My Attendance</span>
            </a>
            <?php endif; ?>
            
            <!-- Examination -->
            <?php if (isAdmin() || isFaculty()): ?>
            <a href="/university-management-system/modules/examination/exams.php" class="<?php echo $currentModule == 'examination' ? 'active' : ''; ?>">
                <i class="fas fa-file-alt"></i>
                <span>Examinations</span>
            </a>
            <?php endif; ?>
            
            <?php if (isStudent()): ?>
            <a href="/university-management-system/modules/examination/results.php" class="<?php echo $currentModule == 'examination' ? 'active' : ''; ?>">
                <i class="fas fa-file-alt"></i>
                <span>My Results</span>
            </a>
            <?php endif; ?>
            
            <!-- Fee Management -->
            <?php if (isAdmin()): ?>
            <a href="/university-management-system/modules/fee/manage.php" class="<?php echo $currentModule == 'fee' ? 'active' : ''; ?>">
                <i class="fas fa-money-bill-wave"></i>
                <span>Fee Management</span>
            </a>
            <?php endif; ?>
            
            <?php if (isStudent()): ?>
            <a href="/university-management-system/modules/fee/myfees.php" class="<?php echo $currentModule == 'fee' ? 'active' : ''; ?>">
                <i class="fas fa-money-bill-wave"></i>
                <span>My Fees</span>
            </a>
            <?php endif; ?>
            
            <!-- Profile -->
            <a href="/university-management-system/modules/user/profile.php" class="<?php echo $currentPage == 'profile' && $currentModule == 'user' ? 'active' : ''; ?>">
                <i class="fas fa-user-circle"></i>
                <span>My Account</span>
            </a>
            
            <!-- Logout -->
            <a href="/university-management-system/modules/user/logout.php">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </div>
    </nav>
    
    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Navbar -->
        <nav class="top-navbar">
            <button class="toggle-sidebar" id="toggleSidebar">
                <i class="fas fa-bars"></i>
            </button>
            
            <div class="dropdown">
                <div class="user-dropdown" data-bs-toggle="dropdown">
                    <img src="<?php echo $_SESSION['profile_image'] ?? '/university-management-system/assets/images/default-avatar.png'; ?>" alt="User">
                    <div class="user-info d-none d-md-block">
                        <div class="user-name"><?php echo htmlspecialchars(getCurrentUserName()); ?></div>
                        <div class="user-role"><?php echo ucfirst(getCurrentUserRole()); ?></div>
                    </div>
                    <i class="fas fa-chevron-down ms-2 text-muted"></i>
                </div>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="/university-management-system/modules/user/profile.php"><i class="fas fa-user me-2"></i>Profile</a></li>
                    <li><a class="dropdown-item" href="/university-management-system/modules/user/change-password.php"><i class="fas fa-key me-2"></i>Change Password</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item text-danger" href="/university-management-system/modules/user/logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                </ul>
            </div>
        </nav>
        
        <!-- Content Area -->
        <div class="content-area">
    <?php endif; ?>
