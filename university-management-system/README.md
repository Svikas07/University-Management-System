# University Management System

A comprehensive web-based University Management System built with PHP and MySQL. This system provides role-based access control for Administrators, Faculty, and Students with modules for managing all aspects of university operations.

## Features

### 1. User Management Module
- Role-based access control (Admin, Faculty, Student)
- Secure login/logout with password hashing
- Password recovery functionality
- User profile management
- Account status management (active/inactive/suspended)
- Login attempt tracking and account locking

### 2. Student Management Module
- New student admissions with unique ID generation
- Detailed student records (personal info, contact details, academic history)
- Student progress tracking across semesters
- Guardian and emergency contact information
- Scholarship status tracking

### 3. Faculty Management Module
- Faculty profile management
- Specializations and qualifications tracking
- Course assignments and scheduling
- Workload management
- Department assignments

### 4. Course & Department Module
- Department management (CRUD operations)
- Course management with prerequisites
- Program management (Bachelor, Master, PhD, etc.)
- Credit and semester configuration
- Course enrollment management

### 5. Attendance Management Module
- Daily attendance recording by faculty
- Real-time attendance percentage viewing for students
- Low attendance alerts
- Attendance reports and statistics

### 6. Examination & Grading Module
- Exam scheduling and management
- Hall ticket generation
- Marks entry and grade calculation
- Automated SGPA/CGPA calculation
- Digital result publication
- Grading scale configuration

### 7. Fee Management Module
- Fee structure management by program and category
- Student fee assignment
- Payment tracking and receipt generation
- Late fee calculation
- Pending fee alerts

### 8. Admin Dashboard & Reports
- High-level summary statistics
- Financial overview and reports
- System activity logs
- Enrollment analytics
- Quick action shortcuts

## Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache/Nginx web server
- Modern web browser

## Installation

### Step 1: Clone or Download the Project
```bash
cd /var/www/html
git clone <repository-url> university-management-system
```

### Step 2: Create Database
1. Open phpMyAdmin or MySQL command line
2. Create a new database named `university_management`
3. Import the SQL file:
```bash
mysql -u root -p university_management < database/university_db.sql
```

### Step 3: Configure Database Connection
Edit the file `includes/db_config.php` and update the database credentials:
```php
define('DB_HOST', 'localhost');
define('DB_USERNAME', 'your_username');
define('DB_PASSWORD', 'your_password');
define('DB_NAME', 'university_management');
```

### Step 4: Set Permissions
```bash
chmod -R 755 /var/www/html/university-management-system
chmod -R 777 /var/www/html/university-management-system/uploads
```

### Step 5: Access the Application
Open your web browser and navigate to:
```
http://localhost/university-management-system/
```

## Default Login Credentials

### Admin Account
- **Username:** admin
- **Password:** admin123

*Note: Change the default password after first login for security.*

## Project Structure

```
university-management-system/
├── assets/
│   ├── css/           # Stylesheets
│   ├── js/            # JavaScript files
│   └── images/        # Image assets
├── database/
│   └── university_db.sql  # Database schema and initial data
├── includes/
│   ├── db_config.php  # Database configuration
│   ├── auth.php       # Authentication functions
│   ├── header.php     # Header template
│   └── footer.php     # Footer template
├── modules/
│   ├── user/          # User Management Module
│   ├── student/       # Student Management Module
│   ├── faculty/       # Faculty Management Module
│   ├── course/        # Course & Department Module
│   ├── attendance/    # Attendance Management Module
│   ├── examination/   # Examination & Grading Module
│   ├── fee/           # Fee Management Module
│   └── admin/         # Admin Dashboard & Reports
├── uploads/           # Uploaded files (profile images, etc.)
├── index.php          # Main dashboard
└── README.md          # This file
```

## Database Schema

The system includes the following main tables:

### Core Tables
- `users` - User accounts and authentication
- `user_profiles` - User personal information
- `system_logs` - System activity tracking

### Academic Tables
- `departments` - Department information
- `programs` - Academic programs
- `courses` - Course catalog
- `course_prerequisites` - Course prerequisite relationships

### User Type Tables
- `students` - Student records
- `student_enrollment_history` - Academic history
- `faculty` - Faculty records
- `faculty_course_assignments` - Teaching assignments
- `faculty_workload` - Workload tracking

### Academic Operations
- `course_enrollments` - Student course registrations
- `attendance_records` - Daily attendance
- `attendance_alerts` - Low attendance notifications
- `exams` - Examination schedule
- `exam_types` - Exam type configuration
- `marks` - Student marks/grades
- `grading_scale` - Grade configuration
- `semester_results` - SGPA records
- `cgpa_history` - CGPA tracking

### Financial Tables
- `fee_categories` - Fee type categories
- `fee_structures` - Fee configuration
- `student_fees` - Individual student fees
- `fee_payments` - Payment records
- `fee_receipts` - Digital receipts

## User Roles and Permissions

### Administrator
- Full system access
- User management
- Department and course management
- Fee structure configuration
- Report generation
- System configuration

### Faculty
- View assigned courses
- Mark attendance
- Enter marks
- View student profiles
- Manage personal profile

### Student
- View personal profile
- View attendance
- View results
- View and pay fees
- Download hall tickets

## Security Features

- Password hashing using bcrypt
- Session management
- CSRF protection
- SQL injection prevention (prepared statements)
- XSS protection (output encoding)
- Login attempt limiting
- Account locking
- Activity logging

## Browser Compatibility

- Chrome 80+
- Firefox 75+
- Safari 13+
- Edge 80+

## Contributing

1. Fork the repository
2. Create a feature branch
3. Commit your changes
4. Push to the branch
5. Create a Pull Request

## License

This project is licensed under the MIT License.

## Support

For support, please contact the system administrator or create an issue in the repository.

## Acknowledgments

- Bootstrap 5 for UI components
- Font Awesome for icons
- Google Fonts for typography
