<?php
// COMMENT: Simulan ang session para macheck kung naka-login ang admin.
session_start();

// COMMENT: Kung hindi naka-login ang admin, ibalik sa login page.
if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit();
}

// COMMENT: Isama ang database connection.
require_once '../config/database.php';

$success = '';
$error = '';

// COMMENT: Kunin ang current admin details mula sa database (for demo, static muna)
$admin_username = $_SESSION['admin_username'] ?? 'admin';
$admin_email = 'admin@bayanaid.gov.ph'; // Ideally from database
$admin_last_login = $_SESSION['login_time'] ?? date('Y-m-d H:i:s');

// COMMENT: Handle password change
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    $current = $_POST['current_password'];
    $new = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];
    
    // COMMENT: Password validation
    $errors = [];
    
    // Check if current password is correct (in production, verify hash from database)
    if ($current !== 'admin123') {
        $errors[] = "Current password is incorrect";
    }
    
    // Check password length
    if (strlen($new) < 8) {
        $errors[] = "New password must be at least 8 characters long";
    }
    
    // Check if passwords match
    if ($new !== $confirm) {
        $errors[] = "New passwords do not match";
    }
    
    // Check password strength
    if (!preg_match('/[A-Z]/', $new)) {
        $errors[] = "Password must contain at least one uppercase letter";
    }
    if (!preg_match('/[a-z]/', $new)) {
        $errors[] = "Password must contain at least one lowercase letter";
    }
    if (!preg_match('/[0-9]/', $new)) {
        $errors[] = "Password must contain at least one number";
    }
    if (!preg_match('/[!@#$%^&*]/', $new)) {
        $errors[] = "Password must contain at least one special character (!@#$%^&*)";
    }
    
    // COMMENT: Kung walang errors, i-update ang password
    if (empty($errors)) {
        // In production, you would update the hashed password in database
        $success = "Password updated successfully!";
    } else {
        $error = implode("<br>", $errors);
    }
}

// COMMENT: Handle system settings update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_settings'])) {
    // COMMENT: I-save ang system settings (in production, save to database)
    $success = "System settings updated successfully!";
}

// COMMENT: Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $new_email = $_POST['email'];
    $new_username = $_POST['username'];
    
    // COMMENT: Validate email
    if (filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
        // In production, update database
        $success = "Profile updated successfully!";
    } else {
        $error = "Invalid email address";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - BayanAid Admin</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* COMMENT: Modern Settings Page Styles */
        :root {
            --sidebar-width: 280px;
            --card-shadow: 0 10px 30px rgba(0,0,0,0.1);
            --hover-shadow: 0 15px 40px rgba(52, 152, 219, 0.15);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f0f2f5;
        }
        
        /* COMMENT: Modern Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }
        
        ::-webkit-scrollbar-track {
            background: #f1f1f1;
        }
        
        ::-webkit-scrollbar-thumb {
            background: #3498db;
            border-radius: 10px;
        }
        
        /* COMMENT: Admin Layout */
        .admin-wrapper {
            display: flex;
            min-height: 100vh;
        }
        
        /* COMMENT: Sidebar Styles */
        .admin-sidebar {
            width: var(--sidebar-width);
            background: linear-gradient(180deg, #2c3e50 0%, #1e2b37 100%);
            color: white;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            box-shadow: 2px 0 20px rgba(0,0,0,0.1);
            z-index: 100;
        }
        
        .sidebar-header {
            padding: 2rem 1.5rem;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .sidebar-header i {
            font-size: 3rem;
            color: #3498db;
            margin-bottom: 1rem;
            animation: float 3s ease-in-out infinite;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }
        
        .sidebar-header h2 {
            font-size: 1.5rem;
            margin-bottom: 0.3rem;
        }
        
        .sidebar-header p {
            font-size: 0.9rem;
            opacity: 0.7;
        }
        
        .admin-menu {
            list-style: none;
            padding: 1.5rem 0;
        }
        
        .admin-menu li {
            margin-bottom: 0.3rem;
        }
        
        .admin-menu a {
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            padding: 0.9rem 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
        }
        
        .admin-menu a:hover,
        .admin-menu a.active {
            background: rgba(52, 152, 219, 0.2);
            color: white;
            border-left-color: #3498db;
        }
        
        .admin-menu a i {
            width: 20px;
            font-size: 1.2rem;
        }
        
        .sidebar-footer {
            position: absolute;
            bottom: 0;
            width: 100%;
            padding: 1.5rem;
            border-top: 1px solid rgba(255,255,255,0.1);
        }
        
        .sidebar-footer a {
            color: rgba(255,255,255,0.6);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.8rem;
            transition: all 0.3s ease;
        }
        
        .sidebar-footer a:hover {
            color: #e74c3c;
            transform: translateX(5px);
        }
        
        /* COMMENT: Main Content */
        .admin-main {
            flex: 1;
            margin-left: var(--sidebar-width);
            padding: 2rem;
        }
        
        /* COMMENT: Top Bar */
        .top-bar {
            background: white;
            padding: 1.5rem 2rem;
            border-radius: 15px;
            box-shadow: var(--card-shadow);
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            animation: slideInDown 0.5s ease;
        }
        
        @keyframes slideInDown {
            from {
                transform: translateY(-20px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
        
        .page-title h1 {
            font-size: 2rem;
            color: #2c3e50;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .page-title p {
            color: #7f8c8d;
            font-size: 1rem;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .user-avatar {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #3498db, #2980b9);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
        }
        
        /* COMMENT: Settings Grid */
        .settings-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
        }
        
        @media (max-width: 1200px) {
            .settings-grid {
                grid-template-columns: 1fr;
            }
        }
        
        /* COMMENT: Settings Card */
        .settings-card {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: var(--card-shadow);
            transition: all 0.3s ease;
            animation: fadeInUp 0.5s ease;
        }
        
        .settings-card:hover {
            box-shadow: var(--hover-shadow);
        }
        
        @keyframes fadeInUp {
            from {
                transform: translateY(20px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
        
        .card-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #f0f2f5;
        }
        
        .card-header i {
            font-size: 2rem;
            color: #3498db;
            background: #e8f0fe;
            padding: 1rem;
            border-radius: 12px;
        }
        
        .card-header h2 {
            color: #2c3e50;
            font-size: 1.3rem;
        }
        
        .card-header p {
            color: #7f8c8d;
            font-size: 0.9rem;
        }
        
        /* COMMENT: Form Styles */
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #2c3e50;
            font-weight: 500;
        }
        
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 1rem;
            border: 2px solid #e0e7ff;
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 0 4px rgba(52, 152, 219, 0.1);
        }
        
        .form-group input:hover,
        .form-group select:hover {
            border-color: #3498db;
        }
        
        .input-with-icon {
            position: relative;
        }
        
        .input-with-icon input {
            padding-left: 45px;
        }
        
        .input-with-icon i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #7f8c8d;
        }
        
        /* COMMENT: Password Strength Meter */
        .password-strength {
            margin-top: 0.5rem;
        }
        
        .strength-bar {
            height: 5px;
            background: #f0f2f5;
            border-radius: 5px;
            overflow: hidden;
            margin-bottom: 0.3rem;
        }
        
        .strength-fill {
            height: 100%;
            width: 0;
            transition: width 0.3s ease, background 0.3s ease;
        }
        
        .strength-text {
            font-size: 0.85rem;
            color: #7f8c8d;
        }
        
        .strength-weak { background: #e74c3c; width: 25%; }
        .strength-fair { background: #f39c12; width: 50%; }
        .strength-good { background: #3498db; width: 75%; }
        .strength-strong { background: #27ae60; width: 100%; }
        
        /* COMMENT: Password Requirements */
        .password-requirements {
            margin-top: 1rem;
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 10px;
        }
        
        .requirement {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: #7f8c8d;
            font-size: 0.9rem;
            margin-bottom: 0.3rem;
        }
        
        .requirement i {
            font-size: 0.8rem;
        }
        
        .requirement.met {
            color: #27ae60;
        }
        
        .requirement.met i {
            color: #27ae60;
        }
        
        /* COMMENT: Toggle Switch */
        .toggle-switch {
            position: relative;
            display: inline-block;
            width: 60px;
            height: 34px;
        }
        
        .toggle-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        
        .toggle-slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: .3s;
            border-radius: 34px;
        }
        
        .toggle-slider:before {
            position: absolute;
            content: "";
            height: 26px;
            width: 26px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .3s;
            border-radius: 50%;
        }
        
        input:checked + .toggle-slider {
            background-color: #3498db;
        }
        
        input:checked + .toggle-slider:before {
            transform: translateX(26px);
        }
        
        /* COMMENT: Setting Items */
        .setting-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 0;
            border-bottom: 1px solid #f0f2f5;
        }
        
        .setting-item:last-child {
            border-bottom: none;
        }
        
        .setting-info h4 {
            color: #2c3e50;
            margin-bottom: 0.3rem;
        }
        
        .setting-info p {
            color: #7f8c8d;
            font-size: 0.9rem;
        }
        
        /* COMMENT: Alert Messages */
        .alert {
            padding: 1rem 1.5rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.8rem;
            animation: slideIn 0.3s ease;
        }
        
        @keyframes slideIn {
            from {
                transform: translateY(-20px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .alert i {
            font-size: 1.2rem;
        }
        
        /* COMMENT: Button Styles */
        .btn {
            padding: 1rem 2rem;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(52, 152, 219, 0.3);
        }
        
        .btn-secondary {
            background: #95a5a6;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #7f8c8d;
        }
        
        .btn-danger {
            background: #e74c3c;
            color: white;
        }
        
        .btn-danger:hover {
            background: #c0392b;
        }
        
        .form-actions {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }
        
        /* COMMENT: Info Box */
        .info-box {
            background: #e8f0fe;
            border-left: 4px solid #3498db;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
        }
        
        .info-box h4 {
            color: #2c3e50;
            margin-bottom: 0.5rem;
        }
        
        .info-box p {
            color: #7f8c8d;
            font-size: 0.95rem;
        }
        
        /* COMMENT: Responsive */
        @media (max-width: 768px) {
            .admin-sidebar {
                transform: translateX(-100%);
            }
            
            .admin-main {
                margin-left: 0;
            }
            
            .top-bar {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }
            
            .form-actions {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="admin-wrapper">
        <!-- COMMENT: Admin Sidebar - laging visible sa kaliwa. -->
        <div class="admin-sidebar">
            <div class="sidebar-header">
                <i class="fas fa-hand-holding-heart"></i>
                <h2>BayanAid</h2>
                <p>Barangay Manggahan</p>
            </div>
            
            <!-- COMMENT: Mga menu items sa sidebar. Naka-highlight ang Settings dahil active page ito. -->
            <ul class="admin-menu">
                <li><a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="manage.php"><i class="fas fa-list"></i> Manage Complaints</a></li>
                <li><a href="reports.php"><i class="fas fa-chart-bar"></i> Reports</a></li>
                <li><a href="settings.php" class="active"><i class="fas fa-cog"></i> Settings</a></li>
            </ul>
            
            <div class="sidebar-footer">
                <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
        
        <!-- COMMENT: Main content area - dito makikita ang settings. -->
        <div class="admin-main">
            <!-- Top Bar -->
            <div class="top-bar">
                <div class="page-title">
                    <h1><i class="fas fa-cog"></i> Settings</h1>
                    <p>Configure your system preferences</p>
                </div>
                <div class="user-info">
                    <div class="user-avatar">
                        <i class="fas fa-user-shield"></i>
                    </div>
                </div>
            </div>
            
            <!-- COMMENT: Ipapakita ang success/error messages. -->
            <?php if($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <?php if($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <!-- COMMENT: Settings Grid -->
            <div class="settings-grid">
                <!-- Profile Settings -->
                <div class="settings-card">
                    <div class="card-header">
                        <i class="fas fa-user-circle"></i>
                        <div>
                            <h2>Profile Settings</h2>
                            <p>Update your personal information</p>
                        </div>
                    </div>
                    
                    <form method="POST" action="">
                        <div class="form-group">
                            <label for="username">Username</label>
                            <div class="input-with-icon">
                                <i class="fas fa-user"></i>
                                <input type="text" id="username" name="username" 
                                       value="<?php echo htmlspecialchars($admin_username); ?>" required>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <div class="input-with-icon">
                                <i class="fas fa-envelope"></i>
                                <input type="email" id="email" name="email" 
                                       value="<?php echo htmlspecialchars($admin_email); ?>" required>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="full_name">Full Name</label>
                            <div class="input-with-icon">
                                <i class="fas fa-id-card"></i>
                                <input type="text" id="full_name" name="full_name" 
                                       value="Barangay Admin" required>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" name="update_profile" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save Changes
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- Password Settings -->
                <div class="settings-card">
                    <div class="card-header">
                        <i class="fas fa-lock"></i>
                        <div>
                            <h2>Change Password</h2>
                            <p>Update your password regularly</p>
                        </div>
                    </div>
                    
                    <div class="info-box">
                        <h4><i class="fas fa-info-circle"></i> Password Requirements</h4>
                        <p>Minimum 8 characters with at least one uppercase, one lowercase, one number, and one special character.</p>
                    </div>
                    
                    <form method="POST" action="" id="passwordForm">
                        <div class="form-group">
                            <label for="current_password">Current Password</label>
                            <div class="input-with-icon">
                                <i class="fas fa-lock"></i>
                                <input type="password" id="current_password" name="current_password" 
                                       placeholder="Enter current password" required>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="new_password">New Password</label>
                            <div class="input-with-icon">
                                <i class="fas fa-key"></i>
                                <input type="password" id="new_password" name="new_password" 
                                       placeholder="Enter new password" required>
                            </div>
                            
                            <!-- COMMENT: Password Strength Meter -->
                            <div class="password-strength" id="passwordStrength">
                                <div class="strength-bar">
                                    <div class="strength-fill" id="strengthFill"></div>
                                </div>
                                <span class="strength-text" id="strengthText">Enter password</span>
                            </div>
                            
                            <!-- COMMENT: Password Requirements -->
                            <div class="password-requirements" id="passwordRequirements">
                                <div class="requirement" id="req-length">
                                    <i class="fas fa-circle"></i> At least 8 characters
                                </div>
                                <div class="requirement" id="req-uppercase">
                                    <i class="fas fa-circle"></i> At least one uppercase letter
                                </div>
                                <div class="requirement" id="req-lowercase">
                                    <i class="fas fa-circle"></i> At least one lowercase letter
                                </div>
                                <div class="requirement" id="req-number">
                                    <i class="fas fa-circle"></i> At least one number
                                </div>
                                <div class="requirement" id="req-special">
                                    <i class="fas fa-circle"></i> At least one special character (!@#$%^&*)
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_password">Confirm New Password</label>
                            <div class="input-with-icon">
                                <i class="fas fa-check-circle"></i>
                                <input type="password" id="confirm_password" name="confirm_password" 
                                       placeholder="Confirm new password" required>
                            </div>
                            <div id="passwordMatch" style="font-size: 0.9rem; margin-top: 0.3rem;"></div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" name="change_password" class="btn btn-primary" id="submitBtn">
                                <i class="fas fa-key"></i> Update Password
                            </button>
                            <button type="reset" class="btn btn-secondary">
                                <i class="fas fa-undo"></i> Reset
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- System Settings -->
                <div class="settings-card">
                    <div class="card-header">
                        <i class="fas fa-globe"></i>
                        <div>
                            <h2>System Settings</h2>
                            <p>Configure system preferences</p>
                        </div>
                    </div>
                    
                    <form method="POST" action="">
                        <div class="setting-item">
                            <div class="setting-info">
                                <h4>Maintenance Mode</h4>
                                <p>Disable public access to the system</p>
                            </div>
                            <label class="toggle-switch">
                                <input type="checkbox" name="maintenance_mode">
                                <span class="toggle-slider"></span>
                            </label>
                        </div>
                        
                        <div class="setting-item">
                            <div class="setting-info">
                                <h4>Email Notifications</h4>
                                <p>Send email alerts for new complaints</p>
                            </div>
                            <label class="toggle-switch">
                                <input type="checkbox" name="email_notifications" checked>
                                <span class="toggle-slider"></span>
                            </label>
                        </div>
                        
                        <div class="setting-item">
                            <div class="setting-info">
                                <h4>SMS Notifications</h4>
                                <p>Send SMS alerts for urgent complaints</p>
                            </div>
                            <label class="toggle-switch">
                                <input type="checkbox" name="sms_notifications">
                                <span class="toggle-slider"></span>
                            </label>
                        </div>
                        
                        <div class="form-group">
                            <label for="language">System Language</label>
                            <select id="language" name="language">
                                <option value="en">English</option>
                                <option value="fil">Filipino</option>
                                <option value="ceb">Cebuano</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="items_per_page">Items Per Page</label>
                            <select id="items_per_page" name="items_per_page">
                                <option value="10">10</option>
                                <option value="20" selected>20</option>
                                <option value="50">50</option>
                                <option value="100">100</option>
                            </select>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" name="update_settings" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save Settings
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- Security Settings -->
                <div class="settings-card">
                    <div class="card-header">
                        <i class="fas fa-shield-alt"></i>
                        <div>
                            <h2>Security Settings</h2>
                            <p>Manage security preferences</p>
                        </div>
                    </div>
                    
                    <div class="setting-item">
                        <div class="setting-info">
                            <h4>Two-Factor Authentication</h4>
                            <p>Add an extra layer of security</p>
                        </div>
                        <label class="toggle-switch">
                            <input type="checkbox" name="two_factor">
                            <span class="toggle-slider"></span>
                        </label>
                    </div>
                    
                    <div class="setting-item">
                        <div class="setting-info">
                            <h4>Session Timeout</h4>
                            <p>Auto-logout after inactivity</p>
                        </div>
                        <select name="session_timeout" style="width: 100px; padding: 0.5rem;">
                            <option value="15">15 min</option>
                            <option value="30" selected>30 min</option>
                            <option value="60">1 hour</option>
                        </select>
                    </div>
                    
                    <div class="setting-item">
                        <div class="setting-info">
                            <h4>Login Attempts</h4>
                            <p>Maximum failed attempts before lockout</p>
                        </div>
                        <select name="login_attempts" style="width: 80px; padding: 0.5rem;">
                            <option value="3">3</option>
                            <option value="5" selected>5</option>
                            <option value="10">10</option>
                        </select>
                    </div>
                    
                    <div class="info-box" style="margin-top: 1rem;">
                        <h4>Last Login</h4>
                        <p><i class="fas fa-clock"></i> <?php echo $admin_last_login; ?></p>
                        <p><i class="fas fa-ip"></i> IP Address: <?php echo $_SERVER['REMOTE_ADDR']; ?></p>
                    </div>
                    
                    <div class="form-actions">
                        <button type="button" class="btn btn-danger" onclick="confirmLogoutAll()">
                            <i class="fas fa-sign-out-alt"></i> Logout All Devices
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // COMMENT: Password strength checker
        const passwordInput = document.getElementById('new_password');
        const strengthFill = document.getElementById('strengthFill');
        const strengthText = document.getElementById('strengthText');
        
        // Password requirement elements
        const reqLength = document.getElementById('req-length');
        const reqUppercase = document.getElementById('req-uppercase');
        const reqLowercase = document.getElementById('req-lowercase');
        const reqNumber = document.getElementById('req-number');
        const reqSpecial = document.getElementById('req-special');
        
        passwordInput.addEventListener('input', function() {
            const password = this.value;
            let strength = 0;
            
            // Check requirements
            const hasLength = password.length >= 8;
            const hasUppercase = /[A-Z]/.test(password);
            const hasLowercase = /[a-z]/.test(password);
            const hasNumber = /[0-9]/.test(password);
            const hasSpecial = /[!@#$%^&*]/.test(password);
            
            // Update requirement indicators
            updateRequirement(reqLength, hasLength);
            updateRequirement(reqUppercase, hasUppercase);
            updateRequirement(reqLowercase, hasLowercase);
            updateRequirement(reqNumber, hasNumber);
            updateRequirement(reqSpecial, hasSpecial);
            
            // Calculate strength
            if (hasLength) strength++;
            if (hasUppercase) strength++;
            if (hasLowercase) strength++;
            if (hasNumber) strength++;
            if (hasSpecial) strength++;
            
            // Update strength meter
            strengthFill.className = 'strength-fill';
            if (password.length === 0) {
                strengthFill.style.width = '0';
                strengthText.textContent = 'Enter password';
            } else if (strength <= 2) {
                strengthFill.classList.add('strength-weak');
                strengthText.textContent = 'Weak password';
            } else if (strength <= 3) {
                strengthFill.classList.add('strength-fair');
                strengthText.textContent = 'Fair password';
            } else if (strength <= 4) {
                strengthFill.classList.add('strength-good');
                strengthText.textContent = 'Good password';
            } else {
                strengthFill.classList.add('strength-strong');
                strengthText.textContent = 'Strong password';
            }
        });
        
        function updateRequirement(element, met) {
            if (met) {
                element.classList.add('met');
                element.querySelector('i').className = 'fas fa-check-circle';
            } else {
                element.classList.remove('met');
                element.querySelector('i').className = 'fas fa-circle';
            }
        }
        
        // COMMENT: Password match checker
        const confirmPassword = document.getElementById('confirm_password');
        const passwordMatch = document.getElementById('passwordMatch');
        const submitBtn = document.getElementById('submitBtn');
        
        function checkPasswordMatch() {
            const password = passwordInput.value;
            const confirm = confirmPassword.value;
            
            if (confirm.length === 0) {
                passwordMatch.innerHTML = '';
                submitBtn.disabled = false;
            } else if (password === confirm) {
                passwordMatch.innerHTML = '<i class="fas fa-check-circle" style="color: #27ae60;"></i> Passwords match';
                passwordMatch.style.color = '#27ae60';
                submitBtn.disabled = false;
            } else {
                passwordMatch.innerHTML = '<i class="fas fa-exclamation-circle" style="color: #e74c3c;"></i> Passwords do not match';
                passwordMatch.style.color = '#e74c3c';
                submitBtn.disabled = true;
            }
        }
        
        passwordInput.addEventListener('input', checkPasswordMatch);
        confirmPassword.addEventListener('input', checkPasswordMatch);
        
        // COMMENT: Confirm logout all devices
        function confirmLogoutAll() {
            if (confirm('Are you sure you want to logout all devices? This will end all active sessions except this one.')) {
                alert('Feature coming soon!');
            }
        }
        
        // COMMENT: Toggle switch animations
        document.querySelectorAll('.toggle-switch input').forEach(toggle => {
            toggle.addEventListener('change', function() {
                console.log(this.checked ? 'Enabled' : 'Disabled');
            });
        });
    </script>
</body>
</html>