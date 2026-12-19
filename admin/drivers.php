<?php
session_start();
require_once '../config/database.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

$message = '';

// Handle driver deletion
if (isset($_GET['delete'])) {
    $driver_id = $_GET['delete'];
    
    // Check if driver is currently assigned to any rental
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM rentals WHERE driver_id = ? AND status = 'active'");
    $stmt->execute([$driver_id]);
    $active_rentals = $stmt->fetchColumn();
    
    if ($active_rentals > 0) {
        $message = '<div class="alert alert-danger">Cannot delete driver who is currently assigned to an active rental.</div>';
    } else {
        $stmt = $pdo->prepare("DELETE FROM drivers WHERE id = ?");
        if ($stmt->execute([$driver_id])) {
            $message = '<div class="alert alert-success">Driver deleted successfully!</div>';
        } else {
            $message = '<div class="alert alert-danger">Failed to delete driver.</div>';
        }
    }
}

// Fetch all drivers
$databaseStatement = $pdo->query("SELECT * FROM drivers ORDER BY name");
$allDrivers = $databaseStatement->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Drivers - Admin Panel</title>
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
                    <h1 style="color: #333;">Manage Drivers</h1>
                    <a href="add_driver.php" class="btn btn-primary">Add New Driver</a>
                </div>
                
                <?php echo $message; ?>

                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Full Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>License Number</th>
                                <th>Daily Rate</th>
                                <th>Experience (Years)</th>
                                <th>Status</th>
                                <th>Registration Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($allDrivers as $driverData): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($driverData['name']); ?></td>
                                <td><?php echo htmlspecialchars(isset($driverData['full_name']) ? $driverData['full_name'] : $driverData['name']); ?></td>
                                <td><?php echo htmlspecialchars($driverData['email']); ?></td>
                                <td><?php echo htmlspecialchars($driverData['phone']); ?></td>
                                <td><?php echo htmlspecialchars($driverData['license_number']); ?></td>
                                <td>$<?php echo isset($driverData['daily_rate']) ? number_format($driverData['daily_rate'], 2) : '0.00'; ?></td>
                                <td><?php echo htmlspecialchars($driverData['experience_years']); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $driverData['status'] == 'available' ? 'success' : 'danger'; ?>">
                                        <?php echo ucfirst($driverData['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($driverData['created_at'])); ?></td>
                                <td>
                                    <div style="display: flex; gap: 0.5rem;">
                                        <a href="edit_driver.php?id=<?php echo $driverData['id']; ?>" class="btn btn-sm btn-secondary">Edit</a>
                                        <a href="drivers.php?delete=<?php echo $driverData['id']; ?>" class="btn btn-sm btn-danger" 
                                           onclick="return confirm('Are you sure you want to delete this driver?')">Delete</a>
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