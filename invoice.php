<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['customer_id'])) {
    header('Location: login.php');
    exit();
}

// Check if rental ID is provided
if (!isset($_GET['id'])) {
    header('Location: my_rentals.php');
    exit();
}

$rentalId = $_GET['id'];

// Get rental details with customer and car information
$databaseStatement = $pdo->prepare("
    SELECT r.*, c.brand, c.model, c.year, c.license_plate, c.status, 
           cu.name as customer_name, cu.email as customer_email, cu.phone as customer_phone, cu.address as customer_address, 
           d.name as driver_name
    FROM rentals r
    JOIN cars c ON r.car_id = c.id
    JOIN customers cu ON r.customer_id = cu.id
    LEFT JOIN drivers d ON r.driver_id = d.id
    WHERE r.id = ? AND r.customer_id = ?
");
$databaseStatement->execute([$rentalId, $_SESSION['customer_id']]);
$rentalData = $databaseStatement->fetch();

if (!$rentalData) {
    header('Location: my_rentals.php');
    exit();
}

// Calculate rental duration
$startDate = new DateTime($rentalData['start_date']);
$endDate = new DateTime($rentalData['end_date']);
$rentalDuration = $startDate->diff($endDate)->days;

// Calculate car cost
$carCost = $rentalData['price_per_day'] * $rentalDuration;

// Calculate driver cost if a driver is assigned
$driverCost = 0;
if ($rentalData['driver_id']) {
    $driverStmt = $pdo->prepare("SELECT daily_rate FROM drivers WHERE id = ?");
    $driverStmt->execute([$rentalData['driver_id']]);
    $driverRate = $driverStmt->fetchColumn();
    if ($driverRate) {
        $driverCost = $driverRate * $rentalDuration;
    }
}

$subtotal = $carCost + $driverCost;
$gstRate = 0.10; // 10% GST
$gstAmount = $subtotal * $gstRate;
$totalWithGST = $subtotal + $gstAmount;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice - Car Rental System</title>
    <link rel="stylesheet" href="assets/css/style.css?v=2.0">
</head>
<body>
    <header class="header">
        <div class="container">
            <nav class="navbar">
                <div class="logo">
                    <span>🚗</span>
                    <span>CarRental</span>
                </div>
                <div class="nav-links">
                    <a href="index.php">Home</a>
                    <a href="my_rentals.php">My Rentals</a>
                    <a href="logout.php">Logout</a>
                </div>
            </nav>
        </div>
    </header>

    <main class="main">
        <div class="container">
            <div class="invoice-container" style="max-width: 800px; margin: 0 auto; background: white; padding: 2rem; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.1);">
                <div class="invoice-header" style="text-align: center; margin-bottom: 2rem; border-bottom: 2px solid #f0f0f0; padding-bottom: 1rem;">
                    <h1 style="color: #333; margin-bottom: 0.5rem;">🚗 Car Rental Invoice</h1>
                    <p style="color: #666; margin: 0;">Invoice #<?php echo str_pad($rentalData['id'], 6, '0', STR_PAD_LEFT); ?></p>
                    <p style="color: #666; margin: 0.5rem 0 0 0;">Date: <?php echo date('F d, Y', strtotime($rentalData['created_at'])); ?></p>
                </div>

                <div class="invoice-details" style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; margin-bottom: 2rem;">
                    <div class="customer-info">
                        <h3 style="color: #333; margin-bottom: 1rem;">Customer Information</h3>
                        <p><strong>Name:</strong> <?php echo htmlspecialchars($rentalData['customer_name']); ?></p>
                        <p><strong>Email:</strong> <?php echo htmlspecialchars($rentalData['customer_email']); ?></p>
                        <p><strong>Phone:</strong> <?php echo htmlspecialchars($rentalData['customer_phone']); ?></p>
                        <p><strong>Address:</strong> <?php echo htmlspecialchars($rentalData['customer_address']); ?></p>
                    </div>
                    
                    <div class="car-info">
                        <h3 style="color: #333; margin-bottom: 1rem;">Vehicle Information</h3>
                        <p><strong>Vehicle:</strong> <?php echo htmlspecialchars($rentalData['brand'] . ' ' . $rentalData['model']); ?></p>
                        <p><strong>Year:</strong> <?php echo htmlspecialchars($rentalData['year']); ?></p>
                        <p><strong>License Plate:</strong> <?php echo htmlspecialchars($rentalData['license_plate']); ?></p>
                        <p><strong>Status:</strong> 
                            <span class="badge badge-<?php echo $rentalData['status'] == 'active' ? 'success' : 'secondary'; ?>">
                                <?php echo ucfirst($rentalData['status']); ?>
                            </span>
                        </p>
                    </div>
                </div>

                <div class="rental-details" style="margin-bottom: 2rem;">
                    <h3 style="color: #333; margin-bottom: 1rem;">Rental Details</h3>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                        <p><strong>Start Date:</strong> <?php echo date('F d, Y', strtotime($rentalData['start_date'])); ?></p>
                        <p><strong>End Date:</strong> <?php echo date('F d, Y', strtotime($rentalData['end_date'])); ?></p>
                        <p><strong>Duration:</strong> <?php echo $rentalDuration; ?> day<?php echo $rentalDuration != 1 ? 's' : ''; ?></p>
                        <p><strong>Daily Rate:</strong> $<?php echo number_format($rentalData['price_per_day'], 2); ?></p>
                    </div>
                </div>

                <div class="invoice-summary" style="border-top: 2px solid #f0f0f0; padding-top: 1rem;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                        <span>Car Cost:</span>
                        <span>$<?php echo number_format($carCost, 2); ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                        <span>Driver Cost:</span>
                        <span>$<?php echo number_format($driverCost, 2); ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                        <span><strong>Subtotal:</strong></span>
                        <span><strong>$<?php echo number_format($subtotal, 2); ?></strong></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                        <span>GST (10%):</span>
                        <span>$<?php echo number_format($gstAmount, 2); ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px solid #ddd; padding-top: 1rem;">
                        <span style="font-size: 1.5rem; font-weight: bold; color: #333;">Total Amount (incl. GST):</span>
                        <span style="font-size: 1.5rem; font-weight: bold; color: #667eea;">$<?php echo number_format($totalWithGST, 2); ?></span>
                    </div>
                </div>

                <div class="invoice-actions" style="text-align: center; margin-top: 2rem;">
                    <button onclick="window.print()" class="btn btn-primary" style="margin-right: 1rem;">Print Invoice</button>
                    <a href="my_rentals.php" class="btn btn-secondary">Back to My Rentals</a>
                </div>
            </div>
        </div>
    </main>

    <style>
        @media print {
            .header, .invoice-actions { display: none; }
            .invoice-container { box-shadow: none; }
        }
    </style>
</body>
</html> 