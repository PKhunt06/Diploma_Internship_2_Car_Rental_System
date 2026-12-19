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
    $carBrand = $_POST['brand'] ?? '';
    $carModel = $_POST['model'] ?? '';
    $carYear = $_POST['year'] ?? '';
    $carLicensePlate = $_POST['license_plate'] ?? '';
    $carPricePerDay = $_POST['price_per_day'] ?? '';
    $carStatus = $_POST['status'] ?? 'available';
    $carFeatures = $_POST['features'] ?? '';
    
    if (empty($carBrand) || empty($carModel) || empty($carYear) || empty($carLicensePlate) || empty($carPricePerDay)) {
        $errorMessage = 'Please fill in all required fields';
    } else {
        try {
            // Handle image upload
            $uploadedImage = null;
            if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
                $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
                $maxSize = 5 * 1024 * 1024; // 5MB
                
                if (in_array($_FILES['image']['type'], $allowedTypes) && $_FILES['image']['size'] <= $maxSize) {
                    $uploadDirectory = '../uploads/';
                    $fileExtension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                    $uploadedImage = uniqid() . '.' . $fileExtension;
                    $uploadPath = $uploadDirectory . $uploadedImage;
                    
                    if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadPath)) {
                        // Image uploaded successfully
                    } else {
                        $errorMessage = 'Failed to upload image';
                    }
                } else {
                    $errorMessage = 'Invalid image format or size too large';
                }
            }
            
            if (empty($errorMessage)) {
                $databaseStatement = $pdo->prepare("
                    INSERT INTO cars (brand, model, year, license_plate, price_per_day, status, image, features) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $databaseStatement->execute([$carBrand, $carModel, $carYear, $carLicensePlate, $carPricePerDay, $carStatus, $uploadedImage, $carFeatures]);
                
                $successMessage = 'Car added successfully!';
                
                // Clear form data
                $carBrand = $carModel = $carYear = $carLicensePlate = $carPricePerDay = '';
                $carStatus = 'available';
            }
            
        } catch (PDOException $exception) {
            $errorMessage = 'Error adding car: ' . $exception->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Car - Admin Panel</title>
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
                    <a href="cars.php" class="btn btn-outline-light">Manage Cars</a>
                    <a href="logout.php" class="btn btn-outline-light">Logout</a>
                </div>
            </nav>
        </div>
    </header>

    <main class="main">
        <div class="container">
            <div class="admin-content">
                <h1 style="color: #333; margin-bottom: 2rem;">Add New Car</h1>
                
                <?php if($errorMessage): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($errorMessage); ?></div>
                <?php endif; ?>
                
                <?php if($successMessage): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($successMessage); ?></div>
                <?php endif; ?>
                
                <div style="max-width: 600px; background: white; padding: 2rem; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
                    <form method="POST" enctype="multipart/form-data">
                        <div class="form-group">
                            <label for="brand" class="form-label">Brand *</label>
                            <input type="text" id="brand" name="brand" class="form-control" value="<?php echo htmlspecialchars($carBrand ?? ''); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="model" class="form-label">Model *</label>
                            <input type="text" id="model" name="model" class="form-control" value="<?php echo htmlspecialchars($carModel ?? ''); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="year" class="form-label">Year *</label>
                            <input type="number" id="year" name="year" class="form-control" min="1900" max="<?php echo date('Y') + 1; ?>" value="<?php echo htmlspecialchars($carYear ?? ''); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="license_plate" class="form-label">License Plate *</label>
                            <input type="text" id="license_plate" name="license_plate" class="form-control" value="<?php echo htmlspecialchars($carLicensePlate ?? ''); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="price_per_day" class="form-label">Price per Day *</label>
                            <input type="number" id="price_per_day" name="price_per_day" class="form-control" min="0" step="0.01" value="<?php echo htmlspecialchars($carPricePerDay ?? ''); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="status" class="form-label">Status</label>
                            <select id="status" name="status" class="form-control">
                                <option value="available" <?php echo ($carStatus ?? '') == 'available' ? 'selected' : ''; ?>>Available</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="features" class="form-label">Features <span style="color: #888; font-weight: normal;">(comma separated)</span></label>
                            <input type="text" id="features" name="features" class="form-control" value="<?php echo htmlspecialchars($carFeatures ?? ''); ?>" placeholder="e.g. Air Conditioning, GPS, Bluetooth">
                            <small style="color: #666;">Example: Air Conditioning, GPS, Bluetooth, Sunroof</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="image" class="form-label">Car Image</label>
                            <input type="file" id="image" name="image" class="form-control" accept="image/*">
                            <small style="color: #666;">Max size: 5MB. Supported formats: JPG, PNG, GIF</small>
                        </div>
                        
                        <div style="display: flex; gap: 1rem; margin-top: 2rem;">
                            <button type="submit" class="btn btn-primary">Add Car</button>
                            <a href="cars.php" class="btn btn-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </main>
</body>
</html> 