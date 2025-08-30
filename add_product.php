<?php
require './php/config1.php';

// التحقق من الصلاحيات
$encrypted_id = $_GET['sid'] ?? '';
$store_id = openssl_decrypt(base64_decode($encrypted_id), 'AES-256-CBC', 'your-secret-key', 0, '1234567890123456');

if (!$store_id) {
    header("Location: log&in.html");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    try {
        $name = $_POST['name'];
        $description = $_POST['description'];
        $category = $_POST['category'];
        $original_price = $_POST['original_price'];
        $discounted_price = $_POST['discounted_price'];
        $target = $_POST['target'];
        $quantity = $_POST['quantity'];
        
        $image_path = '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../uploads/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $file_name = uniqid() . '.' . $file_ext;
            $target_file = $upload_dir . $file_name;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
                $image_path = $target_file;
            }
        }
        
        $stmt = $pdo->prepare("INSERT INTO products (store_id, name, description, category, original_price, discounted_price, target, quantity, image, created_at) 
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        $stmt->execute([$store_id, $name, $description, $category, $original_price, $discounted_price, $target, $quantity, $image_path]);
        
        header("Location: store_products.php?sid=$encrypted_id&success=1");
        exit();
        
    } catch (PDOException $e) {
        $error = "حدث خطأ في إضافة المنتج: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إضافة منتج جديد</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0"><i class="fas fa-plus-circle me-2"></i> إضافة منتج جديد</h4>
                    </div>
                    <div class="card-body">
                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger"><?= $error ?></div>
                        <?php endif; ?>
                        
                        <form method="POST" enctype="multipart/form-data">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">اسم المنتج</label>
                                    <input type="text" class="form-control" name="name" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">الفئة</label>
                                    <select class="form-select" name="category" required>
                                        <option value="كتب">كتب</option>
                                        <option value="قرطاسية">قرطاسية</option>
                                        <option value="إلكترونيات">إلكترونيات</option>
                                        <option value="ملابس">ملابس</option>
                                        <option value="أخرى">أخرى</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">وصف المنتج</label>
                                <textarea class="form-control" name="description" rows="3" required></textarea>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">السعر الأصلي</label>
                                    <input type="number" class="form-control" name="original_price" step="0.01" min="0" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">السعر بعد الخصم</label>
                                    <input type="number" class="form-control" name="discounted_price" step="0.01" min="0">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">الكمية المتاحة</label>
                                    <input type="number" class="form-control" name="quantity" min="0" value="1" required>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">المستهدف</label>
                                    <select class="form-select" name="target" required>
                                        <option value="student">طلاب فقط</option>
                                        <option value="non_student">غير الطلاب</option>
                                        <option value="all">للجميع</option>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">صورة المنتج</label>
                                    <input type="file" class="form-control" name="image" accept="image/*" required>
                                </div>
                            </div>
                            
                            <div class="d-grid">
                                <button type="submit" name="add_product" class="btn btn-primary btn-lg">
                                    <i class="fas fa-save me-2"></i> حفظ المنتج
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>