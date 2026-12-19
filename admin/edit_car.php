<?php
session_start();
require_once '../config/database.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

$car_id = $_GET['id'] ?? 0;
$error = '';
$success = '';

// Fetch car details
$stmt = $pdo->prepare("SELECT * FROM cars WHERE id = ?");
$stmt->execute([$car_id]);
$car = $stmt->fetch();

if (!$car) {
    header('Location: cars.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $brand = $_POST['brand'] ?? '';
    $model = $_POST['model'] ?? '';
    $year = $_POST['year'] ?? '';
    $license_plate = $_POST['license_plate'] ?? '';
    $price_per_day = $_POST['price_per_day'] ?? '';
    $status = $_POST['status'] ?? 'available';
    $features = $_POST['features'] ?? '';
    
    // Handle image upload
    $image = $car['image']; // Keep existing image by default
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        if (in_array($_FILES['image']['type'], $allowed_types) && $_FILES['image']['size'] <= $max_size) {
            $upload_dir = '../uploads/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $filename = uniqid() . '.' . $file_extension;
            $filepath = $upload_dir . $filename;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $filepath)) {
                // Delete old image if exists
                if ($car['image'] && file_exists($upload_dir . $car['image'])) {
                    unlink($upload_dir . $car['image']);
                }
                $image = $filename;
            } else {
                $error = 'Failed to upload image';
            }
        } else {
            $error = 'Invalid image format or size too large (max 5MB)';
        }
    }
    
    if (empty($error)) {
        if (empty($brand) || empty($model) || empty($year) || empty($license_plate) || empty($price_per_day)) {
            $error = 'Please fill in all required fields';
        } elseif (!is_numeric($year) || $year < 1900 || $year > date('Y') + 1) {
            $error = 'Please enter a valid year';
        } elseif (!is_numeric($price_per_day) || $price_per_day <= 0) {
            $error = 'Please enter a valid price per day';
        } else {
            // Check if license plate already exists (excluding current car)
            $stmt = $pdo->prepare("SELECT id FROM cars WHERE license_plate = ? AND id != ?");
            $stmt->execute([$license_plate, $car_id]);
            
            if ($stmt->fetch()) {
                $error = 'License plate already exists';
            } else {
                $stmt = $pdo->prepare("UPDATE cars SET brand = ?, model = ?, year = ?, license_plate = ?, price_per_day = ?, status = ?, image = ?, features = ? WHERE id = ?");
                if ($stmt->execute([$brand, $model, $year, $license_plate, $price_per_day, $status, $image, $features, $car_id])) {
                    $success = 'Car updated successfully!';
                    // Refresh car data
                    $stmt = $pdo->prepare("SELECT * FROM cars WHERE id = ?");
                    $stmt->execute([$car_id]);
                    $car = $stmt->fetch();
                } else {
                    $error = 'Failed to update car. Please try again.';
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
    <title>Edit Car - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=2.0">
</head>
<body>
    <header class="admin-header">
        <div class="container">
            <div class="nav">
                <h1 style="margin: 0;">🚗 Edit Car</h1>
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
                <h2 style="text-align: center; margin-bottom: 2rem; color: white;">Edit Car</h2>
                
                <?php if($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                
                <?php if($success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>
                
                <div class="card">
                    <div class="card-body">
                        <form method="POST" enctype="multipart/form-data">
                            <div class="form-group">
                                <label for="brand" class="form-label">Brand *</label>
                                <input type="text" id="brand" name="brand" class="form-control" value="<?php echo htmlspecialchars($car['brand']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="model" class="form-label">Model *</label>
                                <input type="text" id="model" name="model" class="form-control" value="<?php echo htmlspecialchars($car['model']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="year" class="form-label">Year *</label>
                                <input type="number" id="year" name="year" class="form-control" min="1900" max="<?php echo date('Y') + 1; ?>" value="<?php echo htmlspecialchars($car['year']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="license_plate" class="form-label">License Plate *</label>
                                <input type="text" id="license_plate" name="license_plate" class="form-control" value="<?php echo htmlspecialchars($car['license_plate']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="price_per_day" class="form-label">Price Per Day ($) *</label>
                                <input type="number" id="price_per_day" name="price_per_day" class="form-control" min="0" step="0.01" value="<?php echo htmlspecialchars($car['price_per_day']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="status" class="form-label">Status</label>
                                <select id="status" name="status" class="form-control">
                                    <option value="available" <?php echo $car['status'] == 'available' ? 'selected' : ''; ?>>Available</option>
                                    <option value="rented" <?php echo $car['status'] == 'rented' ? 'selected' : ''; ?>>Rented</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="features" class="form-label">Features <span style="color: #888; font-weight: normal;">(comma separated)</span></label>
                                <input type="text" id="features" name="features" class="form-control" value="<?php echo htmlspecialchars($car['features'] ?? ''); ?>" placeholder="e.g. Air Conditioning, GPS, Bluetooth">
                                <small style="color: #666;">Example: Air Conditioning, GPS, Bluetooth, Sunroof</small>
                            </div>
                            <div class="form-group">
                                <label for="image" class="form-label">Car Image</label>
                                <?php if($car['image']): ?>
                                    <div style="margin-bottom: 1rem;">
                                        <img src="../uploads/<?php echo htmlspecialchars($car['image']); ?>" alt="Current car image" style="max-width: 200px; border-radius: 8px;">
                                        <p style="margin: 0.5rem 0; color: #666;">Current image</p>
                                    </div>
                                <?php endif; ?>
                                <input type="file" id="image" name="image" class="form-control" accept="image/*">
                                <small style="color: #666;">Max size: 5MB. Supported formats: JPG, PNG, GIF. Leave empty to keep current image.</small>
                            </div>
                            <div style="display: flex; gap: 1rem;">
                                <button type="submit" class="btn btn-primary">Update Car</button>
                                <a href="cars.php" class="btn btn-secondary">Cancel</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </main>
</body>
</html> 