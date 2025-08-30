$(document).ready(function() {
    let currentUserType = 'student';
    
    function updateUIForUserType() {
        if (currentUserType === 'student') {
            $('.student-field').show();
            $('#emailHint').text('يجب أن ينتهي البريد بـ @stu.najah.edu');
        } else {
            $('.student-field').hide();
            $('#studentId').val('');
            $('#emailHint').text('يجب أن يكون البريد من نطاق gmail أو yahoo أو outlook');
        }
    }
    
    $('input[name="userType"]').change(function() {
        currentUserType = $(this).attr('id') === 'studentType' ? 'student' : 'non_student';
        updateUIForUserType();
    });
    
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
    
    $('#password').on('input', function() {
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
    
    $('#confirmPassword').on('input', function() {
        const password = $('#password').val();
        const confirmPassword = $(this).val();
        
        if (confirmPassword !== '' && password !== confirmPassword) {
            $(this).addClass('is-invalid');
        } else {
            $(this).removeClass('is-invalid');
        }
    });
    
    $('#sendCodeBtn').click(function() {
        const email = $('#email').val();
        
        if (!email) {
            $('#email').addClass('is-invalid');
            showMessage('خطأ', 'يرجى إدخال بريد إلكتروني');
            return;
        }
        
        sendVerificationCode(email, currentUserType, $(this));
    });
    
    function sendVerificationCode(email, userType, button) {
        const buttonText = button.find('span:first');
        const timerSpan = button.find('span:last');
        
        button.prop('disabled', true);
        buttonText.text('جاري الإرسال...');
        
        $.ajax({
            url: 'process_register.php',
            type: 'POST',
            data: {
                action: 'send_verification_code',
                email: email,
                user_type: userType
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    buttonText.addClass('d-none');
                    timerSpan.removeClass('d-none');
                    
                    let timeLeft = response.expire_time;
                    updateTimer(timerSpan, timeLeft);
                    
                    const timer = setInterval(function() {
                        timeLeft--;
                        updateTimer(timerSpan, timeLeft);
                        
                        if (timeLeft <= 0) {
                            clearInterval(timer);
                            buttonText.removeClass('d-none').text('إرسال رمز التحقق');
                            timerSpan.addClass('d-none');
                            button.prop('disabled', false);
                        }
                    }, 1000);
                    
                    showMessage('نجاح', response.message);
                } else {
                    $('#email').addClass('is-invalid');
                    showMessage('خطأ', response.message);
                    button.prop('disabled', false);
                    buttonText.text('إرسال رمز التحقق');
                }
            },
            error: function() {
                showMessage('خطأ', 'حدث خطأ أثناء الاتصال بالخادم');
                button.prop('disabled', false);
                buttonText.text('إرسال رمز التحقق');
            }
        });
    }
    
    function updateTimer(element, seconds) {
        const minutes = Math.floor(seconds / 60);
        const remainingSeconds = seconds % 60;
        element.text(`${minutes}:${remainingSeconds < 10 ? '0' : ''}${remainingSeconds}`);
    }
    
    $('#registerForm').submit(function(e) {
        e.preventDefault();
        const form = $(this);
        
        if (!form[0].checkValidity()) {
            form.addClass('was-validated');
            return;
        }
        
        if ($('#password').val() !== $('#confirmPassword').val()) {
            $('#confirmPassword').addClass('is-invalid');
            return;
        }
        
        registerUser(form, currentUserType);
    });
    
    function registerUser(form, userType) {
        const button = form.find('button[type="submit"]');
        const spinner = button.find('.spinner-border');
        
        button.prop('disabled', true);
        spinner.removeClass('d-none');
        
        const formData = {
            action: 'register',
            user_type: userType,
            first_name: $('#firstName').val(),
            last_name: $('#lastName').val(),
            email: $('#email').val(),
            verification_code: $('#verificationCode').val(),
            password: $('#password').val(),
            confirm_password: $('#confirmPassword').val(),
            student_id: userType === 'student' ? $('#studentId').val() : null
        };
        
        $.ajax({
    url: 'process_register.php',
    type: 'POST',
    data: formData,
    dataType: 'json',
    success: function(response) {
        if (response.success) {
            showMessage('نجاح', response.message);
            if (response.redirect) {
                setTimeout(function() {
                    window.location.href = response.redirect;
                }, 3000);
            }
            form[0].reset();
            form.removeClass('was-validated');
        } else {
            showMessage('خطأ', response.message);
        }
    },
    error: function() {
        showMessage('خطأ', 'حدث خطأ أثناء الاتصال بالخادم');
    },
    complete: function() {
        button.prop('disabled', false);
        spinner.addClass('d-none');
    }
});
    }
    
    function showMessage(title, message, reload = false) {
        $('#messageModalTitle').text(title);
        $('#messageModalBody').text(message);
        const modal = new bootstrap.Modal(document.getElementById('messageModal'));
        modal.show();
        
        if (reload) {
            $('#messageModal').on('hidden.bs.modal', function() {
                location.reload();
            });
        }
    }
    
    updateUIForUserType();
});