<?php
require 'config.php';

function login($email, $password) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT * FROM stores WHERE email = ?");
    $stmt->execute([$email]);
    $store = $stmt->fetch();
    
    if ($store && password_verify($password, $store['password'])) {
        if ($store['status'] !== 'approved') {
            return ['error' => $store['status'] === 'pending' ? 
                'حسابك قيد المراجعة من قبل الإدارة' : 
                'تم رفض طلبك. السبب: ' . ($store['admin_notes'] ?? $store['notes'] ?? 'يرجى التواصل مع الإدارة')];
        }
        
        $pdo->prepare("UPDATE stores SET last_login = NOW() WHERE id = ?")->execute([$store['id']]);
        
        $token = bin2hex(random_bytes(32));
        $expires_at = date('Y-m-d H:i:s', strtotime('+1 day'));
        
        $pdo->prepare("INSERT INTO store_sessions (store_id, token, expires_at) VALUES (?, ?, ?)")
            ->execute([$store['id'], $token, $expires_at]);
        
        return [
            'store_id' => encryptId($store['id']),
            'token' => $token,
            'store_data' => $store
        ];
    }
    
    return ['error' => 'البريد الإلكتروني أو كلمة المرور غير صحيحة'];
}

function checkAuth($encrypted_id, $token) {
    global $pdo;
    
    $store_id = decryptId($encrypted_id);
    if (!$store_id) return false;
    
    $stmt = $pdo->prepare("SELECT s.* FROM stores s 
                          JOIN store_sessions ss ON s.id = ss.store_id 
                          WHERE s.id = ? AND ss.token = ? AND ss.expires_at > NOW()");
    $stmt->execute([$store_id, $token]);
    return $stmt->fetch();
}

function logout($encrypted_id, $token) {
    global $pdo;
    
    $store_id = decryptId($encrypted_id);
    if (!$store_id) return false;
    
    return $pdo->prepare("DELETE FROM store_sessions WHERE store_id = ? AND token = ?")
        ->execute([$store_id, $token]);
}
?>