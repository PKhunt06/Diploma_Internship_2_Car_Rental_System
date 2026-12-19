<?php
session_start();
if (isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit();
}
require_once '../config/database.php';

$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $inputUsername = $_POST['username'] ?? '';
    $inputPassword = $_POST['password'] ?? '';
    
    if (!empty($inputUsername) && !empty($inputPassword)) {
        $databaseStatement = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
        $databaseStatement->execute([$inputUsername]);
        $adminData = $databaseStatement->fetch();
        
        if ($adminData && password_verify($inputPassword, $adminData['password'])) {
            $_SESSION['admin_id'] = $adminData['id'];
            $_SESSION['admin_username'] = $adminData['username'];
            $_SESSION['admin_full_name'] = $adminData['full_name'];
            
            header('Location: index.php');
            exit();
        } else {
            $errorMessage = 'Invalid admin credentials';
        }
    } else {
        $errorMessage = 'Please fill in all fields';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Car Rental System</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=2.0">
    <style>
        body {
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
        }
        .admin-login-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }
        .admin-login-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            padding: 3rem;
            max-width: 400px;
            width: 100%;
        }
        .admin-login-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        .admin-login-header h1 {
            color: #2c3e50;
            margin-bottom: 0.5rem;
        }
        .admin-login-header p {
            color: #7f8c8d;
            margin: 0;
        }
        .back-to-site {
            text-align: center;
            margin-top: 2rem;
        }
        .back-to-site a {
            color: #3498db;
            text-decoration: none;
        }
        .back-to-site a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <header class="admin-header" style="background: #101728; padding: 0;">
        <div class="container" style="max-width: 1200px; margin: 0 auto; padding: 0 2rem;">
            <nav class="admin-navbar" style="display: flex; align-items: center; justify-content: space-between; min-height: 70px;">
                <div class="admin-logo" style="display: flex; align-items: center; gap: 0.5rem;">
                    <span style="font-size: 2rem;">🚗</span>
                    <span style="font-size: 2rem; font-weight: bold; color: #fff; letter-spacing: 1px;">Admin</span>
                </div>
            </nav>
        </div>
    </header>

    <main class="main">
        <div class="container">
            <div style="max-width: 400px; margin: 0 auto; background: white; padding: 2rem; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.1);">
                <h2 style="text-align: center; margin-bottom: 2rem; color: #333;">Admin Login</h2>
                
                <?php if($errorMessage): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($errorMessage); ?></div>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="form-group">
                        <label for="username" class="form-label">Username</label>
                        <input type="text" id="username" name="username" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" id="password" name="password" class="form-control" required>
                    </div>
                    
                    <button type="submit" class="btn btn-primary" style="width: 100%;">Login</button>
                </form>
                
                <p style="text-align: center; margin-top: 1rem;">
                    <a href="../index.php" style="color: #667eea;">Back to Main Site</a>
                </p>
            </div>
        </div>
    </main>
</body>
</html> 