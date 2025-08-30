<?php
require './php/config1.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$encrypted_id = $_GET['sid'] ?? '';
if (empty($encrypted_id)) {
    $_SESSION['error'] = "معرف المتجر غير صالح";
    header("Location: ./log&in.html");
    exit();
}

$store_id = openssl_decrypt(base64_decode($encrypted_id), 'AES-256-CBC', 'your-secret-key', 0, '1234567890123456');
if (!$store_id) {
    $_SESSION['error'] = "فشل فك تشفير معرف المتجر";
    header("Location: ./log&in.html");
    exit();
}

try {
    $stmt = $pdo->prepare("SELECT * FROM stores WHERE id = ?");
    if (!$stmt->execute([$store_id])) {
        throw new Exception("فشل تنفيذ استعلام المتجر");
    }
    
    $store = $stmt->fetch();
    if (!$store) {
        $_SESSION['error'] = "المتجر غير موجود";
        header("Location: ./log&in.html");
        exit();
    }

    if ($store['status'] !== 'approved') {
        if ($store['status'] === 'pending') {
            $_SESSION['store_message'] = "حسابك قيد المراجعة من قبل الإدارة";
        } elseif ($store['status'] === 'rejected') {
            $notes = $store['admin_notes'] ?? $store['notes'] ?? "يرجى التواصل مع الإدارة";
            $_SESSION['store_message'] = "تم رفض طلبك. السبب: " . $notes;
        }
        header("Location: ./log&in.html");
        exit();
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_offer'])) {
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $category = $_POST['category'] ?? '';
    $original_price = $_POST['original_price'] ?? 0;
    $discounted_price = $_POST['discounted_price'] ?? $original_price;
    $keywords = $_POST['keywords'] ?? '';
    $quantity = $_POST['quantity'] ?? 0;
    $offer_days = $_POST['offer_days'] ?? 1;
    $target = $_POST['target'] ?? 'all';
    $city = $_POST['city'] ?? '';
    $min_group = $_POST['min_group'] ?? 1;
    $max_group = $_POST['max_group'] ?? 10;
    $coupon_code = $_POST['coupon_code'] ?? '';

    if (empty($coupon_code)) {
        $coupon_code = strtoupper(substr(uniqid('CPN'), -6));
    }

    $contact_number = $_POST['contact_number'] ?? '';
    $full_number = '05' . $contact_number;
    $is_valid_number = preg_match('/^\d{8}$/', $contact_number);

    if (empty($title) || empty($description) || $original_price <= 0 || $quantity <= 0 || $offer_days <= 0 || !$is_valid_number) {
        $_SESSION['error'] = "الرجاء إدخال جميع البيانات المطلوبة بشكل صحيح، بما في ذلك رقم التواصل المكون من 8 أرقام بعد 05.";
    } else {
        $start_date = date('Y-m-d H:i:s');
        $end_date = date('Y-m-d H:i:s', strtotime("+$offer_days days"));

        $image_url = 'https://via.placeholder.com/500x300?text=Offer+Image';
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = './php/uploads/offers/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            $file_ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $file_name = uniqid('offer_') . '.' . $file_ext;

            if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $file_name)) {
                $image_url = 'uploads/offers/' . $file_name;
            }
        }

        $store_id = $_SESSION['store_id'] ?? null;
        $encrypted_id = $_GET['sid'] ?? '';

        if (!$store_id) {
            $_SESSION['error'] = "معرف المتجر غير موجود.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO offers 
                (store_id, title, description, category, original_price, discounted_price, 
                keywords, quantity, image_url, start_date, end_date, target, contact_number, 
                min_group, max_group, coupon_code, city, created_at, is_active) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), 1)");

            $success = $stmt->execute([
                $store_id,
                $title,
                $description,
                $category,
                $original_price,
                $discounted_price,
                $keywords,
                $quantity,
                $image_url,
                $start_date,
                $end_date,
                $target,
                $full_number,
                $min_group,
                $max_group,
                $coupon_code,
                $city
            ]);

            if ($success) {
                $_SESSION['success'] = "تم إضافة العرض بنجاح";
                header("Location: store_products.php?sid=" . urlencode($encrypted_id));
                exit();
            } else {
                $_SESSION['error'] = "حدث خطأ أثناء إضافة العرض.";
            }
        }
    }
}
    
    $stmt = $pdo->prepare("SELECT * FROM offers WHERE store_id = ? ORDER BY created_at DESC");
    $stmt->execute([$store_id]);
    $offers = $stmt->fetchAll();
    
    $active_offers = array_filter($offers, function($offer) {
        return strtotime($offer['end_date']) > time() && $offer['is_active'] == 1;
    });
    
    $expired_offers = array_filter($offers, function($offer) {
        return strtotime($offer['end_date']) <= time() || $offer['is_active'] == 0;
    });

} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $_SESSION['error'] = "حدث خطأ في قاعدة البيانات";
    header("Location: ./log&in.html");
    exit();
} catch (Exception $e) {
    error_log("General error: " . $e->getMessage());
    $_SESSION['error'] = $e->getMessage();
    header("Location: ./log&in.html");
    exit();
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة العروض - <?= htmlspecialchars($store['name'] ?? '') ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #1d4f91;
            --secondary-color: #4a6baf;
            --store-color: #28a745;
        }
        
        body {
            font-family: 'Tajawal', sans-serif;
            background-color: #f8f9fa;
        }
        
        .sidebar {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            height: 100vh;
            position: fixed;
            width: 250px;
            transition: all 0.3s;
            z-index: 1000;
        }
        
        .sidebar-header {
            padding: 20px;
            background-color: rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .store-profile {
            text-align: center;
            padding: 20px 10px;
            border-bottom: 1px solid rgba(255,255,255,0.2);
        }
        
        .store-logo {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 50%;
            border: 3px solid white;
            margin-bottom: 10px;
        }
        
        .store-name {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .store-status {
            background-color: var(--store-color);
            color: white;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 12px;
            display: inline-block;
        }
        
        .sidebar-menu {
            padding: 0;
            list-style: none;
        }
        
        .sidebar-menu li {
            padding: 10px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            transition: all 0.3s;
        }
        
        .sidebar-menu li:hover {
            background-color: rgba(255,255,255,0.1);
        }
        
        .sidebar-menu li a {
            color: white;
            text-decoration: none;
            display: block;
        }
        
        .sidebar-menu li.active {
            background-color: rgba(255,255,255,0.2);
        }
        
        .sidebar-menu li i {
            width: 20px;
            text-align: center;
            margin-left: 10px;
        }
        
        .main-content {
            margin-right: 250px;
            padding: 20px;
            transition: all 0.3s;
        }
        
        .offer-card {
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            transition: all 0.3s;
            border: 1px solid #eee;
        }
        
        .offer-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        
        .offer-img {
            height: 180px;
            object-fit: cover;
            width: 100%;
        }
        
        .offer-badge {
            position: absolute;
            top: 10px;
            left: 10px;
            z-index: 1;
        }
        
        .price-original {
            text-decoration: line-through;
            color: #6c757d;
        }
        
        .price-discounted {
            color: #dc3545;
            font-weight: bold;
            font-size: 1.2rem;
        }
        
        .offer-target {
            position: absolute;
            top: 10px;
            right: 10px;
            z-index: 1;
        }
        
        .progress {
            height: 5px;
        }
        
        .progress-bar {
            background-color: var(--primary-color);
        }
        
        .remaining-days {
            font-size: 0.8rem;
            color: #6c757d;
        }
        
        .keywords-badge {
            background-color: #e9ecef;
            color: #495057;
            margin: 2px;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                width: 0;
                overflow: hidden;
            }
            
            .main-content {
                margin-right: 0;
            }
            
            .sidebar.active {
                width: 250px;
            }
            
            .main-content.active {
                margin-right: 250px;
            }
        }
    </style>
</head>
<body>
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <h4>لوحة التحكم</h4>
        </div>
        
        <div class="store-profile">
            <img src="./php/<?= htmlspecialchars($store['logo'] ?? 'default-store.png') ?>" class="store-logo" alt="لوجو المتجر">
            <div class="store-name"><?= htmlspecialchars($store['name'] ?? '') ?></div>
            <span class="store-status">نشط</span>
        </div>
        
        <ul class="sidebar-menu">
            <li>
                <a href="store_dashboard.php?sid=<?= urlencode($encrypted_id) ?>"><i class="fas fa-tachometer-alt"></i> الرئيسية</a>
            </li>
            <li>
                <a href="store_products.php?sid=<?= urlencode($encrypted_id) ?>"><i class="fas fa-box"></i> المنتجات</a>
            </li>
            <li class="active">
                <a href="store_products.php?sid=<?= urlencode($encrypted_id) ?>"><i class="fas fa-tags"></i> العروض</a>
            </li>
        </ul>
    </div>

    <div class="main-content" id="mainContent">
        <button class="btn btn-primary d-md-none mb-3" id="sidebarToggle">
            <i class="fas fa-bars"></i>
        </button>
        
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-tags me-2"></i> إدارة العروض</h2>
            <div>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addOfferModal">
                    <i class="fas fa-plus me-1"></i> إضافة عرض جديد
                </button>
            </div>
        </div>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?= $_SESSION['error'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= $_SESSION['success'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
        
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-chart-pie me-2"></i> ملخص العروض</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3">
                        <div class="card bg-white">
                            <div class="card-body text-center">
                                <div class="text-primary">
                                    <i class="fas fa-tags fa-2x"></i>
                                </div>
                                <div class="h4"><?= count($offers) ?></div>
                                <div class="text-muted">إجمالي العروض</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3">
                        <div class="card bg-white">
                            <div class="card-body text-center">
                                <div class="text-success">
                                    <i class="fas fa-bolt fa-2x"></i>
                                </div>
                                <div class="h4"><?= count($active_offers) ?></div>
                                <div class="text-muted">عروض نشطة</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3">
                        <div class="card bg-white">
                            <div class="card-body text-center">
                                <div class="text-warning">
                                    <i class="fas fa-clock fa-2x"></i>
                                </div>
                                <div class="h4"><?= count($expired_offers) ?></div>
                                <div class="text-muted">عروض منتهية</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3">
                        <div class="card bg-white">
                            <div class="card-body text-center">
                                <div class="text-info">
                                    <i class="fas fa-users fa-2x"></i>
                                </div>
                                <div class="h4">
                                    <?= count(array_filter($offers, function($o) { return $o['target'] === 'student'; })) ?>
                                </div>
                                <div class="text-muted">عروض للطلاب</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="card mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="fas fa-bolt me-2 text-warning"></i> العروض النشطة</h5>
            </div>
            <div class="card-body">
                <?php if (empty($active_offers)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-tags fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">لا توجد عروض نشطة حالياً</h5>
                        <p class="text-muted">يمكنك إضافة عروض جديدة لعرضها هنا</p>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addOfferModal">
                            <i class="fas fa-plus me-1"></i> إضافة عرض جديد
                        </button>
                    </div>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($active_offers as $offer): 
                           $days_left = floor((strtotime($offer['end_date']) - time()) / (60 * 60 * 24));
                            $offer_duration = $offer['offer_days'] ?? 7;
                            $progress = min(100, (1 - ($days_left / $offer_duration)) * 100);
                        ?>
                        <div class="col-md-4">
                            <div class="offer-card">
                                <div class="position-relative">
                                    <img src="./php/<?= htmlspecialchars($offer['image_url']) ?>" class="offer-img" alt="صورة العرض">
                                    <span class="offer-badge badge bg-danger">
                                        <?= round((($offer['original_price'] - $offer['discounted_price']) / $offer['original_price']) * 100) ?>%
                                    </span>
                                    <span class="offer-target badge bg-<?= 
                                        $offer['target'] === 'student' ? 'info' : 
                                        ($offer['target'] === 'non_student' ? 'warning' : 'secondary') 
                                    ?>">
                                        <?= 
                                            $offer['target'] === 'student' ? 'للطلاب' : 
                                            ($offer['target'] === 'non_student' ? 'غير الطلاب' : 'للجميع') 
                                        ?>
                                    </span>
                                </div>
                                <div class="p-3">
                                    <h5><?= htmlspecialchars($offer['title']) ?></h5>
                                    <p class="text-muted small"><?= htmlspecialchars($offer['description']) ?></p>
                                    
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <div>
                                            <span class="price-original"><?= number_format($offer['original_price'], 2) ?> ش.ف</span>
                                            <span class="price-discounted"><?= number_format($offer['discounted_price'], 2) ?> ش.ف</span>
                                        </div>
                                        <span class="badge bg-light text-dark">المتبقي: <?= $offer['quantity'] ?></span>
                                    </div>
                                    
                                    <div class="mb-2">
                                        <?php 
                                        $keywords = explode(',', $offer['keywords']);
                                        foreach ($keywords as $keyword): 
                                            if (!empty(trim($keyword))):
                                        ?>
                                            <span class="keywords-badge"><?= htmlspecialchars(trim($keyword)) ?></span>
                                        <?php 
                                            endif;
                                        endforeach; 
                                        ?>
                                    </div>
                                    
                                    <div class="progress mb-2">
                                        <div class="progress-bar" role="progressbar" style="width: <?= $progress ?>%" 
                                             aria-valuenow="<?= $progress ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                    </div>
                                    
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="remaining-days">
                                            <i class="far fa-clock me-1"></i>
                                            <?= $days_left > 0 ? "متبقي $days_left يوم" : "ينتهي اليوم" ?>
                                        </span>
                                        <div class="btn-group">
                                            <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" 
                                                    data-bs-target="#editOfferModal" onclick="loadOfferData(<?= $offer['id'] ?>)">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <a href="store_products.php?sid=<?= urlencode($encrypted_id) ?>&end=<?= $offer['id'] ?>" 
                                               class="btn btn-sm btn-outline-danger" 
                                               onclick="return confirm('هل أنت متأكد من إنهاء هذا العرض؟')">
                                                <i class="fas fa-stop"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="fas fa-history me-2 text-muted"></i> العروض المنتهية</h5>
            </div>
            <div class="card-body">
                <?php if (empty($expired_offers)): ?>
                    <div class="text-center py-3">
                        <i class="fas fa-check-circle fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">لا توجد عروض منتهية</h5>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>العرض</th>
                                    <th>السعر</th>
                                    <th>الكمية</th>
                                    <th>الفئة</th>
                                    <th>الفترة</th>
                                    <th>الحالة</th>
                                    <th>الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($expired_offers as $index => $offer): ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <img src="./php/<?= htmlspecialchars($offer['image_url']) ?>" 
                                                 class="rounded me-2" width="40" height="40" alt="صورة العرض">
                                            <div>
                                                <h6 class="mb-0"><?= htmlspecialchars($offer['title']) ?></h6>
                                                <small class="text-muted"><?= htmlspecialchars($offer['category']) ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="price-original"><?= number_format($offer['original_price'], 2) ?></span><br>
                                        <span class="price-discounted"><?= number_format($offer['discounted_price'], 2) ?></span>
                                    </td>
                                    <td><?= $offer['quantity'] ?></td>
                                    <td>
                                        <span class="badge bg-<?= 
                                            $offer['target'] === 'student' ? 'info' : 
                                            ($offer['target'] === 'non_student' ? 'warning' : 'secondary') 
                                        ?>">
                                            <?= 
                                                $offer['target'] === 'student' ? 'طلاب' : 
                                                ($offer['target'] === 'non_student' ? 'غير الطلاب' : 'للجميع') 
                                            ?>
                                        </span>
                                    </td>
                                    <td>
                                        <small>
                                            <?= date('Y/m/d', strtotime($offer['start_date'])) ?><br>
                                            <?= date('Y/m/d', strtotime($offer['end_date'])) ?>
                                        </small>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?= $offer['is_active'] ? 'success' : 'secondary' ?>">
                                            <?= $offer['is_active'] ? 'نشط' : 'منتهي' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="btn-group">
                                            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" 
                                                    data-bs-target="#editOfferModal" onclick="loadOfferData(<?= $offer['id'] ?>)">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <a href="store_products.php?sid=<?= urlencode($encrypted_id) ?>&delete=<?= $offer['id'] ?>" 
                                               class="btn btn-sm btn-outline-danger" 
                                               onclick="return confirm('هل أنت متأكد من حذف هذا العرض؟')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="modal fade" id="addOfferModal" tabindex="-1" aria-labelledby="addOfferModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="addOfferModalLabel"><i class="fas fa-plus-circle me-2"></i> إضافة عرض جديد</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="title" class="form-label">اسم العرض <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="title" name="title" required>
                            </div>

                            <div class="mb-3">
                                <label for="description" class="form-label">وصف العرض <span class="text-danger">*</span></label>
                                <textarea class="form-control" id="description" name="description" rows="3" required></textarea>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="original_price" class="form-label">السعر الأصلي (ش.ف) <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" min="0" class="form-control" id="original_price" name="original_price" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="discounted_price" class="form-label">السعر بعد الخصم (ش.ف) <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" min="0" class="form-control" id="discounted_price" name="discounted_price" required>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="storeCity" class="form-label">
                                    <i class="fas fa-map-marker-alt me-1"></i> مدينة المتجر
                                </label>
                                <select class="form-select" id="storeCity" name="city" required>
                                    <option value="">اختر المدينة</option>
                                    <option value="أريحا">أريحا</option>
                                    <option value="بيت لحم">بيت لحم</option>
                                    <option value="جنين">جنين</option>
                                    <option value="الخليل">الخليل</option>
                                    <option value="نابلس">نابلس</option>
                                    <option value="طولكرم">طولكرم</option>
                                    <option value="قلقيلية">قلقيلية</option>
                                    <option value="رام الله">رام الله</option>
                                    <option value="سلفيت">سلفيت</option>
                                    <option value="طوباس">طوباس</option>
                                    <option value="غزة">غزة</option>
                                    <option value="خانيونس">خانيونس</option>
                                    <option value="رفح">رفح</option>
                                    <option value="دير البلح">دير البلح</option>
                                    <option value="الوسطى">الوسطى</option>
                                    <option value="القدس">القدس</option>
                                </select>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="min_group" class="form-label">حد الأدنى للمجموعات <span class="text-danger">*</span></label>
                                    <input type="number" min="1" class="form-control" id="min_group" name="min_group" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="max_group" class="form-label">حد الأقصى للمجموعات <span class="text-danger">*</span></label>
                                    <input type="number" min="1" class="form-control" id="max_group" name="max_group" required>
                                </div>

                                <div class="col-md-12 mb-3">
                                    <label for="coupon_code" class="form-label">رمز الكوبون <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <input type="text" class="form-control" id="coupon_code" name="coupon_code" required placeholder="أدخل رمز الكوبون أو استخدم التوليد التلقائي">
                                        <button class="btn btn-outline-secondary" type="button" onclick="generateCoupon()">توليد تلقائي</button>
                                    </div>
                                    <small class="text-muted">يمكنك إدخال الرمز يدوياً أو النقر على زر التوليد التلقائي.</small>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="category" class="form-label">تصنيف العرض <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="category" name="category" required>
                            </div>
                        </div>
                        <script>
                            function generateCoupon() {
                                const length = 8;
                                const chars = "ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789";
                                let coupon = "";
                                for (let i = 0; i < length; i++) {
                                    coupon += chars.charAt(Math.floor(Math.random() * chars.length));
                                }
                                document.getElementById("coupon_code").value = coupon;
                            }

                        </script>

                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="image" class="form-label">صورة العرض</label>
                                <input type="file" class="form-control" id="image" name="image" accept="image/*">
                                <small class="text-muted">الصيغ المقبولة: JPG, PNG, GIF. الحجم الأقصى: 2MB</small>
                                <div class="mt-2 text-center">
                                    <img src="https://yt3.googleusercontent.com/thN9el8q4gH2fNeZUO21LFelUyx-81w90_2MqEh8KQLMp3ULvp7mSRnPdpCT8qGA-MAjO-Zlng=s900-c-k-c0x00ffffff-no-rj" id="imagePreview" 
                                         class="img-fluid rounded" alt="معاينة الصورة">
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="keywords" class="form-label">كلمات مفتاحية</label>
                                <input type="text" class="form-control" id="keywords" name="keywords" placeholder="مفصولة بفواصل">
                                <small class="text-muted">استخدم الفاصلة لفصل بين الكلمات المفتاحية</small>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="quantity" class="form-label">الكمية المتاحة <span class="text-danger">*</span></label>
                                    <input type="number" min="1" class="form-control" id="quantity" name="quantity" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="offer_days" class="form-label">مدة العرض (أيام) <span class="text-danger">*</span></label>
                                    <input type="number" min="1" class="form-control" id="offer_days" name="offer_days" required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="target" class="form-label">الفئة المستهدفة <span class="text-danger">*</span></label>
                                <select class="form-select" id="target" name="target" required>
                                    <option value="all">للجميع</option>
                                    <option value="non_student">غير الطلاب</option>
                                    <option value="student">للطلاب فقط</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="contact_number" class="form-label">رقم التواصل <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <img src="https://upload.wikimedia.org/wikipedia/commons/0/00/Flag_of_Palestine.svg" alt="علم فلسطين" style="width: 20px; height: 15px;">
                                    </span>
                                    <span class="input-group-text">05</span>
                                    <input type="text" class="form-control" id="contact_number" name="contact_number" maxlength="8" pattern="\d{8}" required placeholder="أدخل 8 أرقام بعد 05">
                                </div>
                                <small class="text-muted">أدخل رقم الهاتف بدون المقدمة (05). يجب أن يحتوي على 8 أرقام فقط.</small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" name="add_offer" class="btn btn-primary">حفظ العرض</button>
                </div>
            </form>
        </div>
    </div>
</div>
<style>
    .input-group {
    position: relative;
    display: flex
;
    flex-wrap: wrap;
    align-items: stretch;
    width: 100%;
    direction: ltr;
}
</style>

    <div class="modal fade" id="editOfferModal" tabindex="-1" aria-labelledby="editOfferModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" id="edit_offer_id" name="offer_id">
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title" id="editOfferModalLabel"><i class="fas fa-edit me-2"></i> تعديل العرض</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="edit_title" class="form-label">اسم العرض <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="edit_title" name="title" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="edit_description" class="form-label">وصف العرض <span class="text-danger">*</span></label>
                                    <textarea class="form-control" id="edit_description" name="description" rows="3" required></textarea>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="edit_original_price" class="form-label">السعر الأصلي (ش.ف) <span class="text-danger">*</span></label>
                                        <input type="number" step="0.01" min="0" class="form-control" id="edit_original_price" name="original_price" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="edit_discounted_price" class="form-label">السعر بعد الخصم (ش.ف) <span class="text-danger">*</span></label>
                                        <input type="number" step="0.01" min="0" class="form-control" id="edit_discounted_price" name="discounted_price" required>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="edit_category" class="form-label">تصنيف العرض <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="edit_category" name="category" required>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="edit_image" class="form-label">صورة العرض</label>
                                    <input type="file" class="form-control" id="edit_image" name="image" accept="image/*">
                                    <small class="text-muted">اتركه فارغًا إذا كنت لا تريد تغيير الصورة</small>
                                    <div class="mt-2 text-center">
                                        <img src="https://via.placeholder.com/500x300?text=Offer+Image" id="edit_imagePreview" 
                                             class="img-fluid rounded" alt="معاينة الصورة">
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="edit_keywords" class="form-label">كلمات مفتاحية</label>
                                    <input type="text" class="form-control" id="edit_keywords" name="keywords" placeholder="مفصولة بفواصل">
                                    <small class="text-muted">استخدم الفاصلة لفصل بين الكلمات المفتاحية</small>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="edit_quantity" class="form-label">الكمية المتاحة <span class="text-danger">*</span></label>
                                        <input type="number" min="1" class="form-control" id="edit_quantity" name="quantity" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="edit_offer_days" class="form-label">تمديد العرض (أيام)</label>
                                        <input type="number" min="0" class="form-control" id="edit_offer_days" name="offer_days">
                                        <small class="text-muted">أدخل عدد الأيام لتمديد العرض (اختياري)</small>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="edit_target" class="form-label">الفئة المستهدفة <span class="text-danger">*</span></label>
                                    <select class="form-select" id="edit_target" name="target" required>
                                        <option value="all">للجميع</option>
                                        <option value="non_student">غير الطلاب</option>
                                        <option value="student">للطلاب فقط</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                        <button type="submit" name="update_offer" class="btn btn-primary">تحديث العرض</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    $(document).ready(function() {
        $('#sidebarToggle').click(function() {
            $('#sidebar').toggleClass('active');
            $('#mainContent').toggleClass('active');
        });
        
        $('#image').change(function() {
            const file = this.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    $('#imagePreview').attr('src', e.target.result);
                }
                reader.readAsDataURL(file);
            }
        });
        
        $('#edit_image').change(function() {
            const file = this.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    $('#edit_imagePreview').attr('src', e.target.result);
                }
                reader.readAsDataURL(file);
            }
        });
        
        $('#original_price, #discounted_price').on('input', function() {
            const original = parseFloat($('#original_price').val()) || 0;
            const discounted = parseFloat($('#discounted_price').val()) || 0;
            
            if (discounted >= original) {
                $('#discounted_price').val(original - 0.01);
            }
        });
        
        $('#edit_original_price, #edit_discounted_price').on('input', function() {
            const original = parseFloat($('#edit_original_price').val()) || 0;
            const discounted = parseFloat($('#edit_discounted_price').val()) || 0;
            
            if (discounted >= original) {
                $('#edit_discounted_price').val(original - 0.01);
            }
        });
    });
    
    function loadOfferData(offerId) {
        $.ajax({
            url: 'get_offer.php',
            type: 'GET',
            data: { 
                id: offerId,
                sid: '<?= $encrypted_id ?>'
            },
            dataType: 'json',
            success: function(offer) {
                $('#edit_offer_id').val(offer.id);
                $('#edit_title').val(offer.title);
                $('#edit_description').val(offer.description);
                $('#edit_original_price').val(offer.original_price);
                $('#edit_discounted_price').val(offer.discounted_price);
                $('#edit_category').val(offer.category);
                $('#edit_keywords').val(offer.keywords);
                $('#edit_quantity').val(offer.quantity);
                $('#edit_target').val(offer.target);
                $('#edit_imagePreview').attr('src', './php/' + offer.image_url);
                $('#editOfferModal').modal('show');
            },
            error: function(xhr, status, error) {
                alert('حدث خطأ أثناء جلب بيانات العرض: ' + error);
            }
        });
    }
    </script>
</body>
</html>