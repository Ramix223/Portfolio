<?php
require 'config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    die('Unauthorized access');
}

$table = $_GET['table'] ?? '';
$action = $_GET['action'] ?? '';
$id = $_GET['id'] ?? 0;

$tableFields = [
    'stores' => [
        'name' => ['type' => 'text', 'label' => 'اسم المتجر', 'required' => true],
        'email' => ['type' => 'email', 'label' => 'البريد الإلكتروني', 'required' => true],
        'business_type' => ['type' => 'text', 'label' => 'نوع التجارة', 'required' => true],
        'location' => ['type' => 'text', 'label' => 'الموقع', 'required' => false],
        'status' => [
            'type' => 'select', 
            'label' => 'الحالة', 
            'options' => ['pending' => 'قيد المراجعة', 'approved' => 'مفعل', 'rejected' => 'مرفوض'],
            'required' => true
        ],
        'logo' => ['type' => 'file', 'label' => 'شعار المتجر', 'required' => false]
    ],
    'offers' => [
        'title' => ['type' => 'text', 'label' => 'عنوان العرض', 'required' => true],
        'description' => ['type' => 'textarea', 'label' => 'وصف العرض', 'required' => true],
        'category' => ['type' => 'text', 'label' => 'الفئة', 'required' => true],
        'original_price' => ['type' => 'number', 'label' => 'السعر الأصلي', 'required' => true, 'step' => '0.01'],
        'discounted_price' => ['type' => 'number', 'label' => 'السعر بعد الخصم', 'required' => true, 'step' => '0.01'],
        'start_date' => ['type' => 'date', 'label' => 'تاريخ البدء', 'required' => true],
        'end_date' => ['type' => 'date', 'label' => 'تاريخ الانتهاء', 'required' => true],
        'is_active' => ['type' => 'checkbox', 'label' => 'نشط', 'required' => false],
        'image_url' => ['type' => 'file', 'label' => 'صورة العرض', 'required' => false]
    ],
    'users' => [
        'first_name' => ['type' => 'text', 'label' => 'الاسم الأول', 'required' => true],
        'last_name' => ['type' => 'text', 'label' => 'الاسم الأخير', 'required' => true],
        'email' => ['type' => 'email', 'label' => 'البريد الإلكتروني', 'required' => true],
        'role' => [
            'type' => 'select', 
            'label' => 'الدور', 
            'options' => ['user' => 'مستخدم', 'admin' => 'مدير'],
            'required' => true
        ],
        'is_active' => ['type' => 'checkbox', 'label' => 'مفعل', 'required' => false]
    ]
];

$rowData = [];
if ($action === 'edit' && $id) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM $table WHERE id = ?");
        $stmt->execute([$id]);
        $rowData = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        die('Error fetching data: ' . $e->getMessage());
    }
}

function generateFormField($fieldName, $fieldConfig, $value = '') {
    $required = isset($fieldConfig['required']) && $fieldConfig['required'] ? 'required' : '';
    $html = '<div class="mb-3">';
    $html .= '<label class="form-label">' . $fieldConfig['label'] . '</label>';
    
    switch ($fieldConfig['type']) {
        case 'text':
        case 'email':
        case 'number':
        case 'date':
            $step = isset($fieldConfig['step']) ? 'step="' . $fieldConfig['step'] . '"' : '';
            $html .= '<input type="' . $fieldConfig['type'] . '" name="' . $fieldName . '" class="form-control" value="' . htmlspecialchars($value) . '" ' . $required . ' ' . $step . '>';
            break;
            
        case 'textarea':
            $html .= '<textarea name="' . $fieldName . '" class="form-control" rows="3" ' . $required . '>' . htmlspecialchars($value) . '</textarea>';
            break;
            
        case 'select':
            $html .= '<select name="' . $fieldName . '" class="form-select" ' . $required . '>';
            foreach ($fieldConfig['options'] as $optValue => $optLabel) {
                $selected = ($value == $optValue) ? 'selected' : '';
                $html .= '<option value="' . $optValue . '" ' . $selected . '>' . $optLabel . '</option>';
            }
            $html .= '</select>';
            break;
            
        case 'checkbox':
            $checked = $value ? 'checked' : '';
            $html .= '<div class="form-check">';
            $html .= '<input class="form-check-input" type="checkbox" name="' . $fieldName . '" ' . $checked . '>';
            $html .= '<label class="form-check-label">' . $fieldConfig['label'] . '</label>';
            $html .= '</div>';
            break;
            
        case 'file':
            $html .= '<input type="file" name="' . $fieldName . '" class="form-control">';
            if ($value) {
                $html .= '<div class="mt-2">';
                $html .= '<img src="../php/' . htmlspecialchars($value) . '" width="100" class="img-thumbnail">';
                $html .= '</div>';
            }
            break;
    }
    
    $html .= '</div>';
    return $html;
}

if (array_key_exists($table, $tableFields)) {
    echo '<div class="row">';
    foreach ($tableFields[$table] as $fieldName => $fieldConfig) {
        $value = $rowData[$fieldName] ?? '';
        echo '<div class="col-md-6">';
        echo generateFormField($fieldName, $fieldConfig, $value);
        echo '</div>';
    }
    echo '</div>';
} else {
    echo '<div class="alert alert-danger">جدول غير معروف</div>';
}
?>