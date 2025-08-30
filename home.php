<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require 'php/config.php';

$offers = [];
$stores = [];

$encrypted_id = $_GET['uid'] ?? '';
$encrypted_type = $_GET['type'] ?? '';

try {
    if (empty($encrypted_id) || empty($encrypted_type)) {
        throw new Exception('بيانات التشفير غير موجودة في الرابط');
    }
    
    $decoded_id = base64_decode($encrypted_id);
    if ($decoded_id === false) {
        throw new Exception('فشل فك تشفير base64 لمعرف المستخدم');
    }
    
    $user_id = openssl_decrypt($decoded_id, 'AES-256-CBC', 'your-secret-key', 0, '1234567890123456');
    if ($user_id === false) {
        throw new Exception('فشل فك تشفير معرف المستخدم: ' . openssl_error_string());
    }
    
    $decoded_type = base64_decode($encrypted_type);
    if ($decoded_type === false) {
        throw new Exception('فشل فك تشفير base64 لنوع الحساب');
    }
    
    $account_type = openssl_decrypt($decoded_type, 'AES-256-CBC', 'your-secret-key', 0, '1234567890123456');
    if ($account_type === false) {
        throw new Exception('فشل فك تشفير نوع الحساب: ' . openssl_error_string());
    }
    
    if (!$user_id || !$account_type) {
        throw new Exception('بيانات غير صالحة بعد فك التشفير');
    }
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    if (!$stmt->execute([$user_id])) {
        throw new Exception('خطأ في تنفيذ استعلام قاعدة البيانات');
    }
    
    $user = $stmt->fetch();
    
    if (!$user) {
        throw new Exception('المستخدم غير موجود في قاعدة البيانات');
    }
    
    $target = ($account_type === 'student') ? 'student' : 'non_student';
    
    $offers_stmt = $pdo->prepare("
        SELECT o.*, s.name as store_name, s.logo as store_logo 
        FROM offers o
        JOIN stores s ON o.store_id = s.id
        WHERE (o.target = :target OR o.target = 'all') AND o.is_active = 1
        ORDER BY o.created_at DESC
    ");
    $offers_stmt->bindParam(':target', $target, PDO::PARAM_STR);
    
    if (!$offers_stmt->execute()) {
        throw new Exception('خطأ في جلب العروض من قاعدة البيانات');
    }
    
    $offers = $offers_stmt->fetchAll();
    
    $stores_stmt = $pdo->prepare("SELECT id, name, logo FROM stores WHERE status = 'approved'");
    if (!$stores_stmt->execute()) {
        throw new Exception('خطأ في جلب المتاجر من قاعدة البيانات');
    }
    
    $stores = $stores_stmt->fetchAll();
    
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['account_type'] = $account_type;
    $_SESSION['user_data'] = $user;
    
} catch (Exception $e) {
    die("حدث خطأ: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>عروض المتاجر - جامعة النجاح</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #1d4f91;
            --secondary-color: #4a6baf;
            --student-color: #28a745;
            --non-student-color: #6c757d;
            --discount-color: #ff6b6b;
        }
        
        body {
            font-family: 'Tajawal', sans-serif;
            background-color: #f8f9fa;
        }
        
        .offer-card {
            position: relative;
            border-radius: 10px;
            overflow: hidden;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            border: none;
            margin-bottom: 20px;
        }

        .offer-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }

        .offer-badge {
            position: absolute;
            top: 10px;
            left: 10px;
            z-index: 2;
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .offer-image {
            height: 180px;
            overflow: hidden;
        }

        .offer-image img {
            object-fit: cover;
            height: 100%;
            width: 100%;
            transition: transform 0.5s;
        }

        .offer-card:hover .offer-image img {
            transform: scale(1.05);
        }

        .text-truncate-3 {
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
            text-overflow: ellipsis;
            min-height: 4.5em;
        }

        .store-logo {
            width: 40px;
            height: 40px;
            object-fit: cover;
            border-radius: 50%;
            border: 2px solid #fff;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        .store-badge {
            position: absolute;
            top: 181px;
            left: 9px;
            background: rgba(0, 0, 0, 0.7);
            color: white;
            padding: 1px 4px;
            border-radius: 20px;
            font-size: 12px;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .price-original {
            text-decoration: line-through;
            color: #6c757d;
            font-size: 0.9rem;
        }
        
        .price-discounted {
            color: var(--discount-color);
            font-weight: bold;
            font-size: 1.2rem;
        }
        
        .target-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            z-index: 2;
        }
        
        .offer-item[data-target="student"] .offer-card {
            border-left: 4px solid var(--student-color);
        }

        .offer-item[data-target="non_student"] .offer-card {
            border-left: 4px solid var(--non-student-color);
        }

        .offer-item[data-target="all"] .offer-card {
            border-left: 4px solid var(--primary-color);
        }
        
        .filter-btn.active {
            background-color: var(--primary-color);
            color: white;
        }
        
        .store-card {
            transition: all 0.3s;
            cursor: pointer;
        }
        
        .store-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .store-card.active {
            border: 2px solid var(--primary-color);
        }
    </style>
</head>
<body>
     <div class="container py-4">
        <div class="row mb-4">
            <div class="col-md-6">
                <h2><i class="fas fa-tags me-2"></i> عروض المتاجر</h2>
                <p class="text-muted">عروض حصرية ل<?= $account_type === 'student' ? 'طلاب' : 'أعضاء' ?> جامعة النجاح</p>
            </div>
            <div class="col-md-6 text-left">
                <div class="d-flex align-items-center justify-content-end h-100">
                    <span class="badge bg-<?= $account_type === 'student' ? 'success' : 'secondary' ?> me-2">
                        <?= $account_type === 'student' ? 'طالب' : 'غير طالب' ?>
                    </span>
                    <img src="https://ui-avatars.com/api/?name=<?= urlencode($user['first_name'].'+'.$user['last_name']) ?>&background=random" 
                         class="rounded-circle me-2" width="40" height="40" alt="صورة المستخدم">
                    <span><?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?></span>
                    <a href="php/logout.php" class="btn btn-sm btn-outline-danger ms-3">
                        <i class="fas fa-sign-out-alt"></i> تسجيل الخروج
                    </a>
                </div>
            </div>
        </div>
        
        <div class="row mb-4">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-body">
                        <h5><i class="fas fa-filter me-2"></i> تصفية العروض</h5>
                        <div class="d-flex flex-wrap gap-2 mb-3">
                            <button class="btn btn-outline-primary filter-btn active" data-filter="all">
                                الكل
                            </button>
                            <button class="btn btn-outline-primary filter-btn" data-filter="student">
                                للطلاب <span class="badge bg-success ms-1"><?= count(array_filter($offers, fn($o) => $o['target'] === 'student')) ?></span>
                            </button>
                            <button class="btn btn-outline-primary filter-btn" data-filter="non_student">
                                غير الطلاب <span class="badge bg-secondary ms-1"><?= count(array_filter($offers, fn($o) => $o['target'] === 'non_student')) ?></span>
                            </button>
                            <button class="btn btn-outline-primary filter-btn" data-filter="available">
                                متاحة الآن <span class="badge bg-info ms-1"><?= count(array_filter($offers, fn($o) => strtotime($o['end_date']) > time())) ?></span>
                            </button>
                        </div>
                        
                        <h6 class="mt-3"><i class="fas fa-store me-2"></i> المتاجر</h6>
                        <div class="d-flex flex-wrap gap-3 store-filter">
                            <div class="store-card active" data-store="all">
                                <div class="d-flex align-items-center p-2">
                                    <img src="https://cdn-icons-png.flaticon.com/512/869/869869.png" class="store-logo me-2">
                                    <span>كل المتاجر</span>
                                </div>
                            </div>
                            <?php foreach($stores as $store): ?>
                            <div class="store-card" data-store="<?= $store['id'] ?>">
                                <div class="d-flex align-items-center p-2">
                                    <img src="./php/<?= htmlspecialchars($store['logo'] ?? 'default-store.png') ?>" class="store-logo me-2">
                                    <span><?= htmlspecialchars($store['name']) ?></span>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>

                        <h6 class="mt-4"><i class="fas fa-city me-2"></i> المدن</h6>
                            <div class="d-flex flex-wrap gap-3 city-filter">
                                <div class="city-card active" data-city="all">
                                    <div class="d-flex align-items-center p-2">
                                        <i class="fas fa-globe me-2"></i>
                                        <span>كل المدن</span>
                                    </div>
                                </div>
                                <?php
                                $uniqueCities = array_unique(array_map(fn($o) => $o['city'], $offers));
                                foreach ($uniqueCities as $city):
                                    if (!$city) continue;
                                ?>
                                <div class="city-card" data-city="<?= htmlspecialchars($city) ?>">
                                    <div class="d-flex align-items-center p-2">
                                        <i class="fas fa-map-marker-alt me-2 text-primary"></i>
                                        <span><?= htmlspecialchars($city) ?></span>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>

                    </div>
                </div>
            </div>
        </div>
        <style>
    .city-card {
    cursor: pointer;
    border: 1px solid #ddd;
    border-radius: 10px;
    padding: 6px 12px;
    transition: 0.3s;
    background-color: #f9f9f9;
    user-select: none;
    position: relative;
    z-index: 1;
}
.city-card:hover {
    background-color: #eee;
}
.city-card.active {
    background-color: #007bff;
    color: white;
    border-color: #007bff;
}

</style>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const cityCards = document.querySelectorAll('.city-card');
    const offerItems = document.querySelectorAll('.offer-item');

    cityCards.forEach(card => {
        card.addEventListener('click', () => {
            cityCards.forEach(c => c.classList.remove('active'));
            card.classList.add('active');

            const selectedCity = card.getAttribute('data-city');

            offerItems.forEach(item => {
                const offerCity = item.getAttribute('data-city');
                const matchesCity = selectedCity === 'all' || offerCity === selectedCity;

                item.style.display = matchesCity ? '' : 'none';
            });
        });
    });
});
</script>
        <?php if(empty($offers)): ?>
            <div class="alert alert-warning text-center py-4">
                <i class="fas fa-gift fa-3x mb-3 text-warning"></i>
                <h4>لا توجد عروض متاحة حالياً</h4>
                <p class="mb-0">سيتم إضافة عروض جديدة قريباً</p>
            </div>
        <?php else: ?>
            <div class="row" id="offersContainer">
                <?php foreach($offers as $offer): 
                    $discount_percent = round((($offer['original_price'] - $offer['discounted_price']) / $offer['original_price'] * 100));
                    $is_active = strtotime($offer['end_date']) > time();
                ?>
                <div class="col-lg-4 col-md-6 offer-item" 
                    data-target="<?= $offer['target'] ?>" 
                    data-store="<?= $offer['store_id'] ?>"
                    data-active="<?= $is_active ? '1' : '0' ?>"
                    data-city="<?= htmlspecialchars($offer['city']) ?>">

                    <div class="card h-100 offer-card">
                        <div class="offer-badge">
                            <span class="badge bg-danger">خصم <?= $discount_percent ?>%</span>
                            <?php if(!$is_active): ?>
                            <span class="badge bg-secondary">منتهي</span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="target-badge">
                            <?php if($offer['target'] === 'student'): ?>
                            <span class="badge bg-success">للطلاب</span>
                            <?php elseif($offer['target'] === 'non_student'): ?>
                            <span class="badge bg-secondary">غير الطلاب</span>
                            <?php else: ?>
                            <span class="badge bg-primary">للجميع</span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="offer-image">
                            <img src="./php/<?= htmlspecialchars($offer['image_url'] ?? 'default-offer.jpg') ?>" class="card-img-top" alt="صورة العرض">
                        </div>
                        
                        <div class="store-badge">
                            <img src="./php/<?= htmlspecialchars($offer['store_logo'] ?? 'default-store.png') ?>" class="store-logo">
                            <span><?= htmlspecialchars($offer['store_name']) ?></span>
                        </div>
                        
                        <div class="card-body">
                            <h5 class="card-title"><?= htmlspecialchars($offer['title']) ?></h5>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-muted"><i class="fas fa-tag me-1"></i> <?= htmlspecialchars($offer['category']) ?></span>
                                <span class="text-muted"><i class="far fa-clock me-1"></i> <?= date('Y-m-d', strtotime($offer['end_date'])) ?></span>
                            </div>
                            <p class="card-text text-truncate-3"><?= htmlspecialchars($offer['description']) ?></p>
                            
                            <div class="d-flex justify-content-between align-items-center mt-3">
                                <div>
                                    <span class="price-original"><?= number_format($offer['original_price'], 2) ?> ش.ف</span>
                                    <span class="price-discounted"><?= number_format($offer['discounted_price'], 2) ?> ش.ف</span>
                                </div>
                                <button class="btn btn-sm btn-outline-primary view-offer" data-id="<?= $offer['id'] ?>">
                                    <i class="fas fa-eye me-1"></i> التفاصيل
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    
     <div class="modal fade" id="offerModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="offerModalTitle">تفاصيل العرض</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="offerModalBody">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إغلاق</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    $(document).ready(function() {
        $('.filter-btn').click(function() {
            $('.filter-btn').removeClass('active');
            $(this).addClass('active');
            
            const filter = $(this).data('filter');
            filterOffers();
        });
        
        $('.store-card').click(function() {
            $('.store-card').removeClass('active');
            $(this).addClass('active');
            filterOffers();
        });
        
        function filterOffers() {
            const typeFilter = $('.filter-btn.active').data('filter');
            const storeFilter = $('.store-card.active').data('store');
            
            $('.offer-item').each(function() {
                const $item = $(this);
                const itemType = $item.data('target');
                const itemStore = $item.data('store');
                const isActive = $item.data('active') == 1;
                
                let typeMatch = true;
                if (typeFilter === 'student' && itemType !== 'student') typeMatch = false;
                if (typeFilter === 'non_student' && itemType !== 'non_student') typeMatch = false;
                if (typeFilter === 'available' && !isActive) typeMatch = false;
                
                const storeMatch = (storeFilter === 'all' || itemStore == storeFilter);
                
                if (typeMatch && storeMatch) {
                    $item.show();
                } else {
                    $item.hide();
                }
            });
        }
        
        $(document).on('click', '.view-offer', function() {
    const offerId = $(this).data('id');
    
   

    $.ajax({
        url: 'php/get_offer.php',
        type: 'GET',
        data: { id: offerId },
        dataType: 'json',
        success: function (response) {
            if (!response || !response.success) {
                alert('حدث خطأ: ' + (response.message || 'لا توجد بيانات'));
                return;
            }

            const offer = response.data;

            if (typeof offer.original_price === 'undefined' || typeof offer.discounted_price === 'undefined') {
                alert('بيانات السعر غير موجودة');
                return;
            }

            $('#offerModalTitle').text(offer.title || 'تفاصيل العرض');

            const discount = offer.original_price > 0
                ? Math.round((offer.original_price - offer.discounted_price) / offer.original_price * 100)
                : 0;

            const endDate = new Date(offer.end_date);
            const isActive = endDate > new Date();

            let phoneButtons = '';
            if (offer.contact_number) {
                const whatsappNumber = offer.contact_number.replace(/^0/, '966'); // 05xxxxxx → 9665xxxxxx
                phoneButtons = `
                    <div class="d-flex gap-2 mt-3">
                        <a href="tel:${offer.contact_number}" class="btn btn-outline-primary flex-fill">
                            <i class="fas fa-phone-alt me-1"></i> اتصال مباشر
                        </a>
                        <a href="https://wa.me/${whatsappNumber}" target="_blank" class="btn btn-success flex-fill">
                            <i class="fab fa-whatsapp me-1"></i> تواصل عبر واتساب
                        </a>
                    </div>
                `;
            }

            let couponSection = '';
            if (offer.coupon_code) {
                couponSection = `
                    <div class="mt-2">
                        <strong>رمز الكوبون:</strong> 
                        <span class="badge bg-warning text-dark">${offer.coupon_code}</span>
                        <button class="btn btn-sm btn-outline-secondary ms-2" onclick="navigator.clipboard.writeText('${offer.coupon_code}')">
                            نسخ الرمز
                        </button>
                    </div>
                `;
            }

            let mapSection = '';
                if (offer.store_location) {
                    mapSection = `
                        <div class="mt-4">
                            <h6>موقع المتجر:</h6>
                            <a 
                                href="${offer.store_location}" 
                                target="_blank" 
                                class="btn btn-primary mt-2"
                            >
                                <i class="fas fa-map-marker-alt"></i> عرض الموقع على خرائط جوجل
                            </a>
                        </div>
                    `;
                } else {
                    mapSection = '<div class="alert alert-warning mt-3">لا يوجد موقع متاح للمتجر</div>';
                }

            let html = `
                <div class="row">
                    <div class="col-md-6">
                        <img src="php/${offer.image_url || 'default-offer.jpg'}" class="img-fluid rounded mb-3" alt="صورة العرض">
                        
                        <div class="d-flex align-items-center mb-3">
                            <img src="php/${offer.store_logo || 'default-store.png'}" class="store-logo me-2">
                            <h5 class="mb-0">${offer.store_name || 'متجر غير معروف'}</h5>
                        </div>
                        
                        <div class="d-flex justify-content-between mb-3">
                            <span class="badge bg-primary">${offer.category || 'بدون تصنيف'}</span>
                            ${offer.target === 'student'
                                ? '<span class="badge bg-success">للطلاب</span>'
                                : offer.target === 'non_student'
                                    ? '<span class="badge bg-secondary">غير الطلاب</span>'
                                    : '<span class="badge bg-info">للجميع</span>'}
                            <span class="badge bg-danger">خصم ${discount}%</span>
                        </div>
                        
                        <div class="card mb-3">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <span class="text-decoration-line-through text-muted">${offer.original_price.toFixed(2)} ش.ف</span>
                                        <span class="text-danger fw-bold fs-5">${offer.discounted_price.toFixed(2)} ش.ف</span>
                                    </div>
                                    <span class="badge bg-${isActive ? 'success' : 'secondary'}">
                                        ${isActive ? 'نشط' : 'منتهي'}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <p><strong>تاريخ البدء:</strong> ${offer.start_date || 'غير محدد'}</p>
                        <p><strong>تاريخ الانتهاء:</strong> ${offer.end_date || 'غير محدد'}</p>
                        <p><strong>الكمية المتاحة:</strong> ${offer.quantity || 'غير محددة'}</p>
                        ${phoneButtons}
                        ${couponSection}

                    </div>

                    <div class="col-md-6">
                        <h6>تفاصيل العرض:</h6>
                        <p>${offer.description || 'لا يوجد وصف متاح'}</p>
                        
                        <h6 class="mt-4">شروط الاستخدام:</h6>
                        <ul class="list-group mb-3">
                            <li class="list-group-item">الحد الأدنى للمجموعة: ${offer.min_group || 1} أشخاص</li>
                            <li class="list-group-item">الحد الأقصى للمجموعة: ${offer.max_group || 10} أشخاص</li>
                            <li class="list-group-item">
                                ${offer.target === 'student'
                                    ? 'مخصص للطلاب فقط'
                                    : offer.target === 'non_student'
                                        ? 'مخصص لغير الطلاب'
                                        : 'متاح للجميع'}
                            </li>
                        </ul>

                        <div class="alert alert-info mt-3">
                            <h6><i class="fas fa-info-circle me-2"></i> تعليمات الاستخدام</h6>
                            <p>${offer.usage_instructions || 'لا توجد تعليمات استخدام محددة'}</p>
                        </div>
                        <p><strong>المدينة:</strong> ${offer.city || 'غير محددة'}</p>

                        ${mapSection}
                    </div>
                </div>
            `;

            $('#offerModalBody').html(html);
            $('#offerModal').modal('show');

            $('#useOfferBtn').prop('disabled', !isActive).text(isActive ? 'استخدام العرض' : 'العرض منتهي');
        },
        error: function (xhr, status, error) {
            console.error('AJAX Error:', status, error);
            alert('حدث خطأ أثناء جلب بيانات العرض');
        }
    });
});

        $('#useOfferBtn').click(function() {
            alert('سيتم توجيهك لصفحة استخدام العرض');
        });
    });
    </script>
</body>
</html>