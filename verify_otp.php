<?php
require 'config.php';

header('Content-Type: application/json');

try {
    $email = $_POST['email'] ?? '';
    $otp = $_POST['otp'] ?? '';
    
    if (empty($email) || empty($otp)) {
        throw new Exception('البريد الإلكتروني ورمز التحقق مطلوبان');
    }
    
    $otp = preg_replace('/[^0-9]/', '', $otp);
    
    error_log("محاولة التحقق - البريد: $email, الرمز المدخل: $otp");
    
    $stmt = $pdo->prepare("SELECT 
                            vc.*,
                            NOW() AS server_time,
                            TIMESTAMPDIFF(SECOND, NOW(), vc.expires_at) AS seconds_remaining,
                            u.email AS user_email
                          FROM verification_codes vc
                          LEFT JOIN users u ON vc.email = u.email
                          WHERE vc.email = :email 
                          AND vc.code = :code
                          AND vc.is_used = 0");
    $stmt->execute([':email' => $email, ':code' => $otp]);
    $codeRecord = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$codeRecord) {
        throw new Exception('رمز التحقق غير صحيح أو غير موجود');
    }
    
    error_log("بيانات الرمز: " . print_r($codeRecord, true));
    
    $currentTime = time();
    $expiryTime = strtotime($codeRecord['expires_at']);
    
    if ($currentTime > $expiryTime) {
        throw new Exception('انتهت صلاحية رمز التحقق. يرجى طلب رمز جديد.');
    }
    
    // تحديث حالة الرمز إلى مستخدم
    $updateStmt = $pdo->prepare("UPDATE verification_codes SET is_used = 1 WHERE id = ?");
    $updateStmt->execute([$codeRecord['id']]);
    
    // تحديث حالة المستخدم
    $userUpdate = $pdo->prepare("UPDATE users SET is_verified = 1 WHERE email = ?");
    $userUpdate->execute([$email]);
    
    echo json_encode([
        'success' => true,
        'message' => 'تم التحقق من البريد الإلكتروني بنجاح',
        'debug' => [
            'server_time' => $codeRecord['server_time'],
            'expires_at' => $codeRecord['expires_at'],
            'seconds_remaining' => $codeRecord['seconds_remaining']
        ]
    ]);
    
} catch (Exception $e) {
    error_log("خطأ في التحقق: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'debug' => $codeRecord ?? null
    ]);
}
?>