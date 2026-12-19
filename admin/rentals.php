<?php
session_start();
require_once '../config/database.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

// Handle rental status update
if (isset($_GET['status']) && isset($_GET['id'])) {
    $rental_id = $_GET['id'];
    $status = $_GET['status'];
    
    $stmt = $pdo->prepare("UPDATE rentals SET status = ? WHERE id = ?");
    $stmt->execute([$status, $rental_id]);
    
    // If marking as completed, make car available again
    if ($status == 'completed') {
        $stmt = $pdo->prepare("
            UPDATE cars c 
            JOIN rentals r ON c.id = r.car_id 
            SET c.status = 'available' 
            WHERE r.id = ?
        ");
        $stmt->execute([$rental_id]);
        
        // Also make driver available if assigned
        $stmt = $pdo->prepare("SELECT driver_id FROM rentals WHERE id = ?");
        $stmt->execute([$rental_id]);
        $driver_id = $stmt->fetchColumn();
        if ($driver_id) {
            $stmt = $pdo->prepare("UPDATE drivers SET status = 'available' WHERE id = ?");
            $stmt->execute([$driver_id]);
        }
    }
    
    header('Location: rentals.php');
    exit();
}

// Handle rental deletion
if (isset($_GET['delete'])) {
    $rental_id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM rentals WHERE id = ?");
    $stmt->execute([$rental_id]);
    header('Location: rentals.php');
    exit();
}

// Get all rentals with customer and car information
$databaseStatement = $pdo->query("
    SELECT r.*, c.name as customer_name, c.email as customer_email, 
           ca.brand, ca.model, ca.year
    FROM rentals r 
    JOIN customers c ON r.customer_id = c.id 
    JOIN cars ca ON r.car_id = ca.id 
    ORDER BY r.created_at DESC
");
$allRentals = $databaseStatement->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Rentals - Admin Panel</title>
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
                <h1 style="color: #333; margin-bottom: 2rem;">Manage Rentals</h1>
                
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Customer</th>
                                <th>Car</th>
                                <th>Start Date</th>
                                <th>End Date</th>
                                <th>Total Amount</th>
                                <th>Status</th>
                                <th>Created Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($allRentals as $rentalData): ?>
                            <tr>
                                <td>
                                    <div>
                                        <strong><?php echo htmlspecialchars($rentalData['customer_name']); ?></strong>
                                        <br>
                                        <small style="color: #666;"><?php echo htmlspecialchars($rentalData['customer_email']); ?></small>
                                    </div>
                                </td>
                                <td>
                                    <div>
                                        <strong><?php echo htmlspecialchars($rentalData['brand'] . ' ' . $rentalData['model']); ?></strong>
                                        <br>
                                        <small style="color: #666;"><?php echo htmlspecialchars($rentalData['year']); ?></small>
                                    </div>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($rentalData['start_date'])); ?></td>
                                <td><?php echo date('M d, Y', strtotime($rentalData['end_date'])); ?></td>
                                <td>$<?php echo number_format($rentalData['total_amount'], 2); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $rentalData['status'] == 'active' ? 'success' : ($rentalData['status'] == 'completed' ? 'primary' : 'secondary'); ?>">
                                        <?php echo ucfirst($rentalData['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($rentalData['created_at'])); ?></td>
                                <td>
                                    <div style="display: flex; gap: 0.5rem;">
                                        <?php if($rentalData['status'] == 'active'): ?>
                                            <a href="rentals.php?status=completed&id=<?php echo $rentalData['id']; ?>" class="btn btn-sm btn-success">Complete</a>
                                        <?php endif; ?>
                                        <a href="rentals.php?delete=<?php echo $rentalData['id']; ?>" class="btn btn-sm btn-danger"
                                           onclick="return confirm('Are you sure you want to delete this rental?')">Delete</a>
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