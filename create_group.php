<?php
session_start();
require 'config.php';

header('Content-Type: application/json');

$response = ['success' => false, 'message' => ''];

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('طريقة الطلب غير صحيحة');
    }
    
    if ($_SESSION['user_role'] !== 'admin' && $_SESSION['user_role'] !== 'student') {
        throw new Exception('ليس لديك صلاحية لإنشاء مجموعة');
    }
    
    $offer_id = $_POST['offer_id'] ?? null;
    $group_name = $_POST['group_name'] ?? '';
    $members = $_POST['members'] ?? [];
    
    if (!$offer_id) {
        throw new Exception('معرف العرض مطلوب');
    }
    
    $stmt = $pdo->prepare("SELECT * FROM offers WHERE id = ?");
    $stmt->execute([$offer_id]);
    $offer = $stmt->fetch();
    
    if (!$offer) {
        throw new Exception('العرض غير موجود');
    }
    
    $total_members = count($members) + 1;
    
    if ($total_members < $offer['min_group']) {
        throw new Exception("يجب أن تكون المجموعة مكونة من {$offer['min_group']} أشخاص على الأقل");
    }
    
    if ($total_members > $offer['max_group']) {
        throw new Exception("يجب أن تكون المجموعة مكونة من {$offer['max_group']} أشخاص كحد أقصى");
    }
    
    $pdo->beginTransaction();
    
    $stmt = $pdo->prepare("INSERT INTO groups (offer_id, leader_id, group_name, created_at) VALUES (?, ?, ?, NOW())");
    $stmt->execute([$offer_id, $_SESSION['user_id'], $group_name]);
    $group_id = $pdo->lastInsertId();
    
    $stmt = $pdo->prepare("INSERT INTO group_members (group_id, user_id, status) VALUES (?, ?, 'pending')");
    
    foreach ($members as $email) {
        $user_stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $user_stmt->execute([$email]);
        $user = $user_stmt->fetch();
        
        if ($user) {
            $stmt->execute([$group_id, $user['id']]);
        }
    }
    
    $pdo->prepare("INSERT INTO group_members (group_id, user_id, status) VALUES (?, ?, 'accepted')")
        ->execute([$group_id, $_SESSION['user_id']]);
    
    $pdo->commit();
    
    $response = [
        'success' => true,
        'message' => 'تم إنشاء المجموعة بنجاح',
        'group_id' => $group_id
    ];
    
} catch (Exception $e) {
    $pdo->rollBack();
    $response = [
        'success' => false,
        'message' => $e->getMessage()
    ];
}

echo json_encode($response);
?>