<?php
session_start();
require_once '../config/database.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

// Handle car deletion
if (isset($_GET['delete'])) {
    $car_id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM cars WHERE id = ?");
    $stmt->execute([$car_id]);
    header('Location: cars.php');
    exit();
}

// Handle status update
if (isset($_GET['status']) && isset($_GET['id'])) {
    $car_id = $_GET['id'];
    $status = $_GET['status'];
    $stmt = $pdo->prepare("UPDATE cars SET status = ? WHERE id = ?");
    $stmt->execute([$status, $car_id]);
    header('Location: cars.php');
    exit();
}

// Handle car filtering
$filter_brand = $_GET['brand'] ?? '';
$filter_model = $_GET['model'] ?? '';

// Get unique brands for dropdown
$brandsStmt = $pdo->query("SELECT DISTINCT brand FROM cars ORDER BY brand ASC");
$brands = $brandsStmt->fetchAll(PDO::FETCH_COLUMN);

// Build filter query
$where = [];
$params = [];
if ($filter_brand !== '') {
    $where[] = 'brand = ?';
    $params[] = $filter_brand;
}
if ($filter_model !== '') {
    $where[] = 'model LIKE ?';
    $params[] = "%$filter_model%";
}

$sql = "SELECT * FROM cars";
if ($where) {
    $sql .= " WHERE " . implode(' AND ', $where);
}
$sql .= " ORDER BY created_at DESC";
$databaseStatement = $pdo->prepare($sql);
$databaseStatement->execute($params);
$allCars = $databaseStatement->fetchAll();

$features = isset($_POST['features']) ? implode(',', $_POST['features']) : '';

try {
    // Total cars
    $totalCars = $pdo->query("SELECT COUNT(*) FROM cars")->fetchColumn();
    // Available cars
    $availableCars = $pdo->query("SELECT COUNT(*) FROM cars WHERE status = 'available'")->fetchColumn();
    // Rented cars
    $rentedCars = $pdo->query("SELECT COUNT(*) FROM cars WHERE status = 'rented'")->fetchColumn();
    // Total customers
    $totalCustomers = $pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();
    // Total rentals
    $totalRentals = $pdo->query("SELECT COUNT(*) FROM rentals")->fetchColumn();
    // Active rentals
    $activeRentals = $pdo->query("SELECT COUNT(*) FROM rentals WHERE status = 'active'")->fetchColumn();
    // Total revenue
    $totalRevenue = $pdo->query("SELECT SUM(total_amount) FROM rentals WHERE status = 'completed'")->fetchColumn();
} catch (Exception $e) {
    $error = "Error fetching data: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Cars - Admin Panel</title>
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
                    <a href="logout.php" class="btn btn-outline-light">Logout</a>
                </div>
            </nav>
        </div>
    </header>

    <main class="main">
        <div class="container">
            <div class="admin-content">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                    <h1 style="color: #333;">Manage Cars</h1>
                    <a href="add_car.php" class="btn btn-primary">Add New Car</a>
                </div>
                
                <div style="margin-bottom: 1.5rem;">
                    <form method="GET" style="display: flex; gap: 1rem; align-items: flex-end; flex-wrap: wrap;">
                        <div>
                            <label for="brand" style="font-weight: 500;">Company (Brand):</label><br>
                            <select name="brand" id="brand" class="form-control">
                                <option value="">All</option>
                                <?php foreach ($brands as $brand): ?>
                                    <option value="<?php echo htmlspecialchars($brand); ?>" <?php if ($filter_brand === $brand) echo 'selected'; ?>><?php echo htmlspecialchars($brand); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label for="model" style="font-weight: 500;">Car Name (Model):</label><br>
                            <input type="text" name="model" id="model" class="form-control" value="<?php echo htmlspecialchars($filter_model); ?>" placeholder="Search by model...">
                        </div>
                        <div style="display: flex; gap: 0.5rem; align-items: flex-end;">
                            <button type="submit" class="btn btn-primary" style="min-width: 100px; height: 40px; font-size: 1rem;">Filter</button>
                            <a href="cars.php" class="btn btn-secondary" style="min-width: 100px; height: 40px; font-size: 1rem; display: inline-flex; align-items: center; justify-content: center;">Reset</a>
                        </div>
                    </form>
                </div>

                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Image</th>
                                <th>Brand</th>
                                <th>Model</th>
                                <th>Year</th>
                                <th>Price/Day</th>
                                <th>Status</th>
                                <th>Features</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="car-table-body">
                            <?php foreach($allCars as $carData): ?>
                            <tr>
                                <td>
                                    <?php if($carData['image']): ?>
                                        <img src="../uploads/<?php echo htmlspecialchars($carData['image']); ?>" 
                                             alt="<?php echo htmlspecialchars($carData['brand'] . ' ' . $carData['model']); ?>" 
                                             style="width: 60px; height: 40px; object-fit: cover; border-radius: 5px;">
                                    <?php else: ?>
                                        <div style="width: 60px; height: 40px; background: #f0f0f0; border-radius: 5px; display: flex; align-items: center; justify-content: center; color: #999;">
                                            No Image
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($carData['brand']); ?></td>
                                <td><?php echo htmlspecialchars($carData['model']); ?></td>
                                <td><?php echo htmlspecialchars($carData['year']); ?></td>
                                <td>$<?php echo number_format($carData['price_per_day'], 2); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $carData['status'] == 'available' ? 'success' : 'danger'; ?>">
                                        <?php echo ucfirst($carData['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if (!empty($carData['features'])): ?>
                                        <ul class="car-features">
                                            <?php foreach (explode(',', $carData['features']) as $feature): ?>
                                                <li><?php echo htmlspecialchars($feature); ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div style="display: flex; gap: 0.5rem;">
                                        <a href="edit_car.php?id=<?php echo $carData['id']; ?>" class="btn btn-sm btn-secondary">Edit</a>
                                        <a href="cars.php?delete=<?php echo $carData['id']; ?>" class="btn btn-sm btn-danger" 
                                           onclick="return confirm('Are you sure you want to delete this car?')">Delete</a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
</body>
</html> 