<?php
require 'config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
} elseif ($_SESSION['role'] !== 'admin') {
    header("Location: unauthorized.php");
    exit();
}

$tables = [
    'stores' => [
        'query' => "SELECT * FROM stores ORDER BY created_at DESC",
        'title' => 'المتاجر',
        'icon' => 'store'
    ],
    'offers' => [
        'query' => "SELECT o.*, s.name as store_name FROM offers o JOIN stores s ON o.store_id = s.id ORDER BY o.created_at DESC",
        'title' => 'العروض',
        'icon' => 'tags'
    ],
    'users' => [
        'query' => "SELECT * FROM users ORDER BY created_at DESC",
        'title' => 'المستخدمين',
        'icon' => 'users'
    ],
    'store_sessions' => [
        'query' => "SELECT ss.*, s.name FROM store_sessions ss JOIN stores s ON ss.store_id = s.id ORDER BY ss.created_at DESC",
        'title' => 'جلسات المتاجر',
        'icon' => 'store'
    ],
    'user_sessions' => [
        'query' => "SELECT us.*, u.first_name, u.last_name FROM user_sessions us JOIN users u ON us.user_id = u.id ORDER BY us.created_at DESC",
        'title' => 'جلسات المستخدمين',
        'icon' => 'user-clock'
    ],
    'verification_codes' => [
        'query' => "SELECT vc.*, u.email FROM verification_codes vc LEFT JOIN users u ON vc.user_id = u.id ORDER BY vc.created_at DESC",
        'title' => 'رموز التحقق',
        'icon' => 'key'
    ]
];

// معالجة طلبات الإجراءات
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $table = $_POST['table'] ?? '';
    $id = $_POST['id'] ?? 0;
    
    try {
        $pdo->beginTransaction();
        
        switch ($action) {
            case 'delete':
                $pdo->prepare("DELETE FROM $table WHERE id = ?")->execute([$id]);
                break;
                
            case 'update':
                // معالجة تحديث البيانات حسب الجدول
                $updateData = $_POST;
                unset($updateData['action'], $updateData['table'], $updateData['id']);
                
                $setParts = [];
                $params = [];
                foreach ($updateData as $field => $value) {
                    $setParts[] = "$field = ?";
                    $params[] = $value;
                }
                $params[] = $id;
                
                $sql = "UPDATE $table SET " . implode(', ', $setParts) . " WHERE id = ?";
                $pdo->prepare($sql)->execute($params);
                break;
                
            case 'toggle_status':
                if ($table === 'users') {
                    $current = $pdo->query("SELECT is_active FROM users WHERE id = $id")->fetchColumn();
                    $newStatus = $current ? 0 : 1;
                    $pdo->prepare("UPDATE users SET is_active = ? WHERE id = ?")->execute([$newStatus, $id]);
                } elseif ($table === 'offers') {
                    $current = $pdo->query("SELECT is_active FROM offers WHERE id = $id")->fetchColumn();
                    $newStatus = $current ? 0 : 1;
                    $pdo->prepare("UPDATE offers SET is_active = ? WHERE id = ?")->execute([$newStatus, $id]);
                } elseif ($table === 'stores') {
                    $current = $pdo->query("SELECT status FROM stores WHERE id = $id")->fetchColumn();
                    $newStatus = ($current === 'approved') ? 'pending' : 'approved';
                    $pdo->prepare("UPDATE stores SET status = ? WHERE id = ?")->execute([$newStatus, $id]);
                }
                break;
        }
        
        $pdo->commit();
        header("Location: admin_dashboard.php?success=1&table=$table");
        exit();
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "حدث خطأ: " . $e->getMessage();
    }
}

