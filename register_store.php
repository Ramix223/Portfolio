<?php
require 'config1.php';

header('Content-Type: application/json');

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$response = ['success' => false, 'message' => ''];

function uploadLogo($file) {
    $uploadDir = 'uploads/logos/';
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
    $fileType = mime_content_type($file['tmp_name']);
    
    if (!in_array($fileType, $allowedTypes)) {
        throw new Exception('نوع الملف غير مسموح به. يرجى رفع صورة بصيغة JPEG أو PNG أو GIF');
    }

    $maxSize = 2 * 1024 * 1024;
    if ($file['size'] > $maxSize) {
        throw new Exception('حجم الملف كبير جداً. الحد الأقصى 2MB');
    }

    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid('logo_') . '.' . $extension;
    $targetPath = $uploadDir . $filename;

    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        throw new Exception('فشل في رفع لوجو المتجر');
    }

    return $targetPath;
}

try {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('طريقة الطلب غير مسموحة');
    }

    if (!isset($_SESSION['store_verification'])) {
        throw new Exception('لم يتم إرسال كود تحقق أو انتهت صلاحيته');
    }

    if ($_SESSION['store_verification']['expires_at'] < time()) {
        unset($_SESSION['store_verification']);
        throw new Exception('انتهت صلاحية كود التحقق، يرجى طلب كود جديد');
    }

    $requiredFields = [
        'storeName' => 'اسم المتجر مطلوب',
        'storeLocation' => 'موقع المتجر مطلوب',
        'verificationCode' => 'كود التحقق مطلوب',
        'businessType' => 'نوع التجارة مطلوب',
        'storePassword' => 'كلمة المرور مطلوبة',
        'confirmPassword' => 'تأكيد كلمة المرور مطلوب'
    ];

    foreach ($requiredFields as $field => $error) {
        if (!isset($_POST[$field]) || empty(trim($_POST[$field]))) {
            throw new Exception($error);
        }
    }

    if ($_POST['storePassword'] !== $_POST['confirmPassword']) {
        throw new Exception('كلمة المرور غير متطابقة');
    }

    if ($_POST['verificationCode'] !== $_SESSION['store_verification']['code']) {
        throw new Exception('كود التحقق غير صحيح');
    }

    if (!isset($_FILES['storeLogo']) || $_FILES['storeLogo']['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('لوجو المتجر مطلوب');
    }

    $logoPath = uploadLogo($_FILES['storeLogo']);

    $pdo->beginTransaction();

    try {
        $checkEmail = $pdo->prepare("SELECT id FROM stores WHERE email = ?");
        $checkEmail->execute([$_SESSION['store_verification']['email']]);
        
        if ($checkEmail->rowCount() > 0) {
            throw new Exception('البريد الإلكتروني مسجل بالفعل');
        }

        $stmt = $pdo->prepare("
            INSERT INTO stores (
                name, 
                logo, 
                location, 
                email, 
                business_type, 
                password, 
                is_verified, 
                status,
                created_at
            ) VALUES (?, ?, ?, ?, ?, ?, 1, 'pending', NOW())
        ");

        $hashedPassword = password_hash($_POST['storePassword'], PASSWORD_DEFAULT);
        $stmt->execute([
            trim($_POST['storeName']),
            $logoPath,
            trim($_POST['storeLocation']),
            $_SESSION['store_verification']['email'],
            $_POST['businessType'],
            $hashedPassword
        ]);

        $storeId = $pdo->lastInsertId();
        $pdo->commit();

        unset($_SESSION['store_verification']);

        $response['success'] = true;
        $response['message'] = 'تم تسجيل المتجر بنجاح، بانتظار موافقة الإدارة';
        $response['store_id'] = $storeId;

    } catch (PDOException $e) {
        $pdo->rollBack();
        
        if (isset($logoPath) && file_exists($logoPath)) {
            unlink($logoPath);
        }

        throw new Exception('حدث خطأ أثناء تسجيل المتجر: ' . $e->getMessage());
    }

} catch (PDOException $e) {
    $response['message'] = 'حدث خطأ في قاعدة البيانات: ' . $e->getMessage();
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
?>