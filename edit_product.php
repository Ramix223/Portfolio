<?php
require './php/auth.php';

$store = checkAuth($_GET['sid'] ?? '', $_COOKIE['store_token'] ?? '');
if (!$store) {
    header("Location: login.php");
    exit();
}

$product = null;
if (isset($_GET['id'])) {
    $product = $pdo->prepare("SELECT * FROM products WHERE id = ? AND store_id = ?")
        ->execute([$_GET['id'], $store['id']])->fetch();
    if (!$product) {
        header("Location: products.php?sid=" . $_GET['sid']);
        exit();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $description = $_POST['description'];
    $price = $_POST['price'];
    $quantity = $_POST['quantity'];
    $category = $_POST['category'];
    
    $image = $product['image'] ?? null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = './php/uploads/products/';
        $file_ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $file_name = uniqid() . '.' . $file_ext;
        move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $file_name);
        $image = $file_name;
    }
    
    if ($product) {
        $pdo->prepare("UPDATE products SET name = ?, description = ?, price = ?, 
                      quantity = ?, category = ?, image = ? WHERE id = ? AND store_id = ?")
            ->execute([$name, $description, $price, $quantity, $category, $image, $product['id'], $store['id']]);
    } else {
        $pdo->prepare("INSERT INTO products (store_id, name, description, price, quantity, category, image) 
                      VALUES (?, ?, ?, ?, ?, ?, ?)")
            ->execute([$store['id'], $name, $description, $price, $quantity, $category, $image]);
    }
    
    header("Location: products.php?sid=" . $_GET['sid']);
    exit();
}
?>


<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تعديل المنتج - <?= htmlspecialchars($product['name']) ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="card">
    <div class="card-header">
        <h4><?= $product ? 'تعديل المنتج' : 'إضافة منتج جديد' ?></h4>
    </div>
    
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data">
            <div class="mb-3">
                <label class="form-label">اسم المنتج</label>
                <input type="text" class="form-control" name="name" value="<?= $product['name'] ?? '' ?>" required>
            </div>
            
            <div class="mb-3">
                <label class="form-label">الوصف</label>
                <textarea class="form-control" name="description" rows="3"><?= $product['description'] ?? '' ?></textarea>
            </div>
            
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">السعر (ر.س)</label>
                    <input type="number" step="0.01" class="form-control" name="price" value="<?= $product['price'] ?? '' ?>" required>
                </div>
                
                <div class="col-md-6 mb-3">
                    <label class="form-label">الكمية المتاحة</label>
                    <input type="number" class="form-control" name="quantity" value="<?= $product['quantity'] ?? 0 ?>" required>
                </div>
            </div>
            
            <div class="mb-3">
                <label class="form-label">التصنيف</label>
                <select class="form-select" name="category" required>
                    <option value="">اختر التصنيف</option>
                    <option value="كتب" <?= ($product['category'] ?? '') === 'كتب' ? 'selected' : '' ?>>كتب</option>
                    <option value="قرطاسية" <?= ($product['category'] ?? '') === 'قرطاسية' ? 'selected' : '' ?>>قرطاسية</option>
                    <option value="إلكترونيات" <?= ($product['category'] ?? '') === 'إلكترونيات' ? 'selected' : '' ?>>إلكترونيات</option>
                </select>
            </div>
            
            <div class="mb-3">
                <label class="form-label">صورة المنتج</label>
                <input type="file" class="form-control" name="image" <?= !isset($product) ? 'required' : '' ?>>
                <?php if (isset($product) && $product['image']): ?>
                <div class="mt-2">
                    <img src="./php/uploads/products/<?= $product['image'] ?>" width="100">
                    <small class="text-muted">الصورة الحالية</small>
                </div>
                <?php endif; ?>
            </div>
            
            <button type="submit" class="btn btn-primary">
                <?= $product ? 'حفظ التعديلات' : 'إضافة المنتج' ?>
            </button>
        </form>
    </div>
</div>
</body>
</html>