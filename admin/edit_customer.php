<?php
session_start();
require_once '../config/database.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

$customer_id = $_GET['id'] ?? 0;
$error = '';
$success = '';

// Fetch customer details
$stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
$stmt->execute([$customer_id]);
$customer = $stmt->fetch();

if (!$customer) {
    header('Location: customers.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $address = $_POST['address'] ?? '';
    $license_number = $_POST['license_number'] ?? '';

    if (empty($name) || empty($email) || empty($phone) || empty($address) || empty($license_number)) {
        $error = 'Please fill in all required fields';
    } else {
        // Check if email or license number already exists (excluding current customer)
        $stmt = $pdo->prepare("SELECT id FROM customers WHERE (email = ? OR license_number = ?) AND id != ?");
        $stmt->execute([$email, $license_number, $customer_id]);
        if ($stmt->fetch()) {
            $error = 'Email or license number already exists';
        } else {
            $stmt = $pdo->prepare("UPDATE customers SET name = ?, email = ?, phone = ?, address = ?, license_number = ? WHERE id = ?");
            if ($stmt->execute([$name, $email, $phone, $address, $license_number, $customer_id])) {
                $success = 'Customer updated successfully!';
                // Refresh customer data
                $stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
                $stmt->execute([$customer_id]);
                $customer = $stmt->fetch();
            } else {
                $error = 'Failed to update customer. Please try again.';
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
    <title>Edit Customer - Admin Panel</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=2.0">
</head>
<body>
    <header class="admin-header">
        <div class="container">
            <div class="nav">
                <h1 style="margin: 0;">✏️ Edit Customer</h1>
                <div class="admin-nav">
                    <a href="index.php">Dashboard</a>
                    <a href="customers.php">Manage Customers</a>
                    <a href="logout.php">Logout</a>
                </div>
            </div>
        </div>
    </header>
    <main class="main">
        <div class="container">
            <div style="max-width: 600px; margin: 0 auto;">
                <h2 style="text-align: center; margin-bottom: 2rem; color: white;">Edit Customer</h2>
                <?php if($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                <?php if($success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>
                <div class="card">
                    <div class="card-body">
                        <form method="POST">
                            <div class="form-group">
                                <label for="name" class="form-label">Name *</label>
                                <input type="text" id="name" name="name" class="form-control" value="<?php echo htmlspecialchars($customer['name']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="email" class="form-label">Email *</label>
                                <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($customer['email']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="phone" class="form-label">Phone *</label>
                                <input type="text" id="phone" name="phone" class="form-control" value="<?php echo htmlspecialchars($customer['phone']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="address" class="form-label">Address *</label>
                                <textarea id="address" name="address" class="form-control" required><?php echo htmlspecialchars($customer['address']); ?></textarea>
                            </div>
                            <div class="form-group">
                                <label for="license_number" class="form-label">License Number *</label>
                                <input type="text" id="license_number" name="license_number" class="form-control" value="<?php echo htmlspecialchars($customer['license_number']); ?>" required>
                            </div>
                            <div style="display: flex; gap: 1rem;">
                                <button type="submit" class="btn btn-primary">Update Customer</button>
                                <a href="customers.php" class="btn btn-secondary">Cancel</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </main>
</body>
</html> 