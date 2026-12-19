<?php
session_start();
require_once 'config/database.php';

// Initialize error message
$errorMessage = '';


if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $inputUsername = $_POST['username'] ?? '';
    $inputPassword = $_POST['password'] ?? '';
    
    if (!empty($inputUsername) && !empty($inputPassword)) {
        $databaseStatement = $pdo->prepare("SELECT * FROM customers WHERE username = ?");
        $databaseStatement->execute([$inputUsername]);
        $customerData = $databaseStatement->fetch();
        
        if ($customerData && password_verify($inputPassword, $customerData['password'])) {
            $_SESSION['customer_id'] = $customerData['id'];
            $_SESSION['customer_name'] = $customerData['name'];
            $_SESSION['customer_email'] = $customerData['email'];
            
            header('Location: index.php');
            exit();
        } else {
            $errorMessage = 'Invalid username or password.';
        }
    } else {
        $errorMessage = 'Please enter your username and password';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Login - Car Rental System</title>
    <link rel="stylesheet" href="assets/css/style.css?v=2.0">
    <!-- jQuery CDN -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
</head>
<body>
    <header class="header">
        <nav class="nav container">
            <a href="index.php" class="logo">🚗 CarRental</a>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="register.php">Register</a></li>
            </ul>
        </nav>
    </header>

    <main class="main">
        <div class="container">
            <div style="max-width: 400px; margin: 0 auto; background: white; padding: 2rem; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.1);">
                <h2 style="text-align: center; margin-bottom: 2rem; color: #333;">Customer Login</h2>
                
                <div id="alert-container">
                <?php if($errorMessage): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($errorMessage); ?></div>
                <?php endif; ?>
                </div>
                
                <form method="POST" id="login-form">
                    <div class="form-group">
                        <label for="username" class="form-label">Username</label>
                        <input type="text" id="username" name="username" class="form-control" required>
                        <small class="form-text text-muted">Enter your username</small>
                    </div>
                    <div class="form-group">
                        <label for="password" class="form-label">Password</label>
                        <div style="position: relative;">
                        <input type="password" id="password" name="password" class="form-control" required>
                            <button type="button" id="toggle-password" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; color: #666;">👁️</button>
                        </div>
                        <small class="form-text text-muted">Enter your password</small>
                    </div>
                    <div class="form-group">
                        <label class="checkbox-label" style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                            <input type="checkbox" id="remember-me" name="remember_me">
                            <span>Remember me</span>
                        </label>
                    </div>
                    <button type="submit" class="btn btn-primary" style="width: 100%;" id="login-btn">Login</button>
                </form>
                
                <p style="text-align: center; margin-top: 1rem;">
                    Don't have an account? <a href="register.php" style="color: #667eea;">Register here</a>
                </p>
                
                <div style="text-align: center; margin-top: 1rem;">
                    <a href="#" id="forgot-password" style="color: #667eea; text-decoration: none;">Forgot Password?</a>
                </div>
            </div>
        </div>
    </main>

    <!-- Custom JavaScript with jQuery -->
    <script>
        $(document).ready(function() {
            // Password visibility toggle
            $('#toggle-password').on('click', function() {
                const passwordField = $('#password');
                const button = $(this);
                
                if (passwordField.attr('type') === 'password') {
                    passwordField.attr('type', 'text');
                    button.text('🙈');
                } else {
                    passwordField.attr('type', 'password');
                    button.text('👁️');
                }
            });
            
            // Form validation and AJAX submission
            $('#login-form').on('submit', function(e) {
                e.preventDefault();
                
                const username = $('#username').val().trim();
                const password = $('#password').val();
                const rememberMe = $('#remember-me').is(':checked');
                
                // Clear previous errors
                $('.form-control').removeClass('error');
                $('.field-error').remove();
                
                // Validate form
                let isValid = true;
                
                if (!username) {
                    $('#username').addClass('error');
                    $('#username').after('<div class="field-error" style="color: #ef4444; font-size: 0.875rem; margin-top: 0.25rem;">Username is required</div>');
                    isValid = false;
                }
                
                if (!password) {
                    $('#password').addClass('error');
                    $('#password').after('<div class="field-error" style="color: #ef4444; font-size: 0.875rem; margin-top: 0.25rem;">Password is required</div>');
                    isValid = false;
                }
                
                if (!isValid) {
                    return;
                }
                
                // Show loading state
                const $btn = $('#login-btn');
                const originalText = $btn.text();
                $btn.text('Logging in...').prop('disabled', true);
                
                // Submit via AJAX
                $.ajax({
                    url: 'ajax/login.php',
                    method: 'POST',
                    data: {
                        username: username,
                        password: password,
                        remember_me: rememberMe
                    },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            // Show success message
                            $('#alert-container').html('<div class="alert alert-success">Login successful! Redirecting...</div>');
                            
                            // Redirect after a short delay
                            setTimeout(function() {
                                window.location.href = response.redirect || 'index.php';
                            }, 1000);
                        } else {
                            // Show error message
                            $('#alert-container').html('<div class="alert alert-danger">' + response.message + '</div>');
                            $btn.text(originalText).prop('disabled', false);
                        }
                    },
                    error: function() {
                        $('#alert-container').html('<div class="alert alert-danger">An error occurred. Please try again.</div>');
                        $btn.text(originalText).prop('disabled', false);
                    }
                });
            });
            
            // Real-time validation
            $('#username').on('blur', function() {
                const username = $(this).val().trim();
                if (!username) {
                    $(this).addClass('error');
                    if ($(this).next('.field-error').length === 0) {
                        $(this).after('<div class="field-error" style="color: #ef4444; font-size: 0.875rem; margin-top: 0.25rem;">Username is required</div>');
                    }
                } else {
                    $(this).removeClass('error');
                    $(this).next('.field-error').remove();
                }
            });
            
            $('#password').on('blur', function() {
                const password = $(this).val();
                if (!password) {
                    $(this).addClass('error');
                    if ($(this).next('.field-error').length === 0) {
                        $(this).after('<div class="field-error" style="color: #ef4444; font-size: 0.875rem; margin-top: 0.25rem;">Password is required</div>');
                    }
                } else {
                    $(this).removeClass('error');
                    $(this).next('.field-error').remove();
                }
            });
            
            // Clear errors on input
            $('.form-control').on('input', function() {
                $(this).removeClass('error');
                $(this).next('.field-error').remove();
            });
            
            // Forgot password functionality
            $('#forgot-password').on('click', function(e) {
                e.preventDefault();
                const username = $('#username').val().trim();
                
                if (!username) {
                    alert('Please enter your username first');
                    $('#username').focus();
                    return;
                }
                
                if (confirm('A password reset link will be sent to your email address. Continue?')) {
                    $.ajax({
                        url: 'ajax/forgot_password.php',
                        method: 'POST',
                        data: { username: username },
                        dataType: 'json',
                        success: function(response) {
                            if (response.success) {
                                alert('Password reset instructions have been sent to your email address.');
                            } else {
                                alert('Error: ' + response.message);
                            }
                        },
                        error: function() {
                            alert('An error occurred. Please try again.');
                        }
                    });
                }
            });
            
            // Add visual feedback for form interactions
            $('.form-control').on('focus', function() {
                $(this).parent().addClass('focused');
            }).on('blur', function() {
                $(this).parent().removeClass('focused');
            });
            
            // Add animation to the form
            $('.form-control').on('focus', function() {
                $(this).css('transform', 'scale(1.02)');
            }).on('blur', function() {
                $(this).css('transform', 'scale(1)');
            });
        });
    </script>
    
    <style>
        .error {
            border-color: #ef4444 !important;
            box-shadow: 0 0 0 2px rgba(239, 68, 68, 0.2) !important;
        }
        
        .focused .form-label {
            color: var(--primary-color);
        }
        
        .form-control {
            transition: all 0.3s ease;
        }
        
        .checkbox-label {
            transition: all 0.2s ease;
        }
        
        .checkbox-label:hover {
            color: var(--primary-color);
        }
        
        #toggle-password {
            transition: all 0.2s ease;
        }
        
        #toggle-password:hover {
            color: var(--primary-color);
        }
        
        .alert {
            animation: slideIn 0.3s ease;
        }
        
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</body>
</html> 