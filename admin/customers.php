<?php
session_start();
require_once '../config/database.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

// Handle customer deletion
if (isset($_GET['delete'])) {
    $customer_id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM customers WHERE id = ?");
    $stmt->execute([$customer_id]);
    header('Location: customers.php');
    exit();
}

// Get all customers
$databaseStatement = $pdo->query("SELECT * FROM customers ORDER BY created_at DESC");
$allCustomers = $databaseStatement->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Customers - Admin Panel</title>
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
                <h1 style="color: #333; margin-bottom: 2rem;">Manage Customers</h1>
                
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Address</th>
                                <th>License Number</th>
                                <th>Registration Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($allCustomers as $customerData): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($customerData['name']); ?></td>
                                <td><?php echo htmlspecialchars($customerData['email']); ?></td>
                                <td><?php echo htmlspecialchars($customerData['phone']); ?></td>
                                <td><?php echo htmlspecialchars($customerData['address']); ?></td>
                                <td><?php echo htmlspecialchars($customerData['license_number']); ?></td>
                                <td><?php echo date('M d, Y', strtotime($customerData['created_at'])); ?></td>
                                <td>
                                    <div style="display: flex; gap: 0.5rem;">
                                        <a href="edit_customer.php?id=<?php echo $customerData['id']; ?>" class="btn btn-sm btn-secondary">Edit</a>
                                        <a href="customers.php?delete=<?php echo $customerData['id']; ?>" class="btn btn-sm btn-danger"
                                           onclick="return confirm('Are you sure you want to delete this customer?')">Delete</a>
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