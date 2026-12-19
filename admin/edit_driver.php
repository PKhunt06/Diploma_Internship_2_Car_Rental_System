<?php
session_start();
require_once '../config/database.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

$message = '';
$driver_id = $_GET['id'] ?? 0;

// Fetch driver data
$stmt = $pdo->prepare("SELECT * FROM drivers WHERE id = ?");
$stmt->execute([$driver_id]);
$driver = $stmt->fetch();

if (!$driver) {
    header('Location: drivers.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $license_number = trim($_POST['license_number'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $daily_rate = floatval($_POST['daily_rate'] ?? 0);
    $status = $_POST['status'] ?? 'available';
    
    // Validation
    if (empty($full_name) || empty($license_number) || empty($phone) || $daily_rate <= 0) {
        $message = '<div class="alert alert-danger">Please fill in all required fields and ensure daily rate is greater than 0.</div>';
    } else {
        // Check if license number already exists (excluding current driver)
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM drivers WHERE license_number = ? AND id != ?");
        $stmt->execute([$license_number, $driver_id]);
        if ($stmt->fetchColumn() > 0) {
            $message = '<div class="alert alert-danger">A driver with this license number already exists.</div>';
        } else {
            // Update driver
            $stmt = $pdo->prepare("UPDATE drivers SET full_name = ?, license_number = ?, phone = ?, email = ?, address = ?, daily_rate = ?, status = ? WHERE id = ?");
            if ($stmt->execute([$full_name, $license_number, $phone, $email, $address, $daily_rate, $status, $driver_id])) {
                $message = '<div class="alert alert-success">Driver updated successfully!</div>';
                // Refresh driver data
                $stmt = $pdo->prepare("SELECT * FROM drivers WHERE id = ?");
                $stmt->execute([$driver_id]);
                $driver = $stmt->fetch();
            } else {
                $message = '<div class="alert alert-danger">Failed to update driver. Please try again.</div>';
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
    <title>Edit Driver - Admin Panel</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=2.0">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🚗 Edit Driver</h1>
            <nav>
                <a href="drivers.php" class="btn btn-secondary">Back to Drivers</a>
                <a href="index.php" class="btn btn-secondary">Dashboard</a>
                <a href="logout.php" class="btn btn-danger">Logout</a>
            </nav>
        </div>

        <?php echo $message; ?>

        <div class="card">
            <div class="card-header">
                <h2>Edit Driver Information</h2>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="full_name">Full Name *</label>
                        <input type="text" id="full_name" name="full_name" class="form-control"
                            value="<?php
                                echo htmlspecialchars(
                                    (isset($driver['full_name']) && trim($driver['full_name']) !== '') 
                                        ? $driver['full_name'] 
                                        : (isset($driver['name']) ? $driver['name'] : '')
                                );
                            ?>"
                            required>
                    </div>

                    <div class="form-group">
                        <label for="license_number">Driver License Number *</label>
                        <input type="text" id="license_number" name="license_number" class="form-control" value="<?php echo htmlspecialchars(isset($driver['license_number']) ? $driver['license_number'] : ''); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="phone">Phone Number *</label>
                        <input type="tel" id="phone" name="phone" class="form-control" value="<?php echo htmlspecialchars(isset($driver['phone']) ? $driver['phone'] : ''); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars(isset($driver['email']) ? $driver['email'] : ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="address">Address</label>
                        <textarea id="address" name="address" class="form-control" rows="3"><?php echo htmlspecialchars(isset($driver['address']) ? $driver['address'] : ''); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="daily_rate">Daily Rate ($) *</label>
                        <input type="number" id="daily_rate" name="daily_rate" class="form-control" step="0.01" min="0" value="<?php echo htmlspecialchars(isset($driver['daily_rate']) ? $driver['daily_rate'] : '0'); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="status">Status</label>
                        <select id="status" name="status" class="form-control">
                            <option value="available" <?php echo (isset($driver['status']) && $driver['status'] == 'available') ? 'selected' : ''; ?>>Available</option>
                            <option value="assigned" <?php echo (isset($driver['status']) && $driver['status'] == 'assigned') ? 'selected' : ''; ?>>Assigned</option>
                            <option value="unavailable" <?php echo (isset($driver['status']) && $driver['status'] == 'unavailable') ? 'selected' : ''; ?>>Unavailable</option>
                        </select>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Update Driver</button>
                        <a href="drivers.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html> 