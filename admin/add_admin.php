<?php
session_start();
require_once '../config/database.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

$errorMessage = '';
$successMessage = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $adminUsername = $_POST['username'] ?? '';
    $adminPassword = $_POST['password'] ?? '';
    $adminConfirmPassword = $_POST['confirm_password'] ?? '';
    $adminFullName = $_POST['full_name'] ?? '';
    $adminEmail = $_POST['email'] ?? '';
    $adminRole = $_POST['role'] ?? 'admin';
    
    if (empty($adminUsername) || empty($adminPassword) || empty($adminConfirmPassword) || empty($adminFullName) || empty($adminEmail)) {
        $errorMessage = 'Please fill in all required fields';
    } elseif ($adminPassword !== $adminConfirmPassword) {
        $errorMessage = 'Passwords do not match';
    } elseif (strlen($adminPassword) < 6) {
        $errorMessage = 'Password must be at least 6 characters long';
    } else {
        try {
            // Check if username already exists
            $databaseStatement = $pdo->prepare("SELECT COUNT(*) FROM admins WHERE username = ?");
            $databaseStatement->execute([$adminUsername]);
            if ($databaseStatement->fetchColumn() > 0) {
                $errorMessage = 'Username already exists';
            } else {
                // Check if email already exists
                $databaseStatement = $pdo->prepare("SELECT COUNT(*) FROM admins WHERE email = ?");
                $databaseStatement->execute([$adminEmail]);
                if ($databaseStatement->fetchColumn() > 0) {
                    $errorMessage = 'Email already exists';
                } else {
                    $hashedPassword = password_hash($adminPassword, PASSWORD_DEFAULT);
                    $databaseStatement = $pdo->prepare("
                        INSERT INTO admins (username, password, full_name, email, role) 
                        VALUES (?, ?, ?, ?, ?)
                    ");
                    $databaseStatement->execute([$adminUsername, $hashedPassword, $adminFullName, $adminEmail, $adminRole]);
                    
                    $successMessage = 'Admin added successfully!';
                    
                    // Clear form data
                    $adminUsername = $adminFullName = $adminEmail = '';
                    $adminRole = 'admin';
                }
            }
            
        } catch (PDOException $exception) {
            $errorMessage = 'Error adding admin: ' . $exception->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Admin - Admin Panel</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=2.0">
</head>
<body>
    <header class="admin-header" style="background: #101728; padding: 0;">
        <div class="container" style="max-width: 1200px; margin: 0 auto; padding: 0 2rem;">
            <nav class="admin-navbar" style="display: flex; align-items: center; justify-content: space-between; min-height: 70px;">
                <div class="admin-logo" style="display: flex; align-items: center; gap: 0.5rem;">
                    <span style="font-size: 2rem;">🚗</span>
                    <span style="font-size: 2rem; font-weight: bold; color: #fff; letter-spacing: 1px;">Admin Panel</span>
                </div>
                <div class="admin-nav" style="display: flex; align-items: center; gap: 2rem;">
                    <a href="index.php" class="btn btn-outline-light">Dashboard</a>
                    <a href="admins.php" class="btn btn-outline-light">Manage Admins</a>
                    <a href="logout.php" class="btn btn-outline-light">Logout</a>
                </div>
            </nav>
        </div>
    </header>

    <main class="main">
        <div class="container">
            <div class="admin-content">
                <h1 style="color: #333; margin-bottom: 2rem;">Add New Admin</h1>
                
                <?php if($errorMessage): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($errorMessage); ?></div>
                <?php endif; ?>
                
                <?php if($successMessage): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($successMessage); ?></div>
                <?php endif; ?>
                
                <div style="max-width: 600px; background: white; padding: 2rem; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
                    <form method="POST">
                        <div class="form-group">
                            <label for="username" class="form-label">Username *</label>
                            <input type="text" id="username" name="username" class="form-control" value="<?php echo htmlspecialchars($adminUsername ?? ''); ?>" required>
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
                            <label for="full_name" class="form-label">Full Name *</label>
                            <input type="text" id="full_name" name="full_name" class="form-control" value="<?php echo htmlspecialchars($adminFullName ?? ''); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="email" class="form-label">Email Address *</label>
                            <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($adminEmail ?? ''); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="role" class="form-label">Role</label>
                            <select id="role" name="role" class="form-control">
                                <option value="admin" <?php echo ($adminRole ?? '') == 'admin' ? 'selected' : ''; ?>>Admin</option>
                                <option value="super_admin" <?php echo ($adminRole ?? '') == 'super_admin' ? 'selected' : ''; ?>>Super Admin</option>
                            </select>
                        </div>
                        
                        <div style="display: flex; gap: 1rem; margin-top: 2rem;">
                            <button type="submit" class="btn btn-primary">Add Admin</button>
                            <a href="admins.php" class="btn btn-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </main>
</body>
</html> 