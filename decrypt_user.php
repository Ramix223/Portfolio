<?php
require 'config.php';

header('Content-Type: application/json');

$response = ['success' => false, 'user' => null];

try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        if (!isset($_GET['uid'])) {
            throw new Exception('معرف المستخدم غير موجود');
        }

        $encryptedId = $_GET['uid'];
        $userId = openssl_decrypt(base64_decode($encryptedId), 'AES-256-CBC', 'your_secret_key', 0, 'your_iv_vector');
        
        if (!$userId) {
            throw new Exception('فك التشفير فشل');
        }

        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        if (!$user) {
            throw new Exception('المستخدم غير موجود');
        }

        $response = [
            'success' => true,
            'user' => [
                'id' => $user['id'],
                'name' => $user['first_name'] . ' ' . $user['last_name'],
                'email' => $user['email'],
                'role' => $user['role'],
                'type' => ($user['role'] == 'student') ? 'student' : 'non_student'
            ]
        ];
    }
} catch (Exception $e) {
    $response = [
        'success' => false,
        'message' => $e->getMessage()
    ];
}

echo json_encode($response);