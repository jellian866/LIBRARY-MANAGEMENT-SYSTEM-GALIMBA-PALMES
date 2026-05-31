SKSU Library Management System
A complete, fixed Library Management System for Sultan Kudarat State University built with PHP, MySQL, and modern CSS.
System Requirements
PHP 7.4 or higher
MySQL 5.7 or higher / MariaDB 10.2 or higher
Apache/Nginx web server
PDO PHP extension enabled
Installation Steps
1. Database Setup
Open your web browser
Navigate to: http://your-server/setup_database.php
The script will automatically:
Create the database skusu_library
Create all required tables
Insert sample data (books, members)
Create default admin user
2. Default Login Credentials
Username: admin
Password: admin123
3. File Structure
Place all files in your web server root directory:
plain
Copy
/
├── config.php              # Database configuration & helpers
├── index.php               # Login page
├── setup_database.php      # Database installer
├── dashboard.php           # Main dashboard
├── sidebar.php             # Navigation sidebar
├── books.php               # Book management
├── members.php             # Member management
├── circulation.php         # Borrow/Return system
├── fines.php               # Fine management
├── search.php              # Global search
├── reports.php             # Analytics & reports
├── users.php               # User management (admin only)
├── logout.php              # Logout handler
├── style.css               # Complete stylesheet
├── get_book.php            # AJAX: lookup book by ID/ISBN
├── get_book_details.php    # AJAX: get full book details
├── get_member.php          # AJAX: lookup member by ID
├── get_member_details.php  # AJAX: get full member details
└── get_user_details.php    # AJAX: get full user details
Features
Book Management
Add, edit, delete books
Track quantity and availability
ISBN support
Category and location tracking
Real-time search
Member Management
Add, edit, delete members
Member types: Student, Faculty, Staff
Status tracking: Active, Suspended, Inactive
Department assignment
Circulation (Borrow/Return)
Real-time member lookup by ID
Real-time book lookup by ID or ISBN
Automatic due date calculation (14 days)
Duplicate borrow prevention
Automatic fine calculation for overdue books (₱5/day)
Fine Management
Automatic fine generation on overdue returns
Manual fine payment recording
Payment status tracking
Total unpaid/collected statistics
Search
Search books by title, author, ISBN, category, location
Search members by name, ID, email, department, phone
Combined results view
Reports & Analytics
Monthly borrowing trends (Chart.js line chart)
Book category distribution (doughnut chart)
Member type distribution (pie chart)
Most popular books
Most active members
Fine summary
Print-friendly report view
User Management (Admin Only)
Role-based access: Admin, Librarian, Staff
Add, edit, delete users
Password hashing with bcrypt
Status management
Security Features
Password hashing with password_hash() / password_verify()
PDO prepared statements (SQL injection prevention)
XSS protection via htmlspecialchars()
Role-based access control
Session management
Input sanitization helper function
CSRF token generation helpers (ready for implementation)
Fixed Issues (from original code)
Login Failure: Fixed filename mismatches that prevented AJAX lookups
Book Edit Modal: Created get_book_details.php and implemented proper modal editing
Member Edit Modal: Fixed filename from get_member_detials.php to get_member_details.php
User Edit Modal: Fixed filename from get_users_detials.php to get_user_details.php
Book Lookup in Circulation: Removed incorrect status = 'available' check
Member Lookup: Fixed to search by member_id string instead of id integer
Database Schema: Added updated_at columns, proper foreign keys
UI/UX: Modern responsive design with improved navigation and feedback
Customization
Database Credentials
Edit config.php:
php
Copy
$host = 'localhost';
$dbname = 'skusu_library';
$username = 'root';
$password = '';
Fine Amount
Edit circulation.php line:
php
Copy
$fine_amount = $days_late * 5; // Change 5 to your rate
Borrow Duration
Edit circulation.php line:
php
Copy
$due_date = date('Y-m-d', strtotime('+14 days')); // Change 14 days
Troubleshooting
"Invalid username or password"
Run setup_database.php to ensure admin user exists
Check database connection in config.php
Verify MySQL is running
"Page not found" errors
Ensure all files are uploaded and filenames match exactly (case-sensitive on Linux).
Charts not loading
Reports page uses Chart.js CDN. Ensure internet connection is available, or download Chart.js locally.
License
This project is for educational use at Sultan Kudarat State University.
Support
For issues or questions, contact the system administrator.