<?php
session_start();
require_once '../config/database.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

// Handle admin deletion
if (isset($_GET['delete'])) {
    $admin_id_to_delete = $_GET['delete'];
    // Prevent admin from deleting themselves
    if ($admin_id_to_delete != $_SESSION['admin_id']) {
        $stmt = $pdo->prepare("DELETE FROM admins WHERE id = ?");
        $stmt->execute([$admin_id_to_delete]);
    }
    header('Location: admins.php');
    exit();
}

// Get all admins
$databaseStatement = $pdo->query("SELECT * FROM admins ORDER BY created_at DESC");
$allAdmins = $databaseStatement->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Admins - Admin Panel</title>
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
                    <a href="logout.php" class="btn btn-outline-light">Logout</a>
                </div>
            </nav>
        </div>
    </header>

    <main class="main">
        <div class="container">
            <div class="admin-content">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                    <h1 style="color: #333;">Manage Admins</h1>
                    <a href="add_admin.php" class="btn btn-primary">Add New Admin</a>
                </div>
                
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Username</th>
                                <th>Full Name</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Registration Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($allAdmins as $adminData): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($adminData['username']); ?></td>
                                <td><?php echo htmlspecialchars($adminData['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($adminData['email']); ?></td>
                                <td>
                                    <span class="badge badge-primary">
                                        <?php echo ucfirst($adminData['role'] ?? 'admin'); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($adminData['created_at'])); ?></td>
                                <td>
                                    <div style="display: flex; gap: 0.5rem;">
                                        <a href="edit_admin.php?id=<?php echo $adminData['id']; ?>" class="btn btn-sm btn-secondary">Edit</a>
                                        <?php if($adminData['id'] != $_SESSION['admin_id']): ?>
                                            <a href="delete_admin.php?id=<?php echo $adminData['id']; ?>" class="btn btn-sm btn-danger" 
                                               onclick="return confirm('Are you sure you want to delete this admin?')">Delete</a>
                                        <?php else: ?>
                                            <span class="text-muted">Current User</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
</body>
</html> 