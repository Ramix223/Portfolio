<?php
session_start();
header('Content-Type: text/html; charset=utf-8');

define('DB_HOST', 'localhost');
define('DB_NAME', 'u124034089_university_db');
define('DB_USER', 'u124034089_university_db');
define('DB_PASS', 'C@haYiWT4j$');

define('MAIL_HOST', 'smtp.gmail.com');
define('MAIL_USERNAME', 'smartsaver2025@gmail.com');
define('MAIL_PASSWORD', 'dyhjhkfvglcdlqrx');
define('MAIL_PORT', 587);
define('MAIL_FROM', 'smartsaver2025@gmail.com');
define('MAIL_FROM_NAME', 'Smart Saver');
define('MAIL_DEBUG', 0);

try {
    $pdo = new PDO(
        "mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=utf8mb4", 
        DB_USER, 
        DB_PASS,
        [
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES 'utf8mb4'",
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch (PDOException $e) {
    die("فشل الاتصال بقاعدة البيانات: " . $e->getMessage());
}

require 'vendor/autoload.php';

function sendVerificationEmail($email, $code) {
    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    
    try {
        $mail->SMTPDebug = MAIL_DEBUG;
        $mail->isSMTP();
        $mail->Host       = MAIL_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = MAIL_USERNAME;
        $mail->Password   = MAIL_PASSWORD;
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = MAIL_PORT;
        
        $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
        $mail->addAddress($email);
        
        $mail->CharSet = 'UTF-8';
        $mail->Encoding = 'base64';
        $mail->isHTML(true);
        $mail->Subject = 'رمز التحقق - Verification Code';
        $mail->Body    = createEmailTemplate($code);
        $mail->AltBody = "رمز التحقق الخاص بك هو: $code - هذا الرمز صالح لمدة 15 دقيقة";
        
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Mailer Error: {$mail->ErrorInfo}");
        throw new Exception("فشل إرسال البريد: {$mail->ErrorInfo}");
    }
}

function createEmailTemplate($code) {
    return "
    <!DOCTYPE html>
    <html dir='rtl' lang='ar'>
    <head>
        <meta http-equiv='Content-Type' content='text/html; charset=UTF-8'>
    </head>
    <body style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; border: 1px solid #ddd; border-radius: 10px; overflow: hidden;'>
        <div style='background-color: #4a6baf; color: white; padding: 20px; text-align: center;'>
            <h1>رمز التحقق</h1>
        </div>
        <div style='padding: 30px;'>
            <p style='font-size: 16px;'>مرحباً بك،</p>
            <p style='font-size: 16px;'>استخدم الرمز التالي لإكمال عملية التسجيل:</p>
            <div style='background-color: #f5f5f5; padding: 15px; text-align: center; margin: 20px 0; font-size: 24px; letter-spacing: 2px; font-weight: bold;'>
                $code
            </div>
            <p style='font-size: 14px; color: #777;'>هذا الرمز صالح لمدة 15 دقيقة فقط.</p>
        </div>
        <div style='background-color: #f5f5f5; padding: 15px; text-align: center; font-size: 12px; color: #777;'>
            إذا لم تطلب هذا البريد، يرجى تجاهله.
        </div>
    </body>
    </html>
    ";
}

function validateEmailByUserType($email, $userType) {
    if ($userType === 'student') {
        return preg_match('/@stu\.najah\.edu$/i', $email);
    } else {
        return preg_match('/@(gmail|yahoo|outlook)\./i', $email);
    }
}