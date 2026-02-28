<?php
/**
 * Tamil Nadu Education Portal - Login Page
 * Features: Google OAuth, AJAX Login, OTP Verification, Beautiful Design
 */

require_once 'includes/config.php';

// Redirect if already logged in (but not if we have a database connection error)
if (isLoggedIn() && (!isset($_GET['error']) || $_GET['error'] !== 'database_connection_refused')) {
    header('Location: pages/dashboard.php');
    exit;
}

// Handle logout message
$message = '';
$messageType = '';
if (isset($_GET['logout'])) {
    $message = 'You have been logged out successfully!';
    $messageType = 'success';
} elseif (isset($_GET['registered'])) {
    $message = 'Registration successful! Please login.';
    $messageType = 'success';
} elseif (isset($_GET['reset'])) {
    $message = 'Password reset successful! Please login with your new password.';
    $messageType = 'success';
} elseif (isset($_GET['error'])) {
    $error = $_GET['error'];
    $messageType = 'danger';
    if ($error === 'google_auth_failed') {
        $message = 'Google sign-in failed. Please try again.';
    } elseif ($error === 'google_auth_db_error') {
        $message = 'Database error during sign-in. Please contact support.';
    } elseif ($error === 'database_connection_refused') {
        $message = '<strong>Connection Error:</strong> Could not connect to database. Please ensure <strong>MySQL is started</strong> in your XAMPP Control Panel.';
    } elseif ($error === 'session_invalid') {
        $message = 'Your session is invalid or has expired. Please login again.';
    } elseif ($error === 'auth_required') {
        $message = 'Please login to access that page.';
    } else {
        $message = 'An error occurred. Please try again.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo APP_NAME; ?></title>
    <meta name="description" content="Tamil Nadu Education Portal - Login to access textbooks, exam materials, and AI-powered learning">
    
    <!-- Favicon -->
    <link rel="icon" href="assets/images/favicon.ico" type="image/x-icon">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Tamil:wght@300;400;500;600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    
    <style>
        /* Additional Login Page Animations */
        .floating-shapes {
            position: absolute;
            width: 100%;
            height: 100%;
            overflow: hidden;
            z-index: 0;
        }
        
        .shape {
            position: absolute;
            opacity: 0.1;
            animation: float-shape 20s infinite ease-in-out;
        }
        
        .shape-1 {
            top: 10%;
            left: 10%;
            width: 80px;
            height: 80px;
            background: white;
            border-radius: 50%;
            animation-delay: 0s;
        }
        
        .shape-2 {
            top: 70%;
            left: 80%;
            width: 120px;
            height: 120px;
            background: white;
            border-radius: 50%;
            animation-delay: 2s;
        }
        
        .shape-3 {
            top: 40%;
            left: 85%;
            width: 60px;
            height: 60px;
            background: white;
            clip-path: polygon(50% 0%, 100% 50%, 50% 100%, 0% 50%);
            animation-delay: 4s;
        }
        
        .shape-4 {
            top: 80%;
            left: 20%;
            width: 100px;
            height: 100px;
            background: white;
            clip-path: polygon(25% 0%, 75% 0%, 100% 50%, 75% 100%, 25% 100%, 0% 50%);
            animation-delay: 6s;
        }
        
        @keyframes float-shape {
            0%, 100% { transform: translateY(0) rotate(0deg); }
            33% { transform: translateY(-30px) rotate(120deg); }
            66% { transform: translateY(30px) rotate(240deg); }
        }

        /* Floating Emojis Animation */
        .emoji-container {
            position: absolute;
            width: 100%;
            height: 100%;
            overflow: hidden;
            z-index: 0;
            pointer-events: none;
        }

        .floating-emoji {
            position: absolute;
            display: inline-block;
            opacity: 0;
            animation: floatUp 15s linear infinite;
            bottom: -50px;
        }

        @keyframes floatUp {
            0% { transform: translateY(0) rotate(0deg); opacity: 0; }
            10% { opacity: 0.8; }
            90% { opacity: 0.8; }
            100% { transform: translateY(-110vh) rotate(360deg); opacity: 0; }
        }

        .emoji-1 { left: 10%; font-size: 30px; animation-delay: 0s; }
        .emoji-2 { left: 20%; font-size: 40px; animation-delay: 2s; }
        .emoji-3 { left: 35%; font-size: 25px; animation-delay: 4s; }
        .emoji-4 { left: 50%; font-size: 35px; animation-delay: 6s; }
        .emoji-5 { left: 65%; font-size: 30px; animation-delay: 8s; }
        .emoji-6 { left: 80%; font-size: 45px; animation-delay: 1s; }
        .emoji-7 { left: 90%; font-size: 32px; animation-delay: 3s; }
        .emoji-8 { left: 15%; font-size: 28px; animation-delay: 5s; }
        .emoji-9 { left: 55%; font-size: 38px; animation-delay: 7s; }

        
        .login-features {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-top: 25px;
            padding-top: 25px;
            border-top: 1px solid #ecf0f1;
        }
        
        .login-feature {
            text-align: center;
        }
        
        .login-feature i {
            font-size: 24px;
            color: var(--tn-primary);
            margin-bottom: 8px;
        }
        
        .login-feature span {
            display: block;
            font-size: 11px;
            color: #7f8c8d;
        }
        
        .tamil-text {
            font-family: 'Noto Sans Tamil', sans-serif;
        }
        
        .government-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: linear-gradient(135deg, #f39c12, #e74c3c);
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            margin-top: 10px;
        }
    </style>
</head>
<body>
    <div class="login-page">
        <!-- Floating Background Shapes -->
        <div class="floating-shapes">
            <div class="shape shape-1"></div>
            <div class="shape shape-2"></div>
            <div class="shape shape-3"></div>
            <div class="shape shape-4"></div>
        </div>
        
        <!-- Floating Emojis -->
        <div class="emoji-container">
            <span class="floating-emoji emoji-1">🎓</span>
            <span class="floating-emoji emoji-2">📚</span>
            <span class="floating-emoji emoji-3">✨</span>
            <span class="floating-emoji emoji-4">💡</span>
            <span class="floating-emoji emoji-5">🚀</span>
            <span class="floating-emoji emoji-6">🌟</span>
            <span class="floating-emoji emoji-7">🏆</span>
            <span class="floating-emoji emoji-8">🎖️</span>
            <span class="floating-emoji emoji-9">📝</span>
        </div>
        
        <div class="login-container">
            <div class="login-card">
                <!-- Login Header with Circle Logo -->
                <div class="login-header">
                    <div class="logo-circle">
                        <img src="assets/images/tn_logo.png" alt="Tamil Nadu Government Logo" style="width: 80%; height: 80%; object-fit: contain;">
                    </div>
                    <h1><?php echo APP_NAME; ?></h1>
                    <p class="tamil-text"> கல்வி இணையதளம்</p>
                    <div class="government-badge">
                        <i class="fas fa-landmark"></i>
                        Government of Tamil Nadu
                    </div>
                </div>
                
                <!-- Alert Messages -->
                <?php if ($message): ?>
                <div class="alert alert-<?php echo $messageType; ?>">
                    <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'info-circle'; ?>"></i>
                    <?php echo $message; ?>
                </div>
                <?php endif; ?>
                
                <!-- Login Form -->
                <form id="loginForm" data-validate>
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <div class="input-group">
                            <i class="fas fa-envelope input-group-icon"></i>
                            <input type="email" id="email" name="email" class="form-control" placeholder="Enter your email" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Password</label>
                        <div class="input-group">
                            <i class="fas fa-lock input-group-icon"></i>
                            <input type="password" id="password" name="password" class="form-control" placeholder="Enter your password" required>
                            <i class="fas fa-eye password-toggle"></i>
                        </div>
                    </div>
                    
                    <div class="form-group" style="display: flex; justify-content: space-between; align-items: center;">
                        <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; font-weight: normal;">
                            <input type="checkbox" name="remember" style="width: 18px; height: 18px;">
                            <span style="font-size: 13px;">Remember me</span>
                        </label>
                        <a href="pages/forgot-password.php" style="font-size: 13px; color: var(--tn-primary);">Forgot Password?</a>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-sign-in-alt"></i>
                        Login
                    </button>
                </form>
                
                <!-- Divider -->
                <div class="divider">
                    <span>OR</span>
                </div>
                
                <!-- Google Login -->
                <button type="button" class="btn btn-google" onclick="window.location.href='api/google-auth.php'">
                    <img src="https://www.google.com/favicon.ico" alt="Google">
                    Continue with Google
                </button>
                
                <!-- Features -->
                <div class="login-features">
                    <div class="login-feature">
                        <i class="fas fa-book-reader"></i>
                        <span>Textbooks</span>
                    </div>
                    <div class="login-feature">
                        <i class="fas fa-robot"></i>
                        <span>AI Helper</span>
                    </div>
                    <div class="login-feature">
                        <i class="fas fa-users"></i>
                        <span>Community</span>
                    </div>
                </div>
                
                <!-- Login Footer -->
                <div class="login-footer">
                    <p>Don't have an account? <a href="pages/register.php">Register Now</a></p>
                </div>
            </div>
            
            <!-- Footer Info -->
            <div style="text-align: center; margin-top: 30px; color: rgba(255,255,255,0.8);">
                <p style="font-size: 13px;">
                    <i class="fas fa-shield-alt"></i> Secure Login | 
                    <i class="fas fa-lock"></i> SSL Encrypted
                </p>
                <p style="font-size: 12px; margin-top: 10px; opacity: 0.7;">
                    © made by Sriram Santhoshkumar. All Rights Reserved.
                </p>
            </div>
        </div>
    </div>
    
    <!-- JavaScript -->
    <script src="assets/js/main.js"></script>
    <?php include 'includes/chatbox.php'; ?>
</body>
</html>
