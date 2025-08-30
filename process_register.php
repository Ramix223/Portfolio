<?php
require 'config.php';

header('Content-Type: application/json');

$response = ['success' => false, 'message' => ''];

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'send_verification_code') {
            $email = $_POST['email'] ?? '';
            $userType = $_POST['user_type'] ?? '';
            
            if (!validateEmailByUserType($email, $userType)) {
                throw new Exception($userType === 'student' ? 
                    'يجب استخدام بريد جامعي ينتهي بـ @stu.najah.edu' : 
                    'يجب استخدام بريد من نطاق gmail أو yahoo أو outlook');
            }
            
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                throw new Exception('هذا البريد الإلكتروني مسجل مسبقاً');
            }
            
            $verificationCode = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
            $expiresAt = date('Y-m-d H:i:s', time() + 900);
            
            $stmt = $pdo->prepare("INSERT INTO verification_codes (email, code, type, expires_at) 
                                  VALUES (?, ?, 'email_verification', ?)");
            $stmt->execute([$email, $verificationCode, $expiresAt]);
            
            if (sendVerificationEmail($email, $verificationCode)) {
                $response = [
                    'success' => true,
                    'message' => 'تم إرسال رمز التحقق إلى بريدك الإلكتروني',
                    'expire_time' => 900 
                ];
            } else {
                throw new Exception('فشل إرسال رمز التحقق، يرجى المحاولة لاحقاً');
            }
            
        } elseif ($action === 'register') {
            $firstName = $_POST['first_name'] ?? '';
            $lastName = $_POST['last_name'] ?? '';
            $email = $_POST['email'] ?? '';
            $verificationCode = $_POST['verification_code'] ?? '';
            $password = $_POST['password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';
            $studentId = $_POST['student_id'] ?? null;
            $userType = $_POST['user_type'] ?? '';
            
            if (empty($firstName) || empty($lastName) || empty($email) || empty($verificationCode) || empty($password) || empty($confirmPassword)) {
                throw new Exception('جميع الحقول مطلوبة');
            }
            
            if ($password !== $confirmPassword) {
                throw new Exception('كلمة المرور غير متطابقة');
            }
            
            if (strlen($password) < 8) {
                throw new Exception('كلمة المرور يجب أن تكون 8 أحرف على الأقل');
            }
            
            $stmt = $pdo->prepare("SELECT id, expires_at FROM verification_codes 
                                  WHERE email = ? AND code = ? AND type = 'email_verification' 
                                  AND used_at IS NULL ORDER BY created_at DESC LIMIT 1");
            $stmt->execute([$email, $verificationCode]);
            $codeRecord = $stmt->fetch();
            
            if (!$codeRecord) {
                throw new Exception('رمز التحقق غير صحيح أو منتهي الصلاحية');
            }
            
            if (strtotime($codeRecord['expires_at']) < time()) {
                throw new Exception('انتهت صلاحية رمز التحقق');
            }
            
            if (!validateEmailByUserType($email, $userType)) {
                throw new Exception($userType === 'student' ? 
                    'يجب استخدام بريد جامعي ينتهي بـ @stu.najah.edu' : 
                    'يجب استخدام بريد من نطاق gmail أو yahoo أو outlook');
            }
            
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                throw new Exception('هذا البريد الإلكتروني مسجل مسبقاً');
            }
            
            if ($userType === 'student' && !empty($studentId)) {
                $stmt = $pdo->prepare("SELECT id FROM users WHERE student_id = ?");
                $stmt->execute([$studentId]);
                if ($stmt->fetch()) {
                    throw new Exception('رقم الجامعي مسجل مسبقاً');
                }
            }
            
            $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
            $role = $userType === 'student' ? 'student' : 'non_student';
            
            $pdo->beginTransaction();
            
            try {
                $stmt = $pdo->prepare("INSERT INTO users (first_name, last_name, email, password, role, student_id, email_verified, created_at) 
                                      VALUES (?, ?, ?, ?, ?, ?, 1, NOW())");
                $stmt->execute([$firstName, $lastName, $email, $hashedPassword, $role, $studentId]);
                
                $stmt = $pdo->prepare("UPDATE verification_codes SET used_at = NOW() WHERE id = ?");
                $stmt->execute([$codeRecord['id']]);
                
                $pdo->commit();
                
               $response = [
                    'success' => true,
                    'message' => 'تم تسجيل الحساب بنجاح! يتم توجيهك إلى صفحة تسجيل الدخول...',
                    'redirect' => '../log&in.html' 
                ];
            } catch (Exception $e) {
                $pdo->rollBack();
                throw new Exception('فشل في تسجيل المستخدم: ' . $e->getMessage());
            }
        }
    }
} catch (Exception $e) {
    $response = [
        'success' => false,
        'message' => $e->getMessage(),
        'redirect' => ''
    ];
}

echo json_encode($response);