// جلب البيانات لكل جدول
foreach ($tables as $tableName => &$tableData) {
    try {
        $tableData['data'] = $pdo->query($tableData['query'])->fetchAll();
    } catch (PDOException $e) {
        $tableData['data'] = [];
        $tableData['error'] = $e->getMessage();
    }
}
unset($tableData);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة تحكم الإدارة</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #4f46e5;
            --secondary: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
            --info: #3b82f6;
            --dark: #1f2937;
            --light: #f3f4f6;
        }
        
        body {
            font-family: 'Tajawal', sans-serif;
            background-color: #f9fafb;
        }
        
        .sidebar {
            width: 280px;
            height: 100vh;
            position: fixed;
            right: 0;
            top: 0;
            background: linear-gradient(to bottom, var(--primary), #4338ca);
            color: white;
            box-shadow: -5px 0 15px rgba(0, 0, 0, 0.1);
        }
        
        .main-content {
            margin-right: 280px;
            min-height: 100vh;
        }
        
        .nav-link {
            transition: all 0.2s;
        }
        
        .nav-link:hover {
            background-color: rgba(255, 255, 255, 0.1);
        }
        
        .nav-link.active {
            background-color: rgba(255, 255, 255, 0.2);
        }
        
        .table-responsive {
            overflow-x: auto;
        }
        
        .table th {
            background-color: #f8f9fa;
            font-weight: 700;
        }
        
        .badge-status {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .badge-active {
            background-color: var(--secondary);
            color: white;
        }
        
        .badge-inactive {
            background-color: var(--danger);
            color: white;
        }
        
        .badge-pending {
            background-color: var(--warning);
            color: white;
        }
        
        .badge-approved {
            background-color: var(--secondary);
            color: white;
        }
        
        .img-thumbnail {
            width: 60px;
            height: 60px;
            object-fit: cover;
        }
        
        .action-btn {
            width: 30px;
            height: 30px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        
        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(280px);
                transition: transform 0.3s ease;
            }
            
            .sidebar.active {
                transform: translateX(0);
            }
            
            .main-content {
                margin-right: 0;
            }
        }
    </style>
</head>
<body>
    <!-- الشريط الجانبي -->
    <div class="sidebar" id="sidebar">
        <div class="p-4 border-bottom border-white border-opacity-10">
            <h4 class="text-white mb-0">
                <i class="fas fa-cog me-2"></i> لوحة التحكم
            </h4>
        </div>
        
        <div class="p-4 text-center border-bottom border-white border-opacity-10">
            <img src="https://img.freepik.com/free-vector/blue-circle-with-white-user_78370-4707.jpg" 
                 class="rounded-circle mb-3 border border-3 border-white" 
                 width="80" height="80" alt="صورة المدير">
            <h5 class="text-white mb-1"><?= htmlspecialchars($_SESSION['first_name'] . ' ' . $_SESSION['last_name']) ?></h5>
            <span class="badge bg-white text-primary px-3 py-1 rounded-pill">
                <i class="fas fa-shield-alt me-1"></i> مدير النظام
            </span>
        </div>
        
        <ul class="nav flex-column py-3">
            <?php foreach ($tables as $tableName => $tableData): ?>
            <li class="nav-item">
                <a href="#<?= $tableName ?>" class="nav-link text-white text-opacity-80 hover-text-white py-3 px-4" 
                   data-bs-toggle="tab">
                    <i class="fas fa-<?= $tableData['icon'] ?> me-3"></i> <?= $tableData['title'] ?>
                </a>
            </li>
            <?php endforeach; ?>
            
            <li class="nav-item mt-auto border-top border-white border-opacity-10 pt-2">
                <a href="logout.php" class="nav-link text-white text-opacity-80 hover-text-white py-3 px-4">
                    <i class="fas fa-sign-out-alt me-3"></i> تسجيل الخروج
                </a>
            </li>
        </ul>
    </div>

    <!-- المحتوى الرئيسي -->
    <div class="main-content" id="mainContent">
        <!-- شريط التنقل العلوي -->
        <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
            <div class="container-fluid">
                <button class="btn btn-outline-secondary d-lg-none me-3" id="sidebarToggle">
                    <i class="fas fa-bars"></i>
                </button>
                
                <div class="d-flex align-items-center ms-auto">
                    <div class="input-group me-3" style="width: 250px;">
                        <input type="text" class="form-control" placeholder="بحث...">
                        <button class="btn btn-outline-secondary" type="button">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                    
                    <div class="dropdown">
                        <button class="btn btn-light dropdown-toggle" type="button" id="notificationsDropdown" data-bs-toggle="dropdown">
                            <i class="fas fa-bell"></i>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                5
                            </span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><h6 class="dropdown-header">الإشعارات الحديثة</h6></li>
                            <li><a class="dropdown-item" href="#">طلب متجر جديد</a></li>
                            <li><a class="dropdown-item" href="#">مستخدم جديد</a></li>
                            <li><a class="dropdown-item" href="#">تقرير نظام</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </nav>
        
        <!-- محتوى الصفحة -->
        <div class="container-fluid p-4">
            <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show mb-4">
                <i class="fas fa-check-circle me-2"></i> تم تنفيذ العملية بنجاح
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show mb-4">
                <i class="fas fa-exclamation-circle me-2"></i> <?= htmlspecialchars($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>
            
            <div class="tab-content">
                <?php foreach ($tables as $tableName => $tableData): ?>
                <div class="tab-pane fade" id="<?= $tableName ?>" role="tabpanel">
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-white d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">
                                <i class="fas fa-<?= $tableData['icon'] ?> me-2"></i> <?= $tableData['title'] ?>
                            </h5>
                            <button class="btn btn-primary btn-sm" onclick="showAddModal('<?= $tableName ?>')">
                                <i class="fas fa-plus me-1"></i> إضافة جديد
                            </button>
                        </div>
                        
                        <div class="card-body p-0">
                            <?php if (isset($tableData['error'])): ?>
                            <div class="alert alert-danger m-4">
                                <i class="fas fa-exclamation-triangle me-2"></i> <?= htmlspecialchars($tableData['error']) ?>
                            </div>
                            <?php elseif (empty($tableData['data'])): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-database fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">لا توجد بيانات متاحة</h5>
                            </div>
                            <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <?php if ($tableName === 'stores'): ?>
                                                <th>الشعار</th>
                                                <th>الاسم</th>
                                                <th>البريد الإلكتروني</th>
                                                <th>النوع</th>
                                                <th>الحالة</th>
                                                <th>تاريخ الإنشاء</th>
                                                <th>الإجراءات</th>
                                            <?php elseif ($tableName === 'offers'): ?>
                                                <th>الصورة</th>
                                                <th>العنوان</th>
                                                <th>المتجر</th>
                                                <th>السعر</th>
                                                <th>الحالة</th>
                                                <th>تاريخ الإنشاء</th>
                                                <th>الإجراءات</th>
                                            <?php elseif ($tableName === 'users'): ?>
                                                <th>الصورة</th>
                                                <th>الاسم</th>
                                                <th>البريد الإلكتروني</th>
                                                <th>الدور</th>
                                                <th>الحالة</th>
                                                <th>تاريخ الإنشاء</th>
                                                <th>الإجراءات</th>
                                            <?php else: ?>
                                                <?php foreach ($tableData['data'][0] as $key => $value): ?>
                                                    <?php if ($key !== 'password' && $key !== 'remember_token' && $key !== 'token_expiry'): ?>
                                                        <th><?= htmlspecialchars($key) ?></th>
                                                    <?php endif; ?>
                                                <?php endforeach; ?>
                                                <th>الإجراءات</th>
                                            <?php endif; ?>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($tableData['data'] as $row): ?>
                                        <tr>
                                            <?php if ($tableName === 'stores'): ?>
                                                <td>
                                                    <img src="../php/<?= htmlspecialchars($row['logo'] ?? 'https://img.freepik.com/free-vector/blue-circle-with-white-user_78370-4707.jpg') ?>" 
                                                         class="img-thumbnail rounded" alt="شعار المتجر">
                                                </td>
                                                <td><?= htmlspecialchars($row['name']) ?></td>
                                                <td><?= htmlspecialchars($row['email']) ?></td>
                                                <td><?= htmlspecialchars($row['business_type']) ?></td>
                                                <td>
                                                    <?php if ($row['status'] === 'approved'): ?>
                                                        <span class="badge-status badge-approved">مفعل</span>
                                                    <?php else: ?>
                                                        <span class="badge-status badge-pending">قيد المراجعة</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?= date('Y-m-d', strtotime($row['created_at'])) ?></td>
                                                <td>
                                                    <button class="btn btn-sm btn-outline-primary action-btn me-1" 
                                                            onclick="showEditModal('<?= $tableName ?>', <?= htmlspecialchars(json_encode($row), ENT_QUOTES, 'UTF-8') ?>)">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button class="btn btn-sm btn-outline-danger action-btn" 
                                                            onclick="confirmDelete('<?= $tableName ?>', <?= $row['id'] ?>)">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </td>
                                                
                                            <?php elseif ($tableName === 'offers'): ?>
                                                <td>
                                                    <img src="../php/<?= htmlspecialchars($row['image_url'] ?? 'https://img.freepik.com/free-vector/blue-circle-with-white-user_78370-4707.jpg') ?>" 
                                                         class="img-thumbnail rounded" alt="صورة العرض">
                                                </td>
                                                <td><?= htmlspecialchars($row['title']) ?></td>
                                                <td><?= htmlspecialchars($row['store_name']) ?></td>
                                                <td>
                                                    <span class="text-decoration-line-through text-muted">
                                                        <?= number_format($row['original_price'], 2) ?> ش.ف
                                                    </span>
                                                    <br>
                                                    <span class="fw-bold text-danger">
                                                        <?= number_format($row['discounted_price'], 2) ?> ش.ف
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if ($row['is_active']): ?>
                                                        <span class="badge-status badge-active">نشط</span>
                                                    <?php else: ?>
                                                        <span class="badge-status badge-inactive">غير نشط</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?= date('Y-m-d', strtotime($row['created_at'])) ?></td>
                                                <td>
                                                    <button class="btn btn-sm btn-outline-secondary action-btn me-1" 
                                                            onclick="toggleStatus('<?= $tableName ?>', <?= $row['id'] ?>)">
                                                        <i class="fas fa-power-off"></i>
                                                    </button>
                                                    <button class="btn btn-sm btn-outline-primary action-btn me-1" 
                                                            onclick="showEditModal('<?= $tableName ?>', <?= htmlspecialchars(json_encode($row), ENT_QUOTES, 'UTF-8') ?>)">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button class="btn btn-sm btn-outline-danger action-btn" 
                                                            onclick="confirmDelete('<?= $tableName ?>', <?= $row['id'] ?>)">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </td>
                                                
                                            <?php elseif ($tableName === 'users'): ?>
                                                <td>
                                                    <img src='https://img.freepik.com/free-vector/blue-circle-with-white-user_78370-4707.jpg' class="img-thumbnail rounded-circle" alt="صورة المستخدم">
                                                </td>
                                                <td><?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?></td>
                                                <td><?= htmlspecialchars($row['email']) ?></td>
                                                <td><?= htmlspecialchars($row['role']) ?></td>
                                                <td>
                                                    <?php if ($row['is_active']): ?>
                                                        <span class="badge-status badge-active">نشط</span>
                                                    <?php else: ?>
                                                        <span class="badge-status badge-inactive">غير نشط</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?= date('Y-m-d', strtotime($row['created_at'])) ?></td>
                                                <td>
                                                    <button class="btn btn-sm btn-outline-secondary action-btn me-1" 
                                                            onclick="toggleStatus('<?= $tableName ?>', <?= $row['id'] ?>)">
                                                        <i class="fas fa-power-off"></i>
                                                    </button>
                                                    <button class="btn btn-sm btn-outline-primary action-btn me-1" 
                                                            onclick="showEditModal('<?= $tableName ?>', <?= htmlspecialchars(json_encode($row), ENT_QUOTES, 'UTF-8') ?>)">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button class="btn btn-sm btn-outline-danger action-btn" 
                                                            onclick="confirmDelete('<?= $tableName ?>', <?= $row['id'] ?>)">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </td>
                                                
                                            <?php else: ?>
                                                <?php foreach ($row as $key => $value): ?>
                                                    <?php if ($key !== 'password' && $key !== 'remember_token' && $key !== 'token_expiry'): ?>
                                                        <td>
                                                            <?php if (in_array($key, ['created_at', 'updated_at', 'expires_at', 'start_date', 'end_date'])): ?>
                                                                <?= date('Y-m-d H:i', strtotime($value)) ?>
                                                            <?php elseif ($key === 'is_active' || $key === 'email_verified'): ?>
                                                                <?= $value ? 'نعم' : 'لا' ?>
                                                            <?php elseif (is_string($value) && (strpos($value, 'http') === 0 || strpos($value, '/') === 0)): ?>
                                                                <img src="<?= htmlspecialchars($value) ?>" class="img-thumbnail" width="60" alt="صورة">
                                                            <?php else: ?>
                                                                <?= htmlspecialchars(substr($value, 0, 50)) ?>
                                                            <?php endif; ?>
                                                        </td>
                                                    <?php endif; ?>
                                                <?php endforeach; ?>
                                                <td>
                                                    <button class="btn btn-sm btn-outline-primary action-btn me-1" 
                                                            onclick="showEditModal('<?= $tableName ?>', <?= htmlspecialchars(json_encode($row), ENT_QUOTES, 'UTF-8') ?>)">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button class="btn btn-sm btn-outline-danger action-btn" 
                                                            onclick="confirmDelete('<?= $tableName ?>', <?= $row['id'] ?>)">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </td>
                                            <?php endif; ?>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <?php if (!empty($tableData['data'])): ?>
                        <div class="card-footer bg-white">
                            <nav aria-label="Page navigation">
                                <ul class="pagination justify-content-center mb-0">
                                    <li class="page-item disabled">
                                        <a class="page-link" href="#" tabindex="-1">السابق</a>
                                    </li>
                                    <li class="page-item active"><a class="page-link" href="#">1</a></li>
                                    <li class="page-item"><a class="page-link" href="#">2</a></li>
                                    <li class="page-item"><a class="page-link" href="#">3</a></li>
                                    <li class="page-item">
                                        <a class="page-link" href="#">التالي</a>
                                    </li>
                                </ul>
                            </nav>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Modal للإضافة والتعديل -->
    <div class="modal fade" id="dataModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" id="dataForm">
                    <input type="hidden" name="action" id="formAction" value="update">
                    <input type="hidden" name="table" id="formTable">
                    <input type="hidden" name="id" id="formId">
                    
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalTitle">تعديل البيانات</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body" id="modalBody">
                        <!-- سيتم ملء هذا القسم ديناميكيًا بالجافاسكريبت -->
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="fas fa-times me-1"></i> إلغاء
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i> حفظ
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal للتأكيد على الحذف -->
    <div class="modal fade" id="confirmModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" id="deleteForm">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="table" id="deleteTable">
                    <input type="hidden" name="id" id="deleteId">
                    
                    <div class="modal-header">
                        <h5 class="modal-title">تأكيد الحذف</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="text-center">
                            <i class="fas fa-exclamation-triangle fa-4x text-warning mb-3"></i>
                            <h4>هل أنت متأكد من الحذف؟</h4>
                            <p class="text-muted">لا يمكن التراجع عن هذه العملية بعد التنفيذ</p>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="fas fa-times me-1"></i> إلغاء
                        </button>
                        <button type="submit" class="btn btn-danger">
                            <i class="fas fa-trash me-1"></i> حذف
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    $(document).ready(function() {
        $('.nav-link:first').addClass('active');
        $('.tab-pane:first').addClass('show active');
        
        $('#sidebarToggle').click(function() {
            $('#sidebar').toggleClass('active');
        });
        
        setTimeout(() => {
            $('.alert').alert('close');
        }, 5000);
    });
    
    function showAddModal(table) {
        $('#formAction').val('update');
        $('#formTable').val(table);
        $('#formId').val('');
        $('#modalTitle').text('إضافة جديد');
        
        $.get('get_form.php?table=' + table + '&action=add', function(html) {
            $('#modalBody').html(html);
            $('#dataModal').modal('show');
        }).fail(function() {
            let defaultForm = `
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label">الاسم</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label">الوصف</label>
                        <textarea name="description" class="form-control" rows="3"></textarea>
                    </div>
                </div>
            `;
            $('#modalBody').html(defaultForm);
            $('#dataModal').modal('show');
        });
    }
    
    function showEditModal(table, data) {
    $('#formAction').val('update');
    $('#formTable').val(table);
    $('#formId').val(data.id);
    $('#modalTitle').text('تعديل البيانات');
    
    $.get('get_form.php?table=' + table + '&action=edit&id=' + data.id, function(html) {
        $('#modalBody').html(html);
        
        for (const key in data) {
            if (data.hasOwnProperty(key)) {
                const input = $(`[name="${key}"]`);
                if (input.length) {
                    if (input.attr('type') === 'file') {
                        continue;
                    }
                    
                    if (input.attr('type') === 'checkbox') {
                        input.prop('checked', Boolean(data[key]));
                    } else {
                        input.val(data[key]);
                    }
                }
            }
        }
        
        $('#dataModal').modal('show');
    }).fail(function() {
            let defaultForm = `
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label">الاسم</label>
                        <input type="text" name="name" class="form-control" value="${data.name || ''}" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label">الوصف</label>
                        <textarea name="description" class="form-control" rows="3">${data.description || ''}</textarea>
                    </div>
                </div>
            `;
            $('#modalBody').html(defaultForm);
            $('#dataModal').modal('show');
        });
    }
    
    function confirmDelete(table, id) {
        $('#deleteTable').val(table);
        $('#deleteId').val(id);
        $('#confirmModal').modal('show');
    }
    
    function toggleStatus(table, id) {
        if (confirm('هل أنت متأكد من تغيير الحالة؟')) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '';
            
            const actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'action';
            actionInput.value = 'toggle_status';
            form.appendChild(actionInput);
            
            const tableInput = document.createElement('input');
            tableInput.type = 'hidden';
            tableInput.name = 'table';
            tableInput.value = table;
            form.appendChild(tableInput);
            
            const idInput = document.createElement('input');
            idInput.type = 'hidden';
            idInput.name = 'id';
            idInput.value = id;
            form.appendChild(idInput);
            
            document.body.appendChild(form);
            form.submit();
        }
    }
    </script>
</body>
</html>