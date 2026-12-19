<?php
session_start();
require_once '../config/database.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

// Get statistics
$databaseStatement = $pdo->query("SELECT COUNT(*) as total_cars FROM cars");
$totalCars = $databaseStatement->fetch()['total_cars'];

$databaseStatement = $pdo->query("SELECT COUNT(*) as total_customers FROM customers");
$totalCustomers = $databaseStatement->fetch()['total_customers'];

$databaseStatement = $pdo->query("SELECT COUNT(*) as total_rentals FROM rentals");
$totalRentals = $databaseStatement->fetch()['total_rentals'];

$databaseStatement = $pdo->query("SELECT COUNT(*) as total_drivers FROM drivers");
$totalDrivers = $databaseStatement->fetch()['total_drivers'];

// Get total revenue from completed rentals
$databaseStatement = $pdo->query("SELECT SUM(total_amount) as total_revenue FROM rentals WHERE status != 'cancelled'");
$totalRevenue = $databaseStatement->fetch()['total_revenue'] ?? 0;

// Get recent rentals
$databaseStatement = $pdo->query("
    SELECT r.*, c.name as customer_name, ca.brand, ca.model 
    FROM rentals r 
    JOIN customers c ON r.customer_id = c.id 
    JOIN cars ca ON r.car_id = ca.id 
    ORDER BY r.created_at DESC 
    LIMIT 5
");
$recentRentals = $databaseStatement->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Car Rental System</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=2.0">
    <!-- jQuery CDN -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <style>
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 1.5rem;
            margin-top: 2rem;
        }
        .quick-action-card {
            background: #fff;
            border-radius: 18px;
            box-shadow: 0 4px 16px rgba(37,99,235,0.10);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 2.2rem 1rem 1.5rem 1rem;
            min-height: 160px;
            transition: box-shadow 0.18s, transform 0.18s;
        }
        .quick-action-card:hover {
            box-shadow: 0 12px 32px rgba(37,99,235,0.18);
            transform: translateY(-4px) scale(1.045);
        }
        .quick-action-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.7rem;
            font-size: 1.13rem;
            font-weight: 700;
            border: none;
            border-radius: 12px;
            background: none;
            color: #2563eb;
            box-shadow: none;
            transition: color 0.18s;
            cursor: pointer;
            outline: none;
            letter-spacing: 0.5px;
            text-decoration: none;
            margin-top: 0.5rem;
            padding: 0;
        }
        .quick-action-btn.secondary {
            color: #374151;
        }
        .quick-action-btn .icon {
            font-size: 2.1em;
            margin-bottom: 0.2em;
        }
        .quick-action-btn:hover {
            color: #1e40af;
        }
        .quick-action-btn.secondary:hover {
            color: #111827;
        }
        @media (max-width: 700px) {
            .quick-actions { grid-template-columns: 1fr; gap: 1rem; }
        }
        .stat-card-link {
            text-decoration: none;
            color: inherit;
            display: block;
            transition: box-shadow 0.18s, transform 0.18s;
        }
        .stat-card-link:hover .stat-card {
            box-shadow: 0 12px 32px rgba(37,99,235,0.18);
            transform: translateY(-4px) scale(1.045);
        }
        .stat-card {
            cursor: pointer;
        }
    </style>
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
                    <span style="color: #fff;">Welcome, <?php echo htmlspecialchars($_SESSION['admin_full_name']); ?></span>
                    <a href="logout.php" class="btn btn-outline-light">Logout</a>
                </div>
            </nav>
        </div>
    </header>

    <!-- Theme Toggle Button -->
    <button class="theme-toggle" id="theme-toggle" title="Toggle Dark/Light Mode">
        🌙
    </button>

    <main class="main">
        <div class="container">
            <div class="admin-dashboard">
                <h1 style="margin-bottom: 2rem; color: #333;">Dashboard Overview</h1>
                
                <!-- Statistics Cards -->
                <div class="stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem; margin-bottom: 3rem;">
                    <a href="cars.php" class="stat-card-link">
                        <div class="stat-card" style="background: white; padding: 2rem; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); text-align: center;">
                            <div style="font-size: 3rem; margin-bottom: 0.5rem;">🚗</div>
                            <h3 style="margin: 0; color: #333;"><?php echo $totalCars; ?></h3>
                            <p style="margin: 0; color: #666;">Total Cars</p>
                        </div>
                    </a>
                    <a href="customers.php" class="stat-card-link">
                        <div class="stat-card" style="background: white; padding: 2rem; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); text-align: center;">
                            <div style="font-size: 3rem; margin-bottom: 0.5rem;">👥</div>
                            <h3 style="margin: 0; color: #333;"><?php echo $totalCustomers; ?></h3>
                            <p style="margin: 0; color: #666;">Total Customers</p>
                        </div>
                    </a>
                    <a href="rentals.php" class="stat-card-link">
                        <div class="stat-card" style="background: white; padding: 2rem; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); text-align: center;">
                            <div style="font-size: 3rem; margin-bottom: 0.5rem;">📋</div>
                            <h3 style="margin: 0; color: #333;"><?php echo $totalRentals; ?></h3>
                            <p style="margin: 0; color: #666;">Total Rentals</p>
                        </div>
                    </a>
                    <a href="drivers.php" class="stat-card-link">
                        <div class="stat-card" style="background: white; padding: 2rem; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); text-align: center;">
                            <div style="font-size: 3rem; margin-bottom: 0.5rem;">👨‍💼</div>
                            <h3 style="margin: 0; color: #333;"><?php echo $totalDrivers; ?></h3>
                            <p style="margin: 0; color: #666;">Total Drivers</p>
                        </div>
                    </a>
                    <a href="#" class="stat-card-link">
                        <div class="stat-card" style="background: white; padding: 2rem; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); text-align: center;">
                            <div style="font-size: 3rem; margin-bottom: 0.5rem; color: #2563eb;">💰</div>
                            <h3 style="margin: 0; color: #333;">$<?php echo number_format($totalRevenue, 2); ?></h3>
                            <p style="margin: 0; color: #666;">Total Revenue</p>
                        </div>
                    </a>
                </div>
                
                <!-- Quick Actions -->
                <h2 style="margin-bottom: 2rem; margin-top: 2rem; color: #333;">Quick Actions</h2>
                <div class="quick-actions">
                    <div class="quick-action-card">
                        <a href="add_car.php" class="quick-action-btn"><span class="icon">🚗</span> Add New Car</a>
                    </div>
                    <div class="quick-action-card">
                        <a href="add_driver.php" class="quick-action-btn"><span class="icon">🧑‍✈️</span> Add New Driver</a>
                    </div>
                    <div class="quick-action-card">
                        <a href="add_admin.php" class="quick-action-btn"><span class="icon">🛡️</span> Add New Admin</a>
                    </div>
                    <div class="quick-action-card">
                        <a href="cars.php" class="quick-action-btn secondary"><span class="icon">🚙</span> Manage Cars</a>
                    </div>
                    <div class="quick-action-card">
                        <a href="customers.php" class="quick-action-btn secondary"><span class="icon">👥</span> View Customers</a>
                    </div>
                    <div class="quick-action-card">
                        <a href="rentals.php" class="quick-action-btn secondary"><span class="icon">📋</span> View Rentals</a>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        // Theme Toggle Functionality
        function initThemeToggle() {
            const themeToggle = $('#theme-toggle');
            const html = $('html');
            
            // Check for saved theme preference or default to light
            const savedTheme = localStorage.getItem('theme') || 'light';
            html.attr('data-theme', savedTheme);
            updateThemeIcon(savedTheme);
            
            themeToggle.on('click', function() {
                const currentTheme = html.attr('data-theme') || 'light';
                const newTheme = currentTheme === 'light' ? 'dark' : 'light';
                
                html.attr('data-theme', newTheme);
                localStorage.setItem('theme', newTheme);
                updateThemeIcon(newTheme);
                
                // Add animation effect
                themeToggle.addClass('pulse');
                setTimeout(() => themeToggle.removeClass('pulse'), 300);
            });
        }
        
        function updateThemeIcon(theme) {
            const icon = theme === 'light' ? '🌙' : '☀️';
            const title = theme === 'light' ? 'Switch to Dark Mode' : 'Switch to Light Mode';
            $('#theme-toggle').html(icon).attr('title', title);
        }
        
        // Initialize theme toggle
        $(document).ready(function() {
            initThemeToggle();
        });
    </script>
</body>
</html> 