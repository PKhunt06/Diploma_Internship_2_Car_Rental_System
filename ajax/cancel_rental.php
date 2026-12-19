<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['customer_id'])) {
    echo json_encode(['success' => false, 'message' => 'You must be logged in to cancel a rental']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$rentalId = intval($_POST['rental_id'] ?? 0);

if (!$rentalId) {
    echo json_encode(['success' => false, 'message' => 'Invalid rental ID']);
    exit();
}

try {
    // Check if rental exists and belongs to the user
    $databaseStatement = $pdo->prepare("
        SELECT r.*, c.status as car_status, d.status as driver_status 
        FROM rentals r 
        JOIN cars c ON r.car_id = c.id 
        LEFT JOIN drivers d ON r.driver_id = d.id 
        WHERE r.id = ? AND r.customer_id = ?
    ");
    $databaseStatement->execute([$rentalId, $_SESSION['customer_id']]);
    $rental = $databaseStatement->fetch();

    if (!$rental) {
        echo json_encode(['success' => false, 'message' => 'Rental not found or you do not have permission to cancel it']);
        exit();
    }

    if ($rental['status'] !== 'active') {
        echo json_encode(['success' => false, 'message' => 'Only active rentals can be cancelled']);
        exit();
    }

    // Begin transaction
    $pdo->beginTransaction();

    // Update rental status to cancelled
    $databaseStatement = $pdo->prepare("UPDATE rentals SET status = 'cancelled' WHERE id = ?");
    $databaseStatement->execute([$rentalId]);

    // Update car status back to available
    $databaseStatement = $pdo->prepare("UPDATE cars SET status = 'available' WHERE id = ?");
    $databaseStatement->execute([$rental['car_id']]);

    // Update driver status back to available if there was a driver
    if ($rental['driver_id']) {
        $databaseStatement = $pdo->prepare("UPDATE drivers SET status = 'available' WHERE id = ?");
        $databaseStatement->execute([$rental['driver_id']]);
    }

    // Commit transaction
    $pdo->commit();

    echo json_encode(['success' => true, 'message' => 'Rental cancelled successfully']);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'message' => 'An error occurred while cancelling the rental']);
}
?> 