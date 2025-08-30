<?php
require 'config.php';

header('Content-Type: application/json');

$response = ['success' => false, 'message' => '', 'redirect_url' => ''];

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        $remember = $_POST['remember'] ?? 0;
        
        if (empty($email) || empty($password)) {
            throw new Exception('جميع الحقول مطلوبة');
        }
        
        $stmt = $pdo->prepare("SELECT * FROM stores WHERE email = ?");
        $stmt->execute([$email]);
        $store = $stmt->fetch();
        
        if ($store) {
            if ($store['status'] === 'pending') {
                throw new Exception('حسابك قيد المراجعة من قبل الإدارة');
            } elseif ($store['status'] === 'rejected') {
                throw new Exception('تم رفض طلبك. يرجى التواصل مع الإدارة');
            }
            
            if (!password_verify($password, $store['password'])) {
                throw new Exception('البريد الإلكتروني أو كلمة المرور غير صحيحة');
            }
            
            $_SESSION['store_id'] = $store['id'];
            $_SESSION['store_email'] = $store['email'];
            $_SESSION['store_name'] = $store['name'];
            $_SESSION['user_role'] = 'store_owner';
            
            if ($remember) {
                $token = bin2hex(random_bytes(32));
                $expiry = time() + 60 * 60 * 24 * 30; 
                
                $stmt = $pdo->prepare("INSERT INTO store_sessions (store_id, token, expires_at) VALUES (?, ?, ?)");
                $stmt->execute([$store['id'], $token, date('Y-m-d H:i:s', $expiry)]);
                
                setcookie('store_remember_token', $token, $expiry, '/');
            }

            if ($remember) {
                $token = bin2hex(random_bytes(32));
                $expiry = time() + 60 * 60 * 24 * 30;
                
                $stmt = $pdo->prepare("UPDATE stores SET remember_token = ?, token_expiry = ? WHERE id = ?");
                $stmt->execute([$token, date('Y-m-d H:i:s', $expiry), $store['id']]);
                
                setcookie('store_remember_token', $token, $expiry, '/');
            }
                        
            $stmt = $pdo->prepare("UPDATE stores SET last_login = NOW() WHERE id = ?");
            $stmt->execute([$store['id']]);
            
            $encrypted_id = base64_encode(openssl_encrypt($store['id'], 'AES-256-CBC', 'your-secret-key', 0, '1234567890123456'));
            
            $response = [
                'success' => true,
                'message' => 'تم تسجيل الدخول بنجاح',
                'redirect_url' => "store_dashboard.php?sid=" . urlencode($encrypted_id)
            ];
        } else {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if (!$user) {
                throw new Exception('البريد الإلكتروني أو كلمة المرور غير صحيحة');
            }
            
            if (!password_verify($password, $user['password'])) {
                throw new Exception('البريد الإلكتروني أو كلمة المرور غير صحيحة');
            }
            
            if (!$user['is_active']) {
                throw new Exception('الحساب معطل، يرجى التواصل مع الإدارة');
            }
            
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role'] = $user['role'];
            
            if ($remember) {
                $token = bin2hex(random_bytes(32));
                $expiry = time() + 60 * 60 * 24 * 30; 
                
                $stmt = $pdo->prepare("INSERT INTO user_sessions (user_id, token, expires_at) VALUES (?, ?, ?)");
                $stmt->execute([$user['id'], $token, date('Y-m-d H:i:s', $expiry)]);
                
                setcookie('remember_token', $token, $expiry, '/');
            }
            
            $stmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
            $stmt->execute([$user['id']]);
            
            $account_type = ($user['role'] == 'student') ? 'student' : 'non_student';
            
            $encrypted_id = base64_encode(openssl_encrypt($user['id'], 'AES-256-CBC', 'your-secret-key', 0, '1234567890123456'));
            $encrypted_type = base64_encode(openssl_encrypt($account_type, 'AES-256-CBC', 'your-secret-key', 0, '1234567890123456'));
            
            $response = [
                'success' => true,
                'message' => 'تم تسجيل الدخول بنجاح',
                'redirect_url' => "home.php?uid=" . urlencode($encrypted_id) . "&type=" . urlencode($encrypted_type)
            ];
        }
    }
} catch (Exception $e) {
    $response = [
        'success' => false,
        'message' => $e->getMessage()
    ];
}

echo json_encode($response);
?>