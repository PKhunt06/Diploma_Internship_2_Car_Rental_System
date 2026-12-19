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
    $driverName = trim($_POST['name'] ?? '');
    $driverFullName = trim($_POST['full_name'] ?? '');
    $driverEmail = trim($_POST['email'] ?? '');
    $driverPhone = trim($_POST['phone'] ?? '');
    $driverLicenseNumber = trim($_POST['license_number'] ?? '');
    $driverAddress = trim($_POST['address'] ?? '');
    $driverDailyRate = floatval($_POST['daily_rate'] ?? 30.00);
    $driverExperienceYears = intval($_POST['experience_years'] ?? 0);
    
    if (empty($driverName) || empty($driverFullName) || empty($driverEmail) || empty($driverPhone) || empty($driverLicenseNumber) || $driverDailyRate <= 0 || $driverExperienceYears <= 0) {
        $errorMessage = 'Please fill in all required fields and ensure daily rate and experience years are greater than 0';
    } else {
        try {
            // Check if email or license number already exists
            $databaseStatement = $pdo->prepare("SELECT COUNT(*) FROM drivers WHERE email = ? OR license_number = ?");
            $databaseStatement->execute([$driverEmail, $driverLicenseNumber]);
            
            if ($databaseStatement->fetchColumn() > 0) {
                $errorMessage = 'A driver with this email or license number already exists';
            } else {
                $databaseStatement = $pdo->prepare("
                    INSERT INTO drivers (name, full_name, email, phone, license_number, address, daily_rate, experience_years, status) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'available')
                ");
                $databaseStatement->execute([$driverName, $driverFullName, $driverEmail, $driverPhone, $driverLicenseNumber, $driverAddress, $driverDailyRate, $driverExperienceYears]);
                
                $successMessage = 'Driver added successfully!';
                
                // Clear form data
                $driverName = $driverFullName = $driverEmail = $driverPhone = $driverLicenseNumber = $driverAddress = '';
                $driverDailyRate = 30.00;
                $driverExperienceYears = 0;
            }
            
        } catch (PDOException $exception) {
            $errorMessage = 'Error adding driver: ' . $exception->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Driver - Admin Panel</title>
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
                    <a href="drivers.php" class="btn btn-outline-light">Manage Drivers</a>
                    <a href="logout.php" class="btn btn-outline-light">Logout</a>
                </div>
            </nav>
        </div>
    </header>

    <main class="main">
        <div class="container">
            <div class="admin-content">
                <h1 style="color: #333; margin-bottom: 2rem;">Add New Driver</h1>
                
                <?php if($errorMessage): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($errorMessage); ?></div>
                <?php endif; ?>
                
                <?php if($successMessage): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($successMessage); ?></div>
                <?php endif; ?>
                
                <div style="max-width: 600px; background: white; padding: 2rem; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
                    <form method="POST">
                        <div class="form-group">
                            <label for="name" class="form-label">Full Name *</label>
                            <input type="text" id="name" name="name" class="form-control" value="<?php echo htmlspecialchars($driverName ?? ''); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="full_name" class="form-label">Full Name</label>
                            <input type="text" id="full_name" name="full_name" class="form-control" value="<?php echo htmlspecialchars($driverFullName ?? ''); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="email" class="form-label">Email Address *</label>
                            <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($driverEmail ?? ''); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="phone" class="form-label">Phone Number *</label>
                            <input type="tel" id="phone" name="phone" class="form-control" value="<?php echo htmlspecialchars($driverPhone ?? ''); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="license_number" class="form-label">Driver License Number *</label>
                            <input type="text" id="license_number" name="license_number" class="form-control" value="<?php echo htmlspecialchars($driverLicenseNumber ?? ''); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="address" class="form-label">Address</label>
                            <input type="text" id="address" name="address" class="form-control" value="<?php echo htmlspecialchars($driverAddress ?? ''); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="daily_rate" class="form-label">Daily Rate *</label>
                            <input type="number" id="daily_rate" name="daily_rate" class="form-control" min="0" value="<?php echo htmlspecialchars($driverDailyRate ?? ''); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="experience_years" class="form-label">Years of Experience *</label>
                            <input type="number" id="experience_years" name="experience_years" class="form-control" min="0" max="50" value="<?php echo htmlspecialchars($driverExperienceYears ?? ''); ?>" required>
                        </div>
                        
                        <div style="display: flex; gap: 1rem; margin-top: 2rem;">
                            <button type="submit" class="btn btn-primary">Add Driver</button>
                            <a href="drivers.php" class="btn btn-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </main>
</body>
</html> 