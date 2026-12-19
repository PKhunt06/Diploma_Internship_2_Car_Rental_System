<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$inputUsername = $_POST['username'] ?? '';
$inputPassword = $_POST['password'] ?? '';
$rememberMe = isset($_POST['remember_me']);

if (empty($inputUsername) || empty($inputPassword)) {
    echo json_encode(['success' => false, 'message' => 'Please enter your username and password']);
    exit();
}

try {
    $databaseStatement = $pdo->prepare("SELECT * FROM customers WHERE username = ?");
    $databaseStatement->execute([$inputUsername]);
    $customerData = $databaseStatement->fetch();
    
    if ($customerData && password_verify($inputPassword, $customerData['password'])) {
        // Set session variables
        $_SESSION['customer_id'] = $customerData['id'];
        $_SESSION['customer_name'] = $customerData['name'];
        $_SESSION['customer_email'] = $customerData['email'];
        
        // Set remember me cookie if requested
        if ($rememberMe) {
            $token = bin2hex(random_bytes(32));
            $expires = time() + (30 * 24 * 60 * 60); // 30 days
            
            // Store token in database
            $tokenStmt = $pdo->prepare("UPDATE customers SET remember_token = ?, token_expires = ? WHERE id = ?");
            $tokenStmt->execute([$token, date('Y-m-d H:i:s', $expires), $customerData['id']]);
            
            // Set cookie
            setcookie('remember_token', $token, $expires, '/', '', true, true);
        }
        
        echo json_encode([
            'success' => true, 
            'message' => 'Login successful',
            'redirect' => 'index.php'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid username or password']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'An error occurred during login']);
}
?> 