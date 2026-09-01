<?php
// Works whether PHPMailer was installed via Composer (vendor/autoload.php)
// or downloaded manually into a "phpmailer/" folder at the project root
// (https://github.com/PHPMailer/PHPMailer/releases/latest -> extract ->
// rename to "phpmailer" -> place next to index.php).
$composerAutoload = __DIR__ . '/../vendor/autoload.php';
if (file_exists($composerAutoload)) {
    require_once $composerAutoload;
} else {
    require_once __DIR__ . '/../phpmailer/src/Exception.php';
    require_once __DIR__ . '/../phpmailer/src/PHPMailer.php';
    require_once __DIR__ . '/../phpmailer/src/SMTP.php';
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;

/**
 * Thin wrapper around PHPMailer so controllers never touch SMTP details
 * directly. Config (host/credentials/app URL) lives in config/mail.php —
 * keep that file out of version control since it holds a real password.
 */
class EmailService
{
    private static function buildMailer(array $config): PHPMailer
    {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = $config['host'];
        $mail->SMTPAuth = true;
        $mail->Username = $config['username'];
        $mail->Password = $config['password'];
        $mail->SMTPSecure = $config['encryption'];
        $mail->Port = $config['port'];
        $mail->setFrom($config['from_email'], $config['from_name']);
        $mail->isHTML(true);
        $mail->CharSet = 'UTF-8';
        return $mail;
    }

    /**
     * Sends the "confirm your email" message with the verification link.
     * Returns true on success, false on failure (also logs the SMTP
     * error via error_log so it shows up in WAMP's PHP error log).
     */
    public static function sendVerificationEmail(string $toEmail, string $toName, string $token): bool
    {
        $config = require __DIR__ . '/../config/mail.php';
        $link = rtrim($config['app_url'], '/') . '/index.php?action=verify-email&token=' . urlencode($token);

        try {
            $mail = self::buildMailer($config);
            $mail->addAddress($toEmail, $toName);
            $mail->Subject = 'Confirm your email — Credit Transfer System';
            $mail->Body =
                '<p>Hi ' . htmlspecialchars($toName) . ',</p>' .
                '<p>Thanks for registering. Please confirm your email address to activate your account:</p>' .
                '<p><a href="' . htmlspecialchars($link) . '" style="background:#1b2a4a;color:white;padding:10px 18px;border-radius:6px;text-decoration:none;display:inline-block;">Confirm my email</a></p>' .
                '<p>Or copy this link into your browser:<br>' . htmlspecialchars($link) . '</p>' .
                '<p style="color:#888;font-size:12px;">If you did not create this account, you can safely ignore this email.</p>';
            $mail->AltBody = "Please confirm your email by opening this link: {$link}";
            $mail->send();
            return true;
        } catch (PHPMailerException $e) {
            error_log('EmailService: failed to send verification email to ' . $toEmail . ' — ' . $mail->ErrorInfo);
            return false;
        }
    }
}
