<?php
require 'config.php';

header('Content-Type: application/json');

$response = ['success' => false, 'message' => ''];

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $email = $_POST['email'] ?? '';
        
        if (empty($email)) {
            throw new Exception('يرجى إدخال البريد الإلكتروني');
        }
        
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if (!$user) {
            throw new Exception('لا يوجد حساب مرتبط بهذا البريد الإلكتروني');
        }
        
        $token = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', time() + 1800);
        
        $stmt = $pdo->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)");
        $stmt->execute([$email, $token, $expiresAt]);
        
        $resetLink = "https://smart-saver.store/smart/reset_password.php?token=$token";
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
            
            $mail->isHTML(true);
            $mail->Subject = 'إعادة تعيين كلمة المرور';
            $mail->Body    = "
                <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; border: 1px solid #ddd; border-radius: 10px; overflow: hidden;'>
                    <div style='background-color: #4a6baf; color: white; padding: 20px; text-align: center;'>
                        <h1>إعادة تعيين كلمة المرور</h1>
                    </div>
                    <div style='padding: 30px;'>
                        <p style='font-size: 16px;'>مرحباً،</p>
                        <p style='font-size: 16px;'>لقد تلقيت هذا البريد لأنك طلبت إعادة تعيين كلمة المرور لحسابك.</p>
                        <p style='font-size: 16px;'>اضغط على الرابط أدناه لإعادة تعيين كلمة المرور:</p>
                        <div style='text-align: center; margin: 20px 0;'>
                            <a href='$resetLink' style='background-color: #4a6baf; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block;'>إعادة تعيين كلمة المرور</a>
                        </div>
                        <p style='font-size: 14px; color: #777;'>إذا لم تطلب هذا البريد، يرجى تجاهله.</p>
                        <p style='font-size: 14px; color: #777;'>هذا الرابط صالح لمدة 30 دقيقة فقط.</p>
                    </div>
                </div>
            ";
            
            $mail->send();
            
            $response = [
                'success' => true,
                'message' => 'تم إرسال رابط إعادة تعيين كلمة المرور إلى بريدك الإلكتروني. يرجى التحقق من صندوق الوارد.'
            ];
        } catch (Exception $e) {
            throw new Exception('فشل إرسال البريد الإلكتروني، يرجى المحاولة لاحقاً');
        }
    }
} catch (Exception $e) {
    $response = [
        'success' => false,
        'message' => $e->getMessage()
    ];
}

echo json_encode($response);