<?php
require 'php/config.php';

$token = $_GET['token'] ?? '';
$isValidToken = false;
$email = '';

if (!empty($token)) {
    $stmt = $pdo->prepare("SELECT email FROM password_resets WHERE token = ? AND used_at IS NULL AND expires_at > NOW()");
    $stmt->execute([$token]);
    $resetRequest = $stmt->fetch();
    
    if ($resetRequest) {
        $isValidToken = true;
        $email = $resetRequest['email'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isValidToken) {
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    try {
        if (empty($newPassword) || empty($confirmPassword)) {
            throw new Exception('جميع الحقول مطلوبة');
        }
        
        if ($newPassword !== $confirmPassword) {
            throw new Exception('كلمة المرور غير متطابقة');
        }
        
        if (strlen($newPassword) < 8) {
            throw new Exception('كلمة المرور يجب أن تكون 8 أحرف على الأقل');
        }
        
        $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);
        
        $pdo->beginTransaction();
        
        try {
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE email = ?");
            $stmt->execute([$hashedPassword, $email]);
            
            $stmt = $pdo->prepare("UPDATE password_resets SET used_at = NOW() WHERE token = ?");
            $stmt->execute([$token]);
            
            $pdo->commit();
            
            $successMessage = 'تم تغيير كلمة المرور بنجاح! يمكنك الآن تسجيل الدخول بكلمة المرور الجديدة.';
            $isValidToken = false; 
        } catch (Exception $e) {
            $pdo->rollBack();
            throw $e;
        }
    } catch (Exception $e) {
        $errorMessage = $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إعادة تعيين كلمة المرور - جامعة النجاح</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .auth-bg {
            background: linear-gradient(135deg, rgba(74,107,175,0.8) 0%, rgba(29,79,145,0.9) 100%), 
                        url('https://images.unsplash.com/photo-1523050854058-8df90110c9f1?ixlib=rb-1.2.1&auto=format&fit=crop&w=1350&q=80');
            background-size: cover;
            background-position: center;
            min-height: 100vh;
        }
        .auth-card {
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            overflow: hidden;
            border: none;
            backdrop-filter: blur(10px);
            background-color: rgba(255,255,255,0.9);
        }
        .auth-header {
            background: linear-gradient(135deg, #4a6baf 0%, #1d4f91 100%);
            color: white;
            padding: 1.5rem;
            text-align: center;
        }
    </style>
</head>
<body class="auth-bg">
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="auth-card">
                    <div class="auth-header">
                        <h2 class="mb-0">إعادة تعيين كلمة المرور</h2>
                        <p class="mb-0">جامعة النجاح الوطنية</p>
                    </div>
                    <div class="card-body p-4">
                        <?php if (!$isValidToken && empty($successMessage)): ?>
                            <div class="alert alert-danger">
                                رابط إعادة التعيين غير صالح أو منتهي الصلاحية. يرجى طلب رابط جديد.
                            </div>
                            <div class="text-center mt-3">
                                <a href="forgot_password.html" class="btn btn-primary">طلب رابط جديد</a>
                            </div>
                        <?php elseif (!empty($successMessage)): ?>
                            <div class="alert alert-success">
                                <?php echo $successMessage; ?>
                            </div>
                            <div class="text-center mt-3">
                                <a href="log&in.html" class="btn btn-primary">تسجيل الدخول</a>
                            </div>
                        <?php else: ?>
                            <?php if (!empty($errorMessage)): ?>
                                <div class="alert alert-danger">
                                    <?php echo $errorMessage; ?>
                                </div>
                            <?php endif; ?>
                            
                            <form id="resetPasswordForm" method="POST">
                                <div class="mb-3">
                                    <label for="email" class="form-label">البريد الإلكتروني</label>
                                    <input type="email" class="form-control" id="email" value="<?php echo htmlspecialchars($email); ?>" readonly>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="new_password" class="form-label">كلمة المرور الجديدة</label>
                                    <div class="input-group">
                                        <input type="password" class="form-control" id="new_password" name="new_password" required>
                                        <button class="btn btn-outline-secondary toggle-password" type="button">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                    <div class="invalid-feedback">يرجى إدخال كلمة المرور</div>
                                    <div class="password-strength mt-2">
                                        <div class="progress" style="height: 5px;">
                                            <div class="progress-bar" role="progressbar" style="width: 0%"></div>
                                        </div>
                                        <small class="text-muted">قوة كلمة المرور: <span class="strength-text">ضعيفة</span></small>
                                    </div>
                                </div>
                                
                                <div class="mb-4">
                                    <label for="confirm_password" class="form-label">تأكيد كلمة المرور</label>
                                    <div class="input-group">
                                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                        <button class="btn btn-outline-secondary toggle-password" type="button">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                    <div class="invalid-feedback">كلمة المرور غير متطابقة</div>
                                </div>
                                
                                <div class="d-grid">
                                    <button type="submit" class="btn btn-primary btn-lg" id="resetBtn">
                                        <span class="spinner-border spinner-border-sm d-none" role="status"></span>
                                        تعيين كلمة المرور الجديدة
                                    </button>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    $(document).ready(function() {
        $('.toggle-password').click(function() {
            const input = $(this).siblings('input');
            const icon = $(this).find('i');
            
            if (input.attr('type') === 'password') {
                input.attr('type', 'text');
                icon.removeClass('fa-eye').addClass('fa-eye-slash');
            } else {
                input.attr('type', 'password');
                icon.removeClass('fa-eye-slash').addClass('fa-eye');
            }
        });
        
        $('#new_password').on('input', function() {
            const password = $(this).val();
            const strengthBar = $(this).siblings('.password-strength').find('.progress-bar');
            const strengthText = $(this).siblings('.password-strength').find('.strength-text');
            
            let strength = 0;
            if (password.length > 0) strength += 1;
            if (password.length >= 8) strength += 1;
            if (/[A-Z]/.test(password)) strength += 1;
            if (/[0-9]/.test(password)) strength += 1;
            if (/[^A-Za-z0-9]/.test(password)) strength += 1;
            
            let width = strength * 20;
            let color = 'bg-danger';
            let text = 'ضعيفة';
            
            if (strength >= 4) {
                color = 'bg-success';
                text = 'قوية';
            } else if (strength >= 3) {
                color = 'bg-warning';
                text = 'متوسطة';
            }
            
            strengthBar.css('width', width + '%').removeClass('bg-danger bg-warning bg-success').addClass(color);
            strengthText.text(text);
        });
        
        $('#confirm_password').on('input', function() {
            const password = $('#new_password').val();
            const confirmPassword = $(this).val();
            
            if (confirmPassword !== '' && password !== confirmPassword) {
                $(this).addClass('is-invalid');
            } else {
                $(this).removeClass('is-invalid');
            }
        });
        
        $('#resetPasswordForm').submit(function(e) {
            e.preventDefault();
            const form = $(this);
            
            if (!form[0].checkValidity()) {
                form.addClass('was-validated');
                return;
            }
            
            if ($('#new_password').val() !== $('#confirm_password').val()) {
                $('#confirm_password').addClass('is-invalid');
                return;
            }
            
            const button = $('#resetBtn');
            const spinner = button.find('.spinner-border');
            
            button.prop('disabled', true);
            spinner.removeClass('d-none');
            
            form[0].submit();
        });
    });
    </script>
</body>
</html>