<?php
// email_sender.php
// Simple wrapper using PHPMailer (no composer). Place PHPMailer files in libs/phpmailer/ as explained.

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/libs/phpmailer/Exception.php';
require_once __DIR__ . '/libs/phpmailer/PHPMailer.php';
require_once __DIR__ . '/libs/phpmailer/SMTP.php';

// === CONFIG ===
// Put your Gmail address and its APP PASSWORD here (app password from Google, not your login password)
const MAIL_FROM = '';
const MAIL_FROM_NAME = 'BloodBank - Alerts';
const MAIL_APP_PASSWORD = ''; // <- replace this with your app password (16 chars)

// Optionally set these:
const SMTP_HOST = 'smtp.gmail.com';
const SMTP_PORT = 587;
const SMTP_SECURE = 'tls'; // tls (587) or ssl (465)

function send_email($to_email, $to_name, $subject, $html_body, $plain_text = '') {
    $mail = new PHPMailer(true);
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = MAIL_FROM;
        $mail->Password   = MAIL_APP_PASSWORD;
        $mail->SMTPSecure = SMTP_SECURE;
        $mail->Port       = SMTP_PORT;

        // Recipients
        $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
        $mail->addAddress($to_email, $to_name);

        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $html_body;
        $mail->AltBody = $plain_text ?: strip_tags($html_body);

        $mail->send();
        return ['ok' => true, 'msg' => 'Message sent'];
    } catch (Exception $e) {
        return ['ok' => false, 'msg' => "Mailer Error: {$mail->ErrorInfo}"];
    }
}
