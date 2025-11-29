<?php
require_once __DIR__ . '/config.php';

$response = ['status' => 'error', 'message' => 'Unexpected error.'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if ($name && filter_var($email, FILTER_VALIDATE_EMAIL) && $message) {
        // Check if PHPMailer is available
        $vendorPath = __DIR__ . '/vendor/autoload.php';
        $usePHPMailer = file_exists($vendorPath);
        
        if ($usePHPMailer) {
            // Use PHPMailer if available
            require_once $vendorPath;
            use PHPMailer\PHPMailer\PHPMailer;
            use PHPMailer\PHPMailer\Exception;
            
            try {
                $mail = new PHPMailer(true);
                
                // SMTP setup
                $mail->isSMTP();
                $mail->Host = $smtpHost;
                $mail->SMTPAuth = true;
                $mail->Username = $smtpUsername;
                $mail->Password = $smtpPassword;
                $mail->SMTPSecure = $smtpSecure;
                $mail->Port = $smtpPort;
                
                // Send to admin
                $mail->setFrom($smtpUsername, 'Laki Tech Solutions');
                $mail->addAddress($siteEmail, "Admin");
                $mail->addReplyTo($email, $name);
                
                $mail->isHTML(true);
                $mail->Subject = "New Contact Message from {$name}";
                $mail->Body = "
                    <h3>New Inquiry from Website</h3>
                    <p><strong>Name:</strong> {$name}</p>
                    <p><strong>Email:</strong> {$email}</p>
                    <p><strong>Phone:</strong> {$phone}</p>
                    <p><strong>Message:</strong><br>{$message}</p>
                ";
                
                $mail->send();
                
                // Auto-reply to user
                $reply = new PHPMailer(true);
                $reply->isSMTP();
                $reply->Host = $smtpHost;
                $reply->SMTPAuth = true;
                $reply->Username = $smtpUsername;
                $reply->Password = $smtpPassword;
                $reply->SMTPSecure = $smtpSecure;
                $reply->Port = $smtpPort;
                
                $reply->setFrom($smtpUsername, 'Laki Tech Solutions');
                $reply->addAddress($email, $name);
                $reply->isHTML(true);
                $reply->Subject = "Thank You for Contacting Laki Tech Solutions";
                $reply->Body = "
                    <h2>Hi {$name},</h2>
                    <p>Thank you for reaching out to us! We've received your message and will get back to you soon.</p>
                    <p><em>Your message:</em><br>{$message}</p>
                    <p>Kind regards,<br><strong>Laki Tech Solutions Team</strong></p>
                ";
                
                $reply->send();
                
                $response = ['status' => 'success', 'message' => 'Message sent successfully!'];
            } catch (Exception $e) {
                $response = ['status' => 'error', 'message' => 'Mailer Error: ' . $e->getMessage()];
            }
        } else {
            // Fallback to PHP mail() function
            $to = $siteEmail;
            $subject = "New Contact Message from {$name}";
            $emailMessage = "
                <html>
                <head>
                    <title>New Inquiry from Website</title>
                </head>
                <body>
                    <h3>New Inquiry from Website</h3>
                    <p><strong>Name:</strong> {$name}</p>
                    <p><strong>Email:</strong> {$email}</p>
                    <p><strong>Phone:</strong> {$phone}</p>
                    <p><strong>Message:</strong><br>{$message}</p>
                </body>
                </html>
            ";
            
            $headers = "MIME-Version: 1.0" . "\r\n";
            $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
            $headers .= "From: {$email}" . "\r\n";
            $headers .= "Reply-To: {$email}" . "\r\n";
            
            if (mail($to, $subject, $emailMessage, $headers)) {
                // Send auto-reply
                $replySubject = "Thank You for Contacting Laki Tech Solutions";
                $replyMessage = "
                    <html>
                    <head>
                        <title>Thank You</title>
                    </head>
                    <body>
                        <h2>Hi {$name},</h2>
                        <p>Thank you for reaching out to us! We've received your message and will get back to you soon.</p>
                        <p><em>Your message:</em><br>{$message}</p>
                        <p>Kind regards,<br><strong>Laki Tech Solutions Team</strong></p>
                    </body>
                    </html>
                ";
                
                $replyHeaders = "MIME-Version: 1.0" . "\r\n";
                $replyHeaders .= "Content-type:text/html;charset=UTF-8" . "\r\n";
                $replyHeaders .= "From: {$siteEmail}" . "\r\n";
                
                mail($email, $replySubject, $replyMessage, $replyHeaders);
                
                $response = ['status' => 'success', 'message' => 'Message sent successfully!'];
            } else {
                $response = ['status' => 'error', 'message' => 'Failed to send message. Please try again later.'];
            }
        }
    } else {
        $response = ['status' => 'error', 'message' => 'Please fill in all required fields correctly.'];
    }
}

header('Content-Type: application/json');
echo json_encode($response);
exit;
?>
