<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$username = $_POST['username'] ?? '';

if (empty($username)) {
    echo json_encode(['success' => false, 'message' => 'Please enter your username']);
    exit();
}

try {
    // Check if user exists
    $databaseStatement = $pdo->prepare("SELECT id, name, email FROM customers WHERE username = ?");
    $databaseStatement->execute([$username]);
    $customerData = $databaseStatement->fetch();
    
    if (!$customerData) {
        echo json_encode(['success' => false, 'message' => 'Username not found']);
        exit();
    }
    
    // Generate reset token
    $resetToken = bin2hex(random_bytes(32));
    $expires = date('Y-m-d H:i:s', time() + (60 * 60)); // 1 hour
    
    // Store reset token in database
    $tokenStmt = $pdo->prepare("UPDATE customers SET reset_token = ?, reset_expires = ? WHERE id = ?");
    $tokenStmt->execute([$resetToken, $expires, $customerData['id']]);
    
    // In a real application, you would send an email here
    // For demo purposes, we'll just return success
    
    echo json_encode([
        'success' => true, 
        'message' => 'Password reset instructions have been sent to your email address'
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'An error occurred while processing your request']);
}
?> 