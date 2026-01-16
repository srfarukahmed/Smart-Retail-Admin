<?php
// login.php - Admin Login Page
require_once 'config.php';

// Redirect to dashboard if already logged in
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit();
}

// Initialize variables
$error = '';
$success = '';
$username = '';

// Process login form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $remember = isset($_POST['remember']) ? true : false;
    
    // Validate input
    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password.';
    } else {
        try {
            // Check if user exists by username or email
            $sql = "SELECT * FROM admins WHERE (username = ? OR email = ?) AND is_active = 1";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$username, $username]);
            $admin = $stmt->fetch();
            
            if ($admin && password_verify($password, $admin['password_hash'])) {
                // Login successful - set session variables
                $_SESSION['admin_id'] = $admin['admin_id'];
                $_SESSION['username'] = $admin['username'];
                $_SESSION['full_name'] = $admin['full_name'];
                $_SESSION['email'] = $admin['email'];
                $_SESSION['logged_in'] = true;
                $_SESSION['login_time'] = time();
                
                // Update last login time
                $updateSql = "UPDATE admins SET last_login = NOW() WHERE admin_id = ?";
                $updateStmt = $pdo->prepare($updateSql);
                $updateStmt->execute([$admin['admin_id']]);
                
                // Create admin session record
                $session_id = session_id();
                $ip_address = $_SERVER['REMOTE_ADDR'];
                $user_agent = $_SERVER['HTTP_USER_AGENT'];
                
                $sessionSql = "INSERT INTO admin_sessions (session_id, admin_id, ip_address, user_agent) 
                               VALUES (?, ?, ?, ?)";
                $sessionStmt = $pdo->prepare($sessionSql);
                $sessionStmt->execute([$session_id, $admin['admin_id'], $ip_address, $user_agent]);
                
                // Log activity
                logActivity('login', 'Admin logged in successfully', 'admins', $admin['admin_id']);
                
                // Set cookie for "remember me" if checked
                if ($remember) {
                    $cookie_value = $admin['admin_id'] . ':' . hash('sha256', $admin['password_hash']);
                    setcookie('sris_remember', $cookie_value, time() + (86400 * 30), "/"); // 30 days
                }
                
                // Redirect to dashboard
                header('Location: dashboard.php');
                exit();
            } else {
                $error = 'Invalid username or password.';
                logActivity('failed_login', 'Failed login attempt for username: ' . $username);
            }
        } catch (PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SRIS | Admin Login</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        :root {
            --primary-color: #2c3e50;
            --secondary-color: #3498db;
            --accent-color: #2ecc71;
            --danger-color: #e74c3c;
            --light-color: #ecf0f1;
            --dark-color: #2c3e50;
            --shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        body {
            background-color: #f5f7fa;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            display: flex;
            width: 100%;
            max-width: 1200px;
            min-height: 700px;
            background-color: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: var(--shadow);
        }
        
        .left-section {
            flex: 1;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 50px 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        
        .right-section {
            flex: 1.2;
            padding: 50px 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        
        .logo {
            display: flex;
            align-items: center;
            margin-bottom: 40px;
        }
        
        .logo-icon {
            font-size: 36px;
            margin-right: 15px;
            color: var(--accent-color);
        }
        
        .logo-text {
            font-size: 28px;
            font-weight: 700;
        }
        
        .system-title {
            font-size: 40px;
            font-weight: 800;
            margin-bottom: 15px;
            line-height: 1.2;
        }
        
        .system-subtitle {
            font-size: 18px;
            opacity: 0.9;
            margin-bottom: 30px;
            line-height: 1.6;
        }
        
        .features-list {
            list-style-type: none;
            margin-top: 30px;
        }
        
        .features-list li {
            margin-bottom: 15px;
            display: flex;
            align-items: center;
        }
        
        .features-list i {
            margin-right: 12px;
            color: var(--accent-color);
            font-size: 18px;
        }
        
        .login-title {
            font-size: 32px;
            color: var(--primary-color);
            margin-bottom: 10px;
        }
        
        .login-subtitle {
            color: #7f8c8d;
            margin-bottom: 40px;
            font-size: 16px;
        }
        
        .login-form {
            width: 100%;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--primary-color);
        }
        
        .input-with-icon {
            position: relative;
        }
        
        .input-with-icon i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #95a5a6;
            font-size: 18px;
        }
        
        .input-with-icon input {
            width: 100%;
            padding: 15px 15px 15px 50px;
            border: 2px solid #e0e6ed;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.3s;
        }
        
        .input-with-icon input:focus {
            border-color: var(--secondary-color);
            outline: none;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.2);
        }
        
        .password-toggle {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #95a5a6;
            cursor: pointer;
        }
        
        .remember-forgot {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }
        
        .remember-me {
            display: flex;
            align-items: center;
        }
        
        .remember-me input {
            margin-right: 8px;
        }
        
        .forgot-password {
            color: var(--secondary-color);
            text-decoration: none;
            font-weight: 500;
        }
        
        .forgot-password:hover {
            text-decoration: underline;
        }
        
        .login-btn {
            width: 100%;
            padding: 16px;
            background-color: var(--secondary-color);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.3s;
            margin-bottom: 20px;
        }
        
        .login-btn:hover {
            background-color: #2980b9;
        }
        
        .demo-credentials {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-top: 30px;
            border-left: 4px solid var(--accent-color);
        }
        
        .demo-title {
            font-weight: 600;
            margin-bottom: 10px;
            color: var(--primary-color);
        }
        
        .demo-info {
            font-size: 14px;
            color: #7f8c8d;
            margin-bottom: 5px;
        }
        
        .demo-info strong {
            color: var(--primary-color);
        }
        
        .phase-indicator {
            position: absolute;
            top: 20px;
            right: 20px;
            background-color: var(--primary-color);
            color: white;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
        }
        
        .system-flow {
            margin-top: 40px;
            padding: 20px;
            background-color: #f8f9fa;
            border-radius: 8px;
        }
        
        .flow-title {
            font-weight: 600;
            margin-bottom: 15px;
            color: var(--primary-color);
            text-align: center;
        }
        
        .flow-steps {
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: relative;
        }
        
        .flow-step {
            display: flex;
            flex-direction: column;
            align-items: center;
            position: relative;
            z-index: 2;
            background-color: white;
            padding: 10px;
            border-radius: 50%;
            width: 70px;
            height: 70px;
            justify-content: center;
            box-shadow: var(--shadow);
        }
        
        .flow-step.active {
            background-color: var(--secondary-color);
            color: white;
        }
        
        .flow-step i {
            font-size: 24px;
            margin-bottom: 5px;
        }
        
        .flow-step span {
            font-size: 12px;
            font-weight: 600;
            text-align: center;
        }
        
        .flow-line {
            position: absolute;
            top: 35px;
            left: 10%;
            width: 80%;
            height: 3px;
            background-color: #dfe6e9;
            z-index: 1;
        }
        
        @media (max-width: 992px) {
            .container {
                flex-direction: column;
                max-width: 600px;
            }
            
            .left-section, .right-section {
                padding: 40px 30px;
            }
            
            .phase-indicator {
                position: relative;
                top: 0;
                right: 0;
                margin-bottom: 20px;
                display: inline-block;
            }
        }
        
        @media (max-width: 576px) {
            .system-title {
                font-size: 32px;
            }
            
            .login-title {
                font-size: 28px;
            }
            
            .flow-steps {
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .flow-step {
                margin: 10px;
                width: 60px;
                height: 60px;
            }
            
            .flow-line {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="left-section">
            <div class="phase-indicator">Phase 1: Admin Authentication</div>
            
            <div class="logo">
                <div class="logo-icon">
                    <i class="fas fa-store-alt"></i>
                </div>
                <div class="logo-text">SRIS</div>
            </div>
            
            <h1 class="system-title">Smart Retail Intelligence System</h1>
            <p class="system-subtitle">Admin-only retail management system for complete control over products, inventory, sales, and analytics. No customer login or public storefront.</p>
            
            <ul class="features-list">
                <li><i class="fas fa-check-circle"></i> Single admin with full system control</li>
                <li><i class="fas fa-check-circle"></i> Secure authentication with password hashing</li>
                <li><i class="fas fa-check-circle"></i> Complete product lifecycle management</li>
                <li><i class="fas fa-check-circle"></i> POS-style manual selling with invoice generation</li>
                <li><i class="fas fa-check-circle"></i> Real-time analytics and business insights</li>
            </ul>
            
            <div class="system-flow">
                <div class="flow-title">System Flow</div>
                <div class="flow-steps">
                    <div class="flow-step active">
                        <i class="fas fa-sign-in-alt"></i>
                        <span>Admin Login</span>
                    </div>
                    <div class="flow-step">
                        <i class="fas fa-boxes"></i>
                        <span>Manage Products</span>
                    </div>
                    <div class="flow-step">
                        <i class="fas fa-warehouse"></i>
                        <span>Update Stock</span>
                    </div>
                    <div class="flow-step">
                        <i class="fas fa-shopping-cart"></i>
                        <span>Sell Products</span>
                    </div>
                    <div class="flow-step">
                        <i class="fas fa-file-invoice"></i>
                        <span>Generate Invoice</span>
                    </div>
                    <div class="flow-step">
                        <i class="fas fa-chart-line"></i>
                        <span>View Analytics</span>
                    </div>
                    <div class="flow-line"></div>
                </div>
            </div>
        </div>
        
        <div class="right-section">
            <h2 class="login-title">Admin Login</h2>
            <p class="login-subtitle">Enter your credentials to access the SRIS dashboard</p>
            
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>
            
            <form class="login-form" id="loginForm" method="POST" action="">
                <div class="form-group">
                    <label for="username">Email or Username</label>
                    <div class="input-with-icon">
                        <i class="fas fa-user"></i>
                        <input type="text" id="username" name="username" placeholder="Enter your email or username" 
                               value="<?php echo htmlspecialchars($username); ?>" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-with-icon">
                        <i class="fas fa-lock"></i>
                        <input type="password" id="password" name="password" placeholder="Enter your password" required>
                        <span class="password-toggle" id="togglePassword">
                            <i class="fas fa-eye"></i>
                        </span>
                    </div>
                </div>
                
                <div class="remember-forgot">
                    <div class="remember-me">
                        <input type="checkbox" id="remember" name="remember" value="1">
                        <label for="remember">Remember me</label>
                    </div>
                    <a href="#" class="forgot-password" id="forgotPasswordLink">Forgot Password?</a>
                </div>
                
                <button type="submit" class="login-btn" id="loginButton">
                    <i class="fas fa-sign-in-alt"></i> Login to Dashboard
                </button>
            </form>
            
            <div class="demo-credentials">
                <div class="demo-title">Default Admin Credentials</div>
                <div class="demo-info"><strong>Username:</strong> admin</div>
                <div class="demo-info"><strong>Email:</strong> admin@sris.com</div>
                <div class="demo-info"><strong>Password:</strong> Password123</div>
                <div class="demo-info">Use these credentials to login to the system</div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Password visibility toggle
            const togglePassword = document.getElementById('togglePassword');
            const passwordInput = document.getElementById('password');
            const eyeIcon = togglePassword.querySelector('i');
            
            togglePassword.addEventListener('click', function() {
                const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordInput.setAttribute('type', type);
                eyeIcon.classList.toggle('fa-eye');
                eyeIcon.classList.toggle('fa-eye-slash');
            });
            
            // Forgot password functionality
            const forgotPasswordLink = document.getElementById('forgotPasswordLink');
            forgotPasswordLink.addEventListener('click', function(e) {
                e.preventDefault();
                const email = prompt('Please enter your registered email to reset password:');
                if (email) {
                    alert('Password reset functionality would be implemented here. In a real system, an email would be sent to: ' + email);
                }
            });
            
            // Form submission - show loading state
            const loginForm = document.getElementById('loginForm');
            const loginButton = document.getElementById('loginButton');
            
            loginForm.addEventListener('submit', function() {
                const originalText = loginButton.innerHTML;
                loginButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Authenticating...';
                loginButton.disabled = true;
                
                // Re-enable button after 5 seconds (in case of error)
                setTimeout(() => {
                    loginButton.innerHTML = originalText;
                    loginButton.disabled = false;
                }, 5000);
            });
        });
    </script>
</body>
</html>