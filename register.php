<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>نظام التسجيل - جامعة النجاح</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <link rel="stylesheet" href="style.css">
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
        .user-type-btn {
            transition: all 0.3s ease;
            border-radius: 8px !important;
        }
        .user-type-btn.active {
            background-color: #4a6baf !important;
            color: white !important;
            border-color: #4a6baf !important;
        }
    </style>
</head>
<body class="auth-bg">
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="auth-card animate__animated animate__fadeIn">
                    <div class="auth-header">
                        <h2 class="mb-0">نظام التسجيل</h2>
                        <p class="mb-0">جامعة النجاح الوطنية</p>
                    </div>
                    <div class="card-body p-4">
                        <div class="text-center mb-4">
                            <div class="btn-group w-100" role="group">
                                <input type="radio" class="btn-check" name="userType" id="studentType" autocomplete="off" checked>
                                <label class="btn btn-outline-primary user-type-btn" for="studentType">
                                    <i class="fas fa-graduation-cap me-2"></i>طالب
                                </label>

                                <input type="radio" class="btn-check" name="userType" id="nonStudentType" autocomplete="off">
                                <label class="btn btn-outline-primary user-type-btn" for="nonStudentType">
                                    <i class="fas fa-user me-2"></i>غير طالب
                                </label>

                                <input type="radio" class="btn-check" name="userType" id="storeType" autocomplete="off">
                                <label class="btn btn-outline-primary user-type-btn" for="storeType" onclick="redirectToStore()">
                                    <i class="fa-solid fa-shop"></i>متجر
                                </label>
                            </div>
                        </div>

                        <script>
                        function redirectToStore() {
                            setTimeout(() => {
                                window.location.href = 'register_store.html';
                            }, 100);
                        }
                        </script>

                        
                        <form id="registerForm" class="needs-validation" novalidate>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="firstName" class="form-label">الاسم الأول</label>
                                    <input type="text" class="form-control" id="firstName" required>
                                    <div class="invalid-feedback">يرجى إدخال الاسم الأول</div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="lastName" class="form-label">الاسم الأخير</label>
                                    <input type="text" class="form-control" id="lastName" required>
                                    <div class="invalid-feedback">يرجى إدخال الاسم الأخير</div>
                                </div>
                            </div>
                            
                            <div class="mb-3 student-field">
                                <label for="studentId" class="form-label">رقم الجامعي</label>
                                <input type="text" class="form-control" id="studentId">
                                <div class="invalid-feedback">يرجى إدخال الرقم الجامعي</div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="email" class="form-label">البريد الإلكتروني</label>
                                <div class="input-group">
                                    <input type="email" class="form-control" id="email" required>
                                    <button class="btn btn-primary" type="button" id="sendCodeBtn">
                                        <span id="codeText">إرسال رمز التحقق</span>
                                        <span id="codeTimer" class="d-none"></span>
                                    </button>
                                </div>
                                <div class="invalid-feedback" id="emailError">يرجى إدخال بريد إلكتروني صحيح</div>
                                <small class="text-muted" id="emailHint">يجب أن ينتهي البريد بـ @stu.najah.edu</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="verificationCode" class="form-label">رمز التحقق</label>
                                <input type="text" class="form-control" id="verificationCode" required>
                                <div class="invalid-feedback">يرجى إدخال رمز التحقق</div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="password" class="form-label">كلمة المرور</label>
                                <div class="input-group">
                                    <input type="password" class="form-control" id="password" required>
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
                                <label for="confirmPassword" class="form-label">تأكيد كلمة المرور</label>
                                <div class="input-group">
                                    <input type="password" class="form-control" id="confirmPassword" required>
                                    <button class="btn btn-outline-secondary toggle-password" type="button">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                <div class="invalid-feedback">كلمة المرور غير متطابقة</div>
                            </div>
                            
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary btn-lg" id="submitBtn">
                                    <span class="spinner-border spinner-border-sm d-none" role="status"></span>
                                    تسجيل حساب
                                </button>
                            </div>
                        </form>
                        <a href="../log&in.html">لدي حساب سابق</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="messageModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="messageModalTitle">رسالة</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="messageModalBody"></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إغلاق</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="script.js"></script>
</body>
</html>