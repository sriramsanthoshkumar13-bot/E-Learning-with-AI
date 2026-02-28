<?php
/**
 * Email Helper - SMTP Mail Function
 */

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once 'config.php';

// Include PHPMailer (you need to download and place it in includes/PHPMailer folder)
// Download from: https://github.com/PHPMailer/PHPMailer
require_once __DIR__ . '/PHPMailer/src/Exception.php';
require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';

function sendEmail($to, $toName, $subject, $body, $isHTML = true) {
    // Log email to file for local testing
    $logDir = __DIR__ . '/../logs';
    if (!is_dir($logDir)) {
        mkdir($logDir, 0777, true);
    }
    $logFile = $logDir . '/email.log';
    $timestamp = date('Y-m-d H:i:s');
    $logEntry = "[$timestamp] To: $to | Subject: $subject\nBody: " . strip_tags($body) . "\n-------------------\n";
    file_put_contents($logFile, $logEntry, FILE_APPEND);

    $mail = new PHPMailer(true);
    
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = SMTP_USERNAME;
        $mail->Password = SMTP_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = SMTP_PORT;
        
        // Recipients
        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addAddress($to, $toName);
        
        // Content
        $mail->isHTML($isHTML);
        $mail->Subject = $subject;
        $mail->Body = $body;
        $mail->AltBody = strip_tags($body);
        
        $mail->send();
        return ['success' => true, 'message' => 'Email sent successfully'];
    } catch (Exception $e) {
        // Since we logged it, we can return success for testing/dev purposes if configured,
        // but it's better to be honest about SMTP failure while still getting the OTP from logs.
        return ['success' => false, 'message' => $mail->ErrorInfo, 'logged' => true];
    }
}

function sendOTPEmail($email, $name, $otp) {
    $subject = APP_NAME . " - Your OTP Verification Code";
    
    $body = <<<HTML
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f5f5; }
            .container { max-width: 600px; margin: 0 auto; background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
            .header { background: linear-gradient(135deg, #1a5276, #2874a6); color: white; padding: 30px; text-align: center; }
            .content { padding: 40px; }
            .otp-box { background: linear-gradient(135deg, #f39c12, #e74c3c); color: white; font-size: 36px; font-weight: bold; text-align: center; padding: 20px; border-radius: 10px; margin: 20px 0; letter-spacing: 10px; }
            .footer { background: #ecf0f1; padding: 20px; text-align: center; font-size: 12px; color: #7f8c8d; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h1>Tamil Nadu Education Portal</h1>
                <p>Secure Verification</p>
            </div>
            <div class="content">
                <h2>Hello {$name},</h2>
                <p>Your One-Time Password (OTP) for verification is:</p>
                <div class="otp-box">{$otp}</div>
                <p>This OTP will expire in <strong>10 minutes</strong>.</p>
                <p>If you didn't request this code, please ignore this email.</p>
            </div>
            <div class="footer">
                <p>© 2026 Tamil Nadu Education Portal. All rights reserved.</p>
                <p>Government of Tamil Nadu</p>
            </div>
        </div>
    </body>
    </html>
    HTML;
    
    return sendEmail($email, $name, $subject, $body);
}

function sendPasswordResetEmail($email, $name, $resetLink) {
    $subject = APP_NAME . " - Password Reset Request";
    
    $body = <<<HTML
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f5f5; }
            .container { max-width: 600px; margin: 0 auto; background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
            .header { background: linear-gradient(135deg, #1a5276, #2874a6); color: white; padding: 30px; text-align: center; }
            .content { padding: 40px; }
            .btn { display: inline-block; background: linear-gradient(135deg, #27ae60, #2ecc71); color: white; padding: 15px 40px; text-decoration: none; border-radius: 30px; font-weight: bold; margin: 20px 0; }
            .footer { background: #ecf0f1; padding: 20px; text-align: center; font-size: 12px; color: #7f8c8d; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h1>Tamil Nadu Education Portal</h1>
                <p>Password Reset</p>
            </div>
            <div class="content">
                <h2>Hello {$name},</h2>
                <p>We received a request to reset your password. Click the button below to reset it:</p>
                <center><a href="{$resetLink}" class="btn">Reset Password</a></center>
                <p>Or copy and paste this link:</p>
                <p style="word-break: break-all; color: #3498db;">{$resetLink}</p>
                <p>This link will expire in <strong>1 hour</strong>.</p>
                <p>If you didn't request this, please ignore this email.</p>
            </div>
            <div class="footer">
                <p>© 2026 Tamil Nadu Education Portal. All rights reserved.</p>
                <p>Government of Tamil Nadu</p>
            </div>
        </div>
    </body>
    </html>
    HTML;
    
    return sendEmail($email, $name, $subject, $body);
}

function sendWelcomeEmail($email, $name) {
    $subject = "Welcome to " . APP_NAME;
    $dashboardLink = APP_URL . '/pages/dashboard.php';
    
    $body = <<<HTML
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f5f5; }
            .container { max-width: 600px; margin: 0 auto; background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
            .header { background: linear-gradient(135deg, #1a5276, #2874a6); color: white; padding: 30px; text-align: center; }
            .content { padding: 40px; }
            .feature { background: #f8f9fa; padding: 15px; margin: 10px 0; border-radius: 8px; border-left: 4px solid #2874a6; }
            .footer { background: #ecf0f1; padding: 20px; text-align: center; font-size: 12px; color: #7f8c8d; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h1>Welcome to Tamil Nadu Education Portal</h1>
                <p>Your Gateway to Educational Excellence</p>
            </div>
            <div class="content">
                <h2>Hello {$name},</h2>
                <p>Thank you for joining Tamil Nadu Education Portal! We're excited to have you on board.</p>
                
                <h3>What you can do:</h3>
                <div class="feature">📚 Access 1st to 12th Standard Textbooks</div>
                <div class="feature">🎯 Prepare for TN Government Exams</div>
                <div class="feature">🤖 Get AI-Powered Learning Assistance</div>
                <div class="feature">💬 Connect with Friends & Study Groups</div>
                <div class="feature">📱 Receive Real-time Notifications</div>
                
                <center><a href="{$dashboardLink}" style="display: inline-block; background: linear-gradient(135deg, #e74c3c, #c0392b); color: white; padding: 15px 40px; text-decoration: none; border-radius: 30px; font-weight: bold; margin: 20px 0;">Get Started</a></center>
            </div>
            <div class="footer">
                <p>© 2026 Tamil Nadu Education Portal. All rights reserved.</p>
                <p>Government of Tamil Nadu</p>
            </div>
        </div>
    </body>
    </html>
    HTML;
    
    return sendEmail($email, $name, $subject, $body);
}
?>
