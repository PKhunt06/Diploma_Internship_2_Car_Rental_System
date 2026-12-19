<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['customer_id'])) {
    echo json_encode(['success' => false, 'message' => 'You must be logged in to rent a car']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$selectedCarId = $_POST['car_id'] ?? 0;
$rentalStartDate = $_POST['start_date'] ?? '';
$rentalEndDate = $_POST['end_date'] ?? '';
$selectedDriverId = $_POST['driver_id'] ?? null;

// Convert empty string to null for driver_id
if ($selectedDriverId === '') {
    $selectedDriverId = null;
}

// Validate inputs
if (empty($rentalStartDate) || empty($rentalEndDate)) {
    echo json_encode(['success' => false, 'message' => 'Please select both start and end dates']);
    exit();
}

if ($rentalStartDate >= $rentalEndDate) {
    echo json_encode(['success' => false, 'message' => 'End date must be after start date']);
    exit();
}

if ($rentalStartDate < date('Y-m-d')) {
    echo json_encode(['success' => false, 'message' => 'Start date cannot be in the past']);
    exit();
}

try {
    // Fetch car details
    $databaseStatement = $pdo->prepare("SELECT * FROM cars WHERE id = ? AND status = 'available'");
    $databaseStatement->execute([$selectedCarId]);
    $selectedCar = $databaseStatement->fetch();

    if (!$selectedCar) {
        echo json_encode(['success' => false, 'message' => 'Car not found or not available']);
        exit();
    }

    $startDateTime = new DateTime($rentalStartDate);
    $endDateTime = new DateTime($rentalEndDate);
    $rentalDays = $endDateTime->diff($startDateTime)->days;
    $carRentalCost = $rentalDays * $selectedCar['price_per_day'];
    
    // Add driver cost if selected
    $driverRentalCost = 0;
    if ($selectedDriverId) {
        // Check if driver exists and is available
        $databaseStatement = $pdo->prepare("SELECT * FROM drivers WHERE id = ?");
        $databaseStatement->execute([$selectedDriverId]);
        $selectedDriver = $databaseStatement->fetch();
        
        if (!$selectedDriver) {
            echo json_encode(['success' => false, 'message' => 'Selected driver does not exist']);
            exit();
        }
        
        if ($selectedDriver['status'] !== 'available') {
            echo json_encode(['success' => false, 'message' => 'Selected driver is not available']);
            exit();
        }
        
        $driverRate = isset($selectedDriver['daily_rate']) ? $selectedDriver['daily_rate'] : 30;
        $driverRentalCost = $rentalDays * $driverRate;
        $carRentalCost += $driverRentalCost;
    }
    
    // Check if car is still available
    $databaseStatement = $pdo->prepare("SELECT status FROM cars WHERE id = ?");
    $databaseStatement->execute([$selectedCarId]);
    $currentCarStatus = $databaseStatement->fetchColumn();
    
    if ($currentCarStatus !== 'available') {
        echo json_encode(['success' => false, 'message' => 'This car is no longer available']);
        exit();
    }
    
    // Begin transaction
    $pdo->beginTransaction();
    
    // Create rental
    $databaseStatement = $pdo->prepare("INSERT INTO rentals (customer_id, car_id, driver_id, start_date, end_date, price_per_day, total_amount) VALUES (?, ?, ?, ?, ?, ?, ?)");
    
    if ($databaseStatement->execute([$_SESSION['customer_id'], $selectedCarId, $selectedDriverId, $rentalStartDate, $rentalEndDate, $selectedCar['price_per_day'], $carRentalCost])) {
        $rentalId = $pdo->lastInsertId();
        
        // Update car status
        $databaseStatement = $pdo->prepare("UPDATE cars SET status = 'rented' WHERE id = ?");
        $databaseStatement->execute([$selectedCarId]);
        
        // Update driver status if assigned
        if ($selectedDriverId) {
            $databaseStatement = $pdo->prepare("UPDATE drivers SET status = 'assigned' WHERE id = ?");
            $databaseStatement->execute([$selectedDriverId]);
        }
        
        // Commit transaction
        $pdo->commit();
        
        $successMessage = 'Car rented successfully! Total cost: $' . number_format($carRentalCost, 2);
        if ($driverRentalCost > 0) {
            $successMessage .= ' (includes driver cost: $' . number_format($driverRentalCost, 2) . ')';
        }
        
        echo json_encode([
            'success' => true, 
            'message' => $successMessage,
            'rental_id' => $rentalId
        ]);
    } else {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Failed to create rental. Please try again.']);
    }
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'message' => 'An error occurred. Please try again.']);
}
?> 