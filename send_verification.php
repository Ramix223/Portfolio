<?php
require 'config.php';

header('Content-Type: application/json');

try {
    $email = $_POST['email'] ?? '';
    $type = $_POST['type'] ?? '';
    
    if (empty($email) || empty($type)) {
        throw new Exception('البريد الإلكتروني ونوع المستخدم مطلوبان');
    }

    $userCheck = $pdo->prepare("SELECT email FROM users WHERE email = ?");
    $userCheck->execute([$email]);
    
    if (!$userCheck->fetch()) {
        $insertUser = $pdo->prepare("INSERT INTO users (email, is_verified, role) VALUES (?, 0, ?)");
        $insertUser->execute([$email, $type === 'student' ? 'student' : 'non_student']);
    }

    $code = str_pad(mt_rand(0, 99999), 5, '0', STR_PAD_LEFT);
    $expiresAt = date('Y-m-d H:i:s', strtotime('+15 minutes'));

    $pdo->prepare("DELETE FROM verification_codes WHERE email = ?")->execute([$email]);
    
    $stmt = $pdo->prepare("INSERT INTO verification_codes (email, code, expires_at) VALUES (?, ?, ?)");
    $stmt->execute([$email, $code, $expiresAt]);
    
    sendVerificationEmail($email, $code);
    
    echo json_encode([
        'success' => true,
        'message' => 'تم إرسال رمز التحقق إلى بريدك الإلكتروني'
    ]);
    
} catch (PDOException $e) {
    if ($e->getCode() == '23000') {
        error_log("Foreign key violation for email: $email");
        echo json_encode([
            'success' => false,
            'message' => 'حدث خطأ في النظام. يرجى المحاولة مرة أخرى أو التواصل مع الدعم الفني.'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'حدث خطأ غير متوقع: ' . $e->getMessage()
        ]);
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>