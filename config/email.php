<?php
// Email Configuration
// ============================================

// Company email address
define('COMPANY_EMAIL', 'dprinceabu@gmail.com');
define('COMPANY_NAME', 'Pulse Bank');

/**
 * Send email using PHP mail() function
 * For production, consider using PHPMailer with SMTP
 */
function sendEmail($to, $subject, $message, $headers = null) {
    if (!$headers) {
        $headers = "MIME-Version: 1.0\r\n";
        $headers .= "Content-type: text/html; charset=UTF-8\r\n";
        $headers .= "From: " . COMPANY_NAME . " <" . COMPANY_EMAIL . ">\r\n";
        $headers .= "Reply-To: " . COMPANY_EMAIL . "\r\n";
        $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";
    }
    
    // Try to send email
    $result = @mail($to, $subject, $message, $headers);
    
    // Log if email fails (for debugging)
    if (!$result) {
        error_log("Failed to send email to: $to");
    }
    
    return $result;
}

/**
 * Send welcome email to new user
 */
function sendWelcomeEmail($user) {
    $to = $user['email'];
    $subject = "Welcome to " . COMPANY_NAME . " - Your Account is Ready!";
    
    $accountNumber = $user['accountNumber'];
    $firstName = $user['firstName'];
    $lastName = $user['lastName'];
    $email = $user['email'];
    
    $message = "
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(135deg, #0ea5e9, #0284c7); color: white; padding: 30px; text-align: center; border-radius: 8px 8px 0 0; }
            .content { background: #f9fafb; padding: 30px; border: 1px solid #e5e7eb; border-top: none; border-radius: 0 0 8px 8px; }
            .info-box { background: white; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #0ea5e9; }
            .account-number { font-size: 24px; font-weight: bold; color: #0ea5e9; text-align: center; padding: 15px; background: #f0f9ff; border-radius: 8px; margin: 15px 0; }
            .button { display: inline-block; padding: 12px 30px; background: #0ea5e9; color: white; text-decoration: none; border-radius: 6px; margin: 20px 0; }
            .footer { text-align: center; margin-top: 30px; padding-top: 20px; border-top: 1px solid #e5e7eb; color: #6b7280; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1 style='margin: 0;'>Welcome to " . COMPANY_NAME . "!</h1>
                <p style='margin: 10px 0 0 0;'>Your Account Has Been Successfully Created</p>
            </div>
            <div class='content'>
                <p>Dear <strong>$firstName $lastName</strong>,</p>
                
                <p>Congratulations! Your account with " . COMPANY_NAME . " has been successfully created. We're excited to have you as part of our banking family!</p>
                
                <div class='info-box'>
                    <h3 style='margin-top: 0; color: #0ea5e9;'>Your Account Information</h3>
                    <p><strong>Full Name:</strong> $firstName $lastName</p>
                    <p><strong>Email Address:</strong> $email</p>
                    <p><strong>Account Number:</strong></p>
                    <div class='account-number'>$accountNumber</div>
                    <p style='text-align: center; margin-top: 10px;'><strong>Use this account number to login to your account</strong></p>
                </div>
                
                <div class='info-box'>
                    <h3 style='margin-top: 0; color: #0ea5e9;'>Next Steps</h3>
                    <ol>
                        <li><strong>Verify Your Email:</strong> Please verify your email address by clicking the link below (if applicable)</li>
                        <li><strong>Login to Your Account:</strong> Use your account number and password to access your dashboard</li>
                        <li><strong>Secure Your Account:</strong> Keep your account number and password safe and confidential</li>
                        <li><strong>Start Banking:</strong> Begin using our services - deposit, withdraw, transfer, and more!</li>
                    </ol>
                </div>
                
                <div style='text-align: center;'>
                    <a href='" . (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . "://" . $_SERVER['HTTP_HOST'] . "/login.html" . "' class='button'>Login to Your Account</a>
                </div>
                
                <div class='info-box' style='background: #fef3c7; border-left-color: #f59e0b;'>
                    <p style='margin: 0;'><strong>🔒 Security Reminder:</strong></p>
                    <ul style='margin: 10px 0;'>
                        <li>Never share your account number or password with anyone</li>
                        <li>Our staff will never ask for your password</li>
                        <li>Always log out after using your account</li>
                        <li>Contact us immediately if you notice any suspicious activity</li>
                    </ul>
                </div>
                
                <p>If you have any questions or need assistance, please don't hesitate to contact our support team at <a href='mailto:" . COMPANY_EMAIL . "'>" . COMPANY_EMAIL . "</a>.</p>
                
                <p>Welcome aboard!</p>
                <p><strong>The " . COMPANY_NAME . " Team</strong></p>
            </div>
            <div class='footer'>
                <p>This is an automated email from " . COMPANY_NAME . "</p>
                <p>© " . date('Y') . " " . COMPANY_NAME . ". All rights reserved.</p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    return sendEmail($to, $subject, $message);
}

