<?php
session_start();
require_once 'config/database.php';

// Initialize error and success messages
$errorMessage = '';
$successMessage = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $inputUsername = $_POST['username'] ?? '';
    $inputPassword = $_POST['password'] ?? '';
    $inputConfirmPassword = $_POST['confirm_password'] ?? '';
    $inputName = $_POST['name'] ?? '';
    $inputEmail = $_POST['email'] ?? '';
    $inputPhone = $_POST['phone'] ?? '';
    $inputAddress = $_POST['address'] ?? '';
    $inputLicenseNumber = $_POST['license_number'] ?? '';
    
    // Email format validation
    if (!filter_var($inputEmail, FILTER_VALIDATE_EMAIL)) {
        $errorMessage = 'Please enter a valid email address';
    } elseif (empty($inputUsername) || empty($inputPassword) || empty($inputConfirmPassword) || empty($inputName) || empty($inputEmail) || empty($inputPhone) || empty($inputAddress) || empty($inputLicenseNumber)) {
        $errorMessage = 'Please fill in all required fields';
    } elseif ($inputPassword !== $inputConfirmPassword) {
        $errorMessage = 'Passwords do not match';
    } elseif (strlen($inputPassword) < 6) {
        $errorMessage = 'Password must be at least 6 characters long';
    } else {
        // Check if username or email already exists
        $databaseStatement = $pdo->prepare("SELECT id FROM customers WHERE username = ? OR email = ?");
        $databaseStatement->execute([$inputUsername, $inputEmail]);
        
        if ($databaseStatement->fetch()) {
            $errorMessage = 'Username or email already exists';
        } else {
            // Create new customer
            $hashedPassword = password_hash($inputPassword, PASSWORD_DEFAULT);
            $databaseStatement = $pdo->prepare("INSERT INTO customers (username, password, name, email, phone, address, license_number) VALUES (?, ?, ?, ?, ?, ?, ?)");
            
            if ($databaseStatement->execute([$inputUsername, $hashedPassword, $inputName, $inputEmail, $inputPhone, $inputAddress, $inputLicenseNumber])) {
                $successMessage = 'Registration successful! You can now login with your username and password.';
                
                // Clear form data
                $inputUsername = $inputPassword = $inputConfirmPassword = $inputName = $inputEmail = $inputPhone = $inputAddress = $inputLicenseNumber = '';
            } else {
                $errorMessage = 'Registration failed. Please try again.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Car Rental System</title>
    <link rel="stylesheet" href="assets/css/style.css?v=2.0">
</head>
<body>
    <header class="header">
        <nav class="nav container">
            <a href="index.php" class="logo">🚗 CarRental</a>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="login.php">Login</a></li>
            </ul>
        </nav>
    </header>

    <main class="main">
        <div class="container">
            <div style="max-width: 500px; margin: 0 auto; background: white; padding: 2rem; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.1);">
                <h2 style="text-align: center; margin-bottom: 2rem; color: #333;">Customer Registration</h2>
                
                <?php if($errorMessage): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($errorMessage); ?></div>
                <?php endif; ?>
                
                <?php if($successMessage): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($successMessage); ?></div>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="form-group">
                        <label for="username" class="form-label">Username *</label>
                        <input type="text" id="username" name="username" class="form-control" value="<?php echo htmlspecialchars($inputUsername ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="password" class="form-label">Password *</label>
                        <input type="password" id="password" name="password" class="form-control" required>
                        <small style="color: #666;">Minimum 6 characters</small>
                    </div>
                    <div class="form-group">
                        <label for="confirm_password" class="form-label">Confirm Password *</label>
                        <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="name" class="form-label">Full Name *</label>
                        <input type="text" id="name" name="name" class="form-control" value="<?php echo htmlspecialchars($inputName ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="email" class="form-label">Email Address *</label>
                        <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($inputEmail ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="phone" class="form-label">Phone Number *</label>
                        <input type="tel" id="phone" name="phone" class="form-control" value="<?php echo htmlspecialchars($inputPhone ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="address" class="form-label">Address *</label>
                        <textarea id="address" name="address" class="form-control" rows="3" required><?php echo htmlspecialchars($inputAddress ?? ''); ?></textarea>
                    </div>
                    <div class="form-group">
                        <label for="license_number" class="form-label">Driver License Number *</label>
                        <input type="text" id="license_number" name="license_number" class="form-control" value="<?php echo htmlspecialchars($inputLicenseNumber ?? ''); ?>" required>
                    </div>
                    <button type="submit" class="btn btn-primary" style="width: 100%;">Register</button>
                </form>
                
                <p style="text-align: center; margin-top: 1rem;">
                    Already have an account? <a href="login.php" style="color: #667eea;">Login here</a>
                </p>
            </div>
        </div>
    </main>
</body>
</html> 