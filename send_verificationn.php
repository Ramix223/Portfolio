<?php
require 'config1.php';

header('Content-Type: application/json');

$response = ['success' => false, 'message' => ''];

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('طريقة الطلب غير مسموحة');
    }

    if (!isset($_POST['email']) || empty(trim($_POST['email']))) {
        throw new Exception('البريد الإلكتروني مطلوب');
    }

    $email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('بريد إلكتروني غير صالح');
    }

    $stmt = $pdo->prepare("SELECT id FROM stores WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        throw new Exception('البريد الإلكتروني مسجل بالفعل');
    }

    $code = str_pad(mt_rand(0, 999999), 6, '0', STR_PAD_LEFT);
    $expiresAt = date('Y-m-d H:i:s', time() + (CODE_EXPIRY_MINUTES * 60));

    $_SESSION['store_verification'] = [
        'email' => $email,
        'code' => $code,
        'expires_at' => time() + (CODE_EXPIRY_MINUTES * 60)
    ];

    if (sendVerificationEmail($email, $code)) {
        $response['success'] = true;
        $response['message'] = 'تم إرسال رمز التحقق إلى بريدك الإلكتروني';
    } else {
        throw new Exception('فشل إرسال كود التحقق');
    }

} catch (PDOException $e) {
    $response['message'] = 'حدث خطأ في قاعدة البيانات: ' . $e->getMessage();
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
?>