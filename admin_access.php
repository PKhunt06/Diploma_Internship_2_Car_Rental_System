<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Access - Car Rental System</title>
    <link rel="stylesheet" href="assets/css/style.css?v=2.0">
    <style>
        .admin-access-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }
        .admin-access-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            padding: 3rem;
            max-width: 500px;
            width: 100%;
            text-align: center;
        }
        .admin-access-header {
            margin-bottom: 2rem;
        }
        .admin-access-header h1 {
            color: #2c3e50;
            margin-bottom: 0.5rem;
        }
        .admin-access-header p {
            color: #7f8c8d;
            margin: 0;
        }
        .admin-access-info {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 2rem;
        }
        .admin-access-info h3 {
            color: #2c3e50;
            margin-bottom: 1rem;
        }
        .admin-access-info p {
            color: #7f8c8d;
            margin: 0.5rem 0;
        }
        .back-to-site {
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
    <div class="admin-access-container">
        <div class="admin-access-card">
            <div class="admin-access-header">
                <h1>🚗 Admin Access</h1>
                <p>Car Rental System Administration</p>
            </div>
            
            <div class="admin-access-info">
                <h3>Administrator Access</h3>
                <p>This area is restricted to authorized administrators only.</p>
                <p>If you are an administrator, please use the link below to access the admin panel.</p>
            </div>
            
            <a href="admin/login.php" class="btn btn-primary" style="width: 100%; margin-bottom: 1rem;">Access Admin Panel</a>
            
            <div class="admin-access-info">
                <h4 style="margin-bottom: 0.5rem; color: #2c3e50;">Default Admin Credentials:</h4>
                <p style="margin: 0; color: #7f8c8d;"><strong>Username:</strong> admin</p>
                <p style="margin: 0; color: #7f8c8d;"><strong>Password:</strong> password</p>
                <p style="margin: 0.5rem 0 0 0; color: #e74c3c; font-size: 0.9rem;"><strong>Important:</strong> Change password after first login!</p>
            </div>
            
            <div class="back-to-site">
                <a href="index.php">← Back to Main Site</a>
            </div>
        </div>
    </div>
</body>
</html> 