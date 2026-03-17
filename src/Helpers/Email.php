<?php
/**
 * Email Helper Functions
 * Uses PHPMailer for SMTP email sending
 */

/**
 * Send email using SMTP
 */
function sendEmail($to, $subject, $body, $altBody = '', $attachments = []) {
    try {
        // Check if PHPMailer is available
        if (class_exists('PHPMailer\PHPMailer\PHPMailer')) {
            $mail = new PHPMailer\PHPMailer\PHPMailer(true);
            
            // Server settings
            $mail->isSMTP();
            $mail->Host = SMTP_HOST;
            $mail->SMTPAuth = true;
            $mail->Username = SMTP_USER;
            $mail->Password = SMTP_PASS;
            $mail->SMTPSecure = SMTP_ENCRYPTION;
            $mail->Port = SMTP_PORT;
            
            // Recipients
            $mail->setFrom(MAIL_FROM_ADDRESS, MAIL_FROM_NAME);
            $mail->addAddress($to);
            
            // Content
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $body;
            if ($altBody) {
                $mail->AltBody = $altBody;
            }
            
            // Attachments
            foreach ($attachments as $attachment) {
                $mail->addStringAttachment($attachment['data'], $attachment['name']);
            }
            
            $mail->send();
            error_log("Email sent successfully to: $to via PHPMailer");
            return true;
        }
        
        // Fallback to PHP mail() if PHPMailer not available
        $headers = [
            'From: ' . MAIL_FROM_NAME . ' <' . MAIL_FROM_ADDRESS . '>',
            'Reply-To: ' . MAIL_FROM_ADDRESS,
            'X-Mailer: PHP/' . phpversion(),
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8'
        ];

        error_log("Sending email to: $to, Subject: $subject (using PHP mail())");
        $result = mail($to, $subject, $body, implode("\r\n", $headers));
        
        if ($result) {
            error_log("Email sent successfully to: $to");
        } else {
            error_log("Failed to send email to: $to - Check SMTP configuration");
        }
        
        return $result;
    } catch (Exception $e) {
        error_log("Email sending failed: " . $e->getMessage());
        return false;
    }
}

/**
 * Send password reset email
 */
function sendPasswordResetEmail($email, $resetLink) {
    $subject = 'Password Reset Request - ' . APP_NAME;
    $body = file_get_contents(__DIR__ . '/../../templates/emails/password_reset.html');
    $body = str_replace(
        ['{reset_link}', '{site_name}', '{app_name}'],
        [$resetLink, APP_NAME, APP_NAME],
        $body
    );
    
    return sendEmail($email, $subject, $body);
}

/**
 * Send proof of payment confirmation email
 */
function sendProofOfPaymentConfirmation($email, $orderId, $fileName) {
    $subject = 'Proof of Payment Received - Order #' . $orderId;
    $body = "
        <html>
        <head><style>body{font-family:Arial,sans-serif;}</style></head>
        <body>
            <h2>Proof of Payment Received</h2>
            <p>Dear Customer,</p>
            <p>We have received your proof of payment for <strong>Order #{$orderId}</strong>.</p>
            <p>File uploaded: {$fileName}</p>
            <p>Our team will review your payment and update your order status shortly.</p>
            <p>Thank you for shopping with " . APP_NAME . "!</p>
            <br>
            <p>Best regards,<br>The " . APP_NAME . " Team</p>
        </body>
        </html>
    ";
    
    return sendEmail($email, $subject, $body);
}

/**
 * Send developer payment confirmation email
 */
function sendDeveloperPaymentConfirmation($developerEmail, $amount, $paymentDate, $reference, $proofFile = null) {
    $subject = 'Developer Payment Confirmation - ' . $reference;
    $body = "
        <html>
        <head><style>body{font-family:Arial,sans-serif;}</style></head>
        <body>
            <h2>Developer Payment Confirmation</h2>
            <p>Dear Developer,</p>
            <p>A payment has been processed with the following details:</p>
            <ul>
                <li><strong>Amount:</strong> R" . number_format($amount, 2) . "</li>
                <li><strong>Payment Date:</strong> {$paymentDate}</li>
                <li><strong>Reference:</strong> {$reference}</li>
            </ul>
            " . ($proofFile ? "<p>Proof of payment is attached.</p>" : "") . "
            <p>Thank you for your continued support!</p>
            <br>
            <p>Best regards,<br>The " . APP_NAME . " Team</p>
        </body>
        </html>
    ";
    
    return sendEmail($developerEmail, $subject, $body);
}

/**
 * Send order confirmation email
 */
function sendOrderConfirmation($email, $order) {
    $subject = 'Order Confirmation - Order #' . $order['id'];
    $body = "
        <html>
        <head><style>body{font-family:Arial,sans-serif;}</style></head>
        <body>
            <h2>Order Confirmation</h2>
            <p>Dear {$order['customer_name']},</p>
            <p>Thank you for your order!</p>
            <p><strong>Order Number:</strong> #{$order['id']}</p>
            <p><strong>Total:</strong> R" . number_format($order['total'], 2) . "</p>
            <p><strong>Status:</strong> {$order['status']}</p>
            <p>We will notify you once your order has been processed.</p>
            <br>
            <p>Best regards,<br>The " . APP_NAME . " Team</p>
        </body>
        </html>
    ";
    
    return sendEmail($email, $subject, $body);
}
