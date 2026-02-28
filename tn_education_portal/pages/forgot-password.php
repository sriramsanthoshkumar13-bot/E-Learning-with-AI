<?php
/**
 * Tamil Nadu Education Portal - Forgot Password Page
 */

require_once '../includes/config.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - <?php echo APP_NAME; ?></title>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Tamil:wght@300;400;500;600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
    
    <style>
        .forgot-page {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 50%, #e74c3c 100%);
            position: relative;
            overflow: hidden;
            padding: 40px 20px;
        }
        
        .forgot-page::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><circle cx="50" cy="50" r="2" fill="rgba(255,255,255,0.1)"/></svg>');
            background-size: 50px 50px;
        }
        
        .forgot-container {
            width: 100%;
            max-width: 450px;
            position: relative;
            z-index: 1;
        }
        
        .forgot-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        }
        
        .forgot-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .forgot-header .logo-circle {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            box-shadow: 0 10px 30px rgba(231, 76, 60, 0.4);
        }
        
        .forgot-header .logo-circle i {
            font-size: 45px;
            color: white;
        }
        
        .forgot-steps {
            display: flex;
            justify-content: center;
            gap: 30px;
            margin: 30px 0;
        }
        
        .forgot-step {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
        }
        
        .step-number {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #ecf0f1;
            color: #7f8c8d;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            transition: all 0.3s ease;
        }
        
        .step-number.active {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: white;
        }
        
        .step-number.completed {
            background: linear-gradient(135deg, #27ae60, #2ecc71);
            color: white;
        }
        
        .step-label {
            font-size: 11px;
            color: #7f8c8d;
        }
        
        .btn-reset {
            background: linear-gradient(135deg, #e74c3c, #c0392b) !important;
            box-shadow: 0 4px 15px rgba(231, 76, 60, 0.4) !important;
        }
        
        .btn-reset:hover {
            box-shadow: 0 6px 20px rgba(231, 76, 60, 0.5) !important;
        }
        
        .back-to-login {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-top: 20px;
            color: var(--tn-primary);
            text-decoration: none;
            font-size: 14px;
        }
        
        .back-to-login:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="forgot-page">
        <div class="forgot-container">
            <div class="forgot-card">
                <!-- Forgot Header -->
                <div class="forgot-header">
                    <div class="logo-circle">
                        <i class="fas fa-key"></i>
                    </div>
                    <h1>Reset Password</h1>
                    <p>We'll help you recover your account</p>
                </div>
                
                <!-- Steps Indicator -->
                <div class="forgot-steps">
                    <div class="forgot-step">
                        <div class="step-number active">1</div>
                        <span class="step-label">Email</span>
                    </div>
                    <div class="forgot-step">
                        <div class="step-number">2</div>
                        <span class="step-label">Verify</span>
                    </div>
                    <div class="forgot-step">
                        <div class="step-number">3</div>
                        <span class="step-label">Reset</span>
                    </div>
                </div>
                
                <!-- Forgot Form -->
                <form id="forgotForm" data-validate>
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <div class="input-group">
                            <i class="fas fa-envelope input-group-icon"></i>
                            <input type="email" id="email" name="email" class="form-control" placeholder="Enter your registered email" required>
                        </div>
                        <small style="color: #7f8c8d; font-size: 12px; display: block; margin-top: 8px;">
                            <i class="fas fa-info-circle"></i> We'll send a password reset link to this email
                        </small>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-reset">
                        <i class="fas fa-paper-plane"></i>
                        Send Reset Link
                    </button>
                </form>
                
                <!-- Back to Login -->
                <a href="../index.php" class="back-to-login">
                    <i class="fas fa-arrow-left"></i>
                    Back to Login
                </a>
            </div>
            
            <!-- Footer Info -->
            <div style="text-align: center; margin-top: 30px; color: rgba(255,255,255,0.8);">
                <p style="font-size: 12px; opacity: 0.7;">
                    © made by Sriram Santhoshkumar. All Rights Reserved.
                </p>
            </div>
        </div>
    </div>
    
    <!-- JavaScript -->
    <script>
    document.getElementById('forgotForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const email = document.getElementById('email').value;
        const btn = this.querySelector('button[type="submit"]');
        const originalText = btn.innerHTML;
        
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
        btn.disabled = true;
        
        // Remove any existing alerts
        const existingAlert = this.parentElement.querySelector('.alert');
        if (existingAlert) existingAlert.remove();
        
        try {
            const formData = new FormData();
            formData.append('email', email);
            
            const response = await fetch('../api/forgot-password.php', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            const alertDiv = document.createElement('div');
            alertDiv.className = 'alert ' + (data.success ? 'alert-success' : 'alert-error');
            alertDiv.style.marginBottom = '20px';
            alertDiv.innerHTML = '<i class="fas fa-' + (data.success ? 'check-circle' : 'exclamation-circle') + '"></i> ' + data.message;
            
            this.parentElement.insertBefore(alertDiv, this);
            
            if (data.success) {
                // Update step indicators
                document.querySelectorAll('.step-number')[0].classList.remove('active');
                document.querySelectorAll('.step-number')[0].classList.add('completed');
                document.querySelectorAll('.step-number')[0].innerHTML = '<i class="fas fa-check"></i>';
                document.querySelectorAll('.step-number')[1].classList.add('active');
                
                // If SMTP failed, show the direct reset link
                if (data.reset_link) {
                    alertDiv.innerHTML += '<br><br><a href="' + data.reset_link + '" style="color: #27ae60; font-weight: 600; word-break: break-all;">👉 Click here to reset your password</a>';
                }
            }
            
        } catch (error) {
            const alertDiv = document.createElement('div');
            alertDiv.className = 'alert alert-error';
            alertDiv.style.marginBottom = '20px';
            alertDiv.innerHTML = '<i class="fas fa-exclamation-circle"></i> Network error. Please try again.';
            this.parentElement.insertBefore(alertDiv, this);
        }
        
        btn.innerHTML = originalText;
        btn.disabled = false;
    });
    </script>
    <?php include '../includes/chatbox.php'; ?>
</body>
</html>
