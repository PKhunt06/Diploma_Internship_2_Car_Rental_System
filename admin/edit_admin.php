<?php
session_start();
require_once '../config/database.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

$admin_id_to_edit = $_GET['id'] ?? 0;
$error = '';
$success = '';

// Fetch admin details
$stmt = $pdo->prepare("SELECT * FROM admins WHERE id = ?");
$stmt->execute([$admin_id_to_edit]);
$admin = $stmt->fetch();

if (!$admin) {
    header('Location: admins.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'] ?? '';
    $email = $_POST['email'] ?? '';
    $full_name = $_POST['full_name'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (empty($username) || empty($email) || empty($full_name)) {
        $error = 'Please fill in all required fields';
    } else {
        // Check if username or email already exists (excluding current admin)
        $stmt = $pdo->prepare("SELECT id FROM admins WHERE (username = ? OR email = ?) AND id != ?");
        $stmt->execute([$username, $email, $admin_id_to_edit]);
        
        if ($stmt->fetch()) {
            $error = 'Username or email already exists';
        } else {
            $sql = "UPDATE admins SET username = ?, email = ?, full_name = ? WHERE id = ?";
            $params = [$username, $email, $full_name, $admin_id_to_edit];
            
            // Update password if provided
            if (!empty($password)) {
                if ($password !== $confirm_password) {
                    $error = 'Passwords do not match';
                } elseif (strlen($password) < 6) {
                    $error = 'Password must be at least 6 characters long';
                } else {
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $sql = "UPDATE admins SET username = ?, email = ?, full_name = ?, password = ? WHERE id = ?";
                    $params = [$username, $email, $full_name, $hashed_password, $admin_id_to_edit];
                }
            }
            
            if (empty($error)) {
                $stmt = $pdo->prepare($sql);
                if ($stmt->execute($params)) {
                    $success = 'Admin updated successfully!';
                    // Refresh admin data
                    $stmt = $pdo->prepare("SELECT * FROM admins WHERE id = ?");
                    $stmt->execute([$admin_id_to_edit]);
                    $admin = $stmt->fetch();
                } else {
                    $error = 'Failed to update admin. Please try again.';
                }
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
    <title>Edit Admin - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=2.0">
</head>
<body>
    <header class="admin-header">
        <div class="container">
            <div class="nav">
                <h1 style="margin: 0;">🛡️ Edit Admin</h1>
                <div class="admin-nav">
                    <a href="index.php">Dashboard</a>
                    <a href="cars.php">Manage Cars</a>
                    <a href="customers.php">Manage Customers</a>
                    <a href="admins.php">Manage Admins</a>
                    <a href="rentals.php">Manage Rentals</a>
                    <a href="../index.php">View Site</a>
                    <a href="logout.php">Logout</a>
                </div>
            </div>
        </div>
    </header>

    <main class="main">
        <div class="container">
            <div style="max-width: 600px; margin: 0 auto;">
                <h2 style="text-align: center; margin-bottom: 2rem; color: white;">Edit Administrator</h2>
                
                <?php if($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                
                <?php if($success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>
                
                <div class="card">
                    <div class="card-body">
                        <form method="POST">
                            <div class="form-group">
                                <label for="username" class="form-label">Username *</label>
                                <input type="text" id="username" name="username" class="form-control" value="<?php echo htmlspecialchars($admin['username']); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="email" class="form-label">Email *</label>
                                <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($admin['email']); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="full_name" class="form-label">Full Name *</label>
                                <input type="text" id="full_name" name="full_name" class="form-control" value="<?php echo htmlspecialchars($admin['full_name']); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="password" class="form-label">New Password</label>
                                <input type="password" id="password" name="password" class="form-control">
                                <small style="color: #666;">Leave empty to keep current password</small>
                            </div>
                            
                            <div class="form-group">
                                <label for="confirm_password" class="form-label">Confirm New Password</label>
                                <input type="password" id="confirm_password" name="confirm_password" class="form-control">
                            </div>
                            
                            <div style="display: flex; gap: 1rem;">
                                <button type="submit" class="btn btn-primary">Update Admin</button>
                                <a href="admins.php" class="btn btn-secondary">Cancel</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </main>
</body>
</html> 