<?php
require './php/config1.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$encrypted_id = $_GET['sid'] ?? '';
if (empty($encrypted_id)) {
    $_SESSION['error'] = "معرف المتجر غير صالح";
    header("Location: ../log&in.html");
    exit();
}

$store_id = openssl_decrypt(base64_decode($encrypted_id), 'AES-256-CBC', 'your-secret-key', 0, '1234567890123456');
if (!$store_id) {
    $_SESSION['error'] = "فشل فك تشفير معرف المتجر";
    header("Location: ../log&in.html");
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
        header("Location: ../log&in.html");
        exit();
    }

    if ($store['status'] !== 'approved') {
        if ($store['status'] === 'pending') {
            $_SESSION['store_message'] = "حسابك قيد المراجعة من قبل الإدارة";
        } elseif ($store['status'] === 'rejected') {
            $notes = $store['admin_notes'] ?? $store['notes'] ?? "يرجى التواصل مع الإدارة";
            $_SESSION['store_message'] = "تم رفض طلبك. السبب: " . $notes;
        }
        header("Location: ../log&in.html");
        exit();
    }

    $update_stmt = $pdo->prepare("UPDATE stores SET last_login = NOW() WHERE id = ?");
    $update_stmt->execute([$store_id]);

    function getCount($pdo, $table, $field, $value) {
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM $table WHERE $field = ?");
            return $stmt->execute([$value]) ? $stmt->fetchColumn() : 0;
        } catch (PDOException $e) {
            error_log("Error counting $table: " . $e->getMessage());
            return 0;
        }
    }

    $products_count = getCount($pdo, 'products', 'store_id', $store_id);
    $orders_count = getCount($pdo, 'orders', 'store_id', $store_id);
    $reviews_count = getCount($pdo, 'reviews', 'store_id', $store_id);

    $products = [];
    try {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE store_id = ? ORDER BY created_at DESC LIMIT 5");
        if ($stmt->execute([$store_id])) {
            $products = $stmt->fetchAll();
        }
    } catch (PDOException $e) {
        error_log("Error getting products: " . $e->getMessage());
    }

} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $_SESSION['error'] = "حدث خطأ في قاعدة البيانات";
    header("Location: ../log&in.html");
    exit();
} catch (Exception $e) {
    error_log("General error: " . $e->getMessage());
    $_SESSION['error'] = $e->getMessage();
    header("Location: ../log&in.html");
    exit();
}

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة تحكم المتجر - <?= htmlspecialchars($store['name'] ?? '') ?></title>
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
        
        .stat-card {
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            transition: all 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        
        .stat-card .card-body {
            padding: 20px;
        }
        
        .stat-card .stat-icon {
            font-size: 2rem;
            margin-bottom: 15px;
        }
        
        .stat-card .stat-number {
            font-size: 1.8rem;
            font-weight: bold;
        }
        
        .stat-card .stat-title {
            font-size: 1rem;
            color: #6c757d;
        }
        
        .products-card {
            height: 100%;
        }
        
        .product-img {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 5px;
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
            <li class="active">
                <a href="#"><i class="fas fa-tachometer-alt"></i> الرئيسية</a>
            </li>
            <li>
                <a href="store_products.php?sid=<?= urlencode($encrypted_id) ?>"><i class="fas fa-box"></i> المنتجات</a>
            </li>
           
        </ul>
    </div>

    <div class="main-content" id="mainContent">
        <button class="btn btn-primary d-md-none mb-3" id="sidebarToggle">
            <i class="fas fa-bars"></i>
        </button>
        
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-tachometer-alt me-2"></i> لوحة التحكم</h2>
            <div class="text-muted">آخر تسجيل دخول: <?= date('Y-m-d H:i', strtotime($store['last_login'] ?? 'now')) ?></div>
        </div>
        
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="stat-card bg-white">
                    <div class="card-body text-center">
                        <div class="stat-icon text-primary">
                            <i class="fas fa-box"></i>
                        </div>
                        <div class="stat-number"><?= $products_count ?></div>
                        <div class="stat-title">منتج</div>
                        <a href="store_products.php?sid=<?= urlencode($encrypted_id) ?>" class="btn btn-sm btn-outline-primary mt-2">إدارة المنتجات</a>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="stat-card bg-white">
                    <div class="card-body text-center">
                        <div class="stat-icon text-success">
                            <i class="fas fa-shopping-cart"></i>
                        </div>
                        <div class="stat-number"><?= $orders_count ?></div>
                        <div class="stat-title">طلب</div>
                        <a href="store_orders.php?sid=<?= urlencode($encrypted_id) ?>" class="btn btn-sm btn-outline-success mt-2">عرض الطلبات</a>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="stat-card bg-white">
                    <div class="card-body text-center">
                        <div class="stat-icon text-warning">
                            <i class="fas fa-star"></i>
                        </div>
                        <div class="stat-number"><?= $reviews_count ?></div>
                        <div class="stat-title">تقييم</div>
                        <a href="store_reviews.php?sid=<?= urlencode($encrypted_id) ?>" class="btn btn-sm btn-outline-warning mt-2">عرض التقييمات</a>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-chart-line me-2"></i> إحصائيات المبيعات</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="salesChart" height="250"></canvas>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card products-card">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="fas fa-boxes me-2"></i> أحدث المنتجات</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($products)): ?>
                            <div class="text-center text-muted py-3">
                                لا توجد منتجات مسجلة بعد
                            </div>
                        <?php else: ?>
                            <div class="list-group">
                                <?php foreach ($products as $product): ?>
                                <a href="#" class="list-group-item list-group-item-action">
                                    <div class="d-flex align-items-center">
                                        <img src="./php/<?= htmlspecialchars($product['image'] ?? 'default-product.png') ?>" class="product-img me-3" alt="صورة المنتج">
                                        <div>
                                            <h6 class="mb-1"><?= htmlspecialchars($product['name'] ?? '') ?></h6>
                                            <small class="text-muted"><?= date('Y-m-d', strtotime($product['created_at'] ?? 'now')) ?></small>
                                        </div>
                                    </div>
                                </a>
                                <?php endforeach; ?>
                            </div>
                            <div class="text-center mt-3">
                                <a href="store_products.php?sid=<?= urlencode($encrypted_id) ?>" class="btn btn-sm btn-success">عرض جميع المنتجات</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
    $(document).ready(function() {
        $('#sidebarToggle').click(function() {
            $('#sidebar').toggleClass('active');
            $('#mainContent').toggleClass('active');
        });
        
        // مخطط المبيعات
        const salesCtx = document.getElementById('salesChart').getContext('2d');
        const salesChart = new Chart(salesCtx, {
            type: 'line',
            data: {
                labels: ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو'],
                datasets: [{
                    label: 'المبيعات',
                    data: [12, 19, 3, 5, 2, 3],
                    backgroundColor: 'rgba(29, 79, 145, 0.2)',
                    borderColor: 'rgba(29, 79, 145, 1)',
                    borderWidth: 2,
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });

        <?php if (isset($_SESSION['error'])): ?>
            alert('<?= $_SESSION['error'] ?>');
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
    });
    </script>
</body>
</html>