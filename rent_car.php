<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['customer_id'])) {
    header('Location: login.php');
    exit();
}

// Validate car_id from GET
$selectedCarId = isset($_GET['car_id']) && is_numeric($_GET['car_id']) ? intval($_GET['car_id']) : 0;
if ($selectedCarId <= 0) {
    // Invalid car ID
    header('Location: index.php?error=invalid_car');
    exit();
}

$errorMessage = '';
$successMessage = '';

// Fetch car details
$databaseStatement = $pdo->prepare("SELECT * FROM cars WHERE id = ? AND status = 'available'");
$databaseStatement->execute([$selectedCarId]);
$selectedCar = $databaseStatement->fetch();

if (!$selectedCar) {
    header('Location: index.php');
    exit();
}

// Fetch available drivers
$databaseStatement = $pdo->query("SELECT * FROM drivers WHERE status = 'available' ORDER BY name");
$availableDrivers = $databaseStatement->fetchAll();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $rentalStartDate = $_POST['start_date'] ?? '';
    $rentalEndDate = $_POST['end_date'] ?? '';
    $selectedDriverId = $_POST['driver_id'] ?? null;
    
    // Convert empty string to null for driver_id
    if ($selectedDriverId === '') {
        $selectedDriverId = null;
    }
    
    if (empty($rentalStartDate) || empty($rentalEndDate)) {
        $errorMessage = 'Please select both start and end dates';
    } elseif ($rentalStartDate >= $rentalEndDate) {
        $errorMessage = 'End date must be after start date';
    } elseif ($rentalStartDate < date('Y-m-d')) {
        $errorMessage = 'Start date cannot be in the past';
    } else {
        $startDateTime = new DateTime($rentalStartDate);
        $endDateTime = new DateTime($rentalEndDate);
        $rentalDays = $endDateTime->diff($startDateTime)->days;
        $carRentalCost = $rentalDays * $selectedCar['price_per_day'];
        
        // Add driver cost if selected
        $driverRentalCost = 0;
        if ($selectedDriverId) {
            // First check if driver exists
            $databaseStatement = $pdo->prepare("SELECT * FROM drivers WHERE id = ?");
            $databaseStatement->execute([$selectedDriverId]);
            $selectedDriver = $databaseStatement->fetch();
            
            if (!$selectedDriver) {
                $errorMessage = 'Selected driver does not exist';
            } elseif ($selectedDriver['status'] !== 'available') {
                $errorMessage = 'Selected driver is not available';
            } else {
                // Use actual driver daily rate from database, default to 30 if not set
                $driverRate = isset($selectedDriver['daily_rate']) ? $selectedDriver['daily_rate'] : 30;
                $driverRentalCost = $rentalDays * $driverRate;
                $carRentalCost += $driverRentalCost;
            }
        }
        
        if (!$errorMessage) {
            // Check if car is still available
            $databaseStatement = $pdo->prepare("SELECT status FROM cars WHERE id = ?");
            $databaseStatement->execute([$selectedCarId]);
            $currentCarStatus = $databaseStatement->fetchColumn();
            
            if ($currentCarStatus !== 'available') {
                $errorMessage = 'This car is no longer available';
            } else {
                if (!$errorMessage) {
                    // Create rental
                    $databaseStatement = $pdo->prepare("INSERT INTO rentals (customer_id, car_id, driver_id, start_date, end_date, price_per_day, total_amount) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    
                    if ($databaseStatement->execute([$_SESSION['customer_id'], $selectedCarId, $selectedDriverId, $rentalStartDate, $rentalEndDate, $selectedCar['price_per_day'], $carRentalCost])) {
                        // Update car status
                        $databaseStatement = $pdo->prepare("UPDATE cars SET status = 'rented' WHERE id = ?");
                        $databaseStatement->execute([$selectedCarId]);
                        
                        // Update driver status if assigned
                        if ($selectedDriverId) {
                            $databaseStatement = $pdo->prepare("UPDATE drivers SET status = 'assigned' WHERE id = ?");
                            $databaseStatement->execute([$selectedDriverId]);
                        }
                        
                        $successMessage = 'Car rented successfully! Total cost: $' . number_format($carRentalCost, 2);
                        if ($driverRentalCost > 0) {
                            $successMessage .= ' (includes driver cost: $' . number_format($driverRentalCost, 2) . ')';
                        }
                    } else {
                        $errorMessage = 'Failed to create rental. Please try again.';
                    }
                }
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
    <title>Rent Car - Car Rental System</title>
    <link rel="stylesheet" href="assets/css/style.css?v=2.0">
    <!-- jQuery CDN -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
</head>
<body>
    <header class="header">
        <nav class="nav container">
            <a href="index.php" class="logo">🚗 CarRental</a>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="my_rentals.php">My Rentals</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </nav>
    </header>

    <!-- Theme Toggle Button -->
    <button class="theme-toggle" id="theme-toggle" title="Toggle Dark/Light Mode">
        🌙
    </button>

    <main class="main">
        <div class="container">
            <div style="max-width: 800px; margin: 0 auto;">
                <h2 style="text-align: center; margin-bottom: 2rem; color: white;">Rent Car</h2>
                
                <div id="alert-container">
                <?php if($errorMessage): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($errorMessage); ?></div>
                <?php endif; ?>
                
                <?php if($successMessage): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($successMessage); ?></div>
                <?php endif; ?>
                </div>
                
                <div class="grid" style="grid-template-columns: 1fr 1fr; gap: 2rem;">
                    <!-- Car Details -->
                    <div class="card">
                        <?php if($selectedCar['image']): ?>
                            <img src="uploads/<?php echo htmlspecialchars($selectedCar['image']); ?>" alt="<?php echo htmlspecialchars($selectedCar['brand'] . ' ' . $selectedCar['model']); ?>" class="card-img">
                        <?php else: ?>
                            <div class="car-image">
                                🚗 <?php echo htmlspecialchars($selectedCar['brand'] . ' ' . $selectedCar['model']); ?>
                            </div>
                        <?php endif; ?>
                        
                        <div class="card-body">
                            <h3 class="card-title"><?php echo htmlspecialchars($selectedCar['brand'] . ' ' . $selectedCar['model']); ?></h3>
                            <p class="card-text">
                                <strong>Year:</strong> <?php echo htmlspecialchars($selectedCar['year']); ?><br>
                                <strong>License:</strong> <?php echo htmlspecialchars($selectedCar['license_plate']); ?>
                            </p>
                            <?php if (!empty($selectedCar['features'])): ?>
                                <div class="car-features-block">
                                    <div class="features-title"><span class="car-icon">🚗</span><strong>Features:</strong></div>
                                    <ul class="car-features">
                                        <?php foreach (explode(',', $selectedCar['features']) as $feature): ?>
                                            <li><?php echo htmlspecialchars(trim($feature)); ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>
                            <div class="card-price">$<?php echo number_format($selectedCar['price_per_day'], 2); ?> / day</div>
                        </div>
                    </div>
                    
                    <!-- Rental Form -->
                    <div class="card">
                        <div class="card-body">
                            <h3 style="margin-bottom: 1.5rem;">Rental Details</h3>
                            
                            <form method="POST" id="rental-form">
                                <input type="hidden" name="car_id" value="<?php echo $selectedCar['id']; ?>">
                                <div class="form-group">
                                    <label for="start_date" class="form-label">Start Date</label>
                                    <input type="date" id="start_date" name="start_date" class="form-control" min="<?php echo date('Y-m-d'); ?>" required>
                                    <small class="form-text text-muted">Select your rental start date</small>
                                </div>
                                
                                <div class="form-group">
                                    <label for="end_date" class="form-label">End Date</label>
                                    <input type="date" id="end_date" name="end_date" class="form-control" min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" required>
                                    <small class="form-text text-muted">Select your rental end date</small>
                                </div>
                                
                                <div class="rental-summary" style="background: #f8f9fa; padding: 1.5rem; border-radius: 8px; margin-bottom: 1.5rem; border-left: 4px solid var(--primary-color);">
                                    <h4 style="margin-bottom: 1rem; color: var(--gray-800);">Rental Summary</h4>
                                    <div class="summary-item" style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                                        <span>Daily Rate:</span>
                                        <span>$<span id="daily-rate"><?php echo number_format($selectedCar['price_per_day'], 2); ?></span></span>
                                    </div>
                                    <div class="summary-item" style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                                        <span>Rental Days:</span>
                                        <span><span id="rental-days">0</span> days</span>
                                    </div>
                                    <div class="summary-item" style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                                        <span>Car Cost:</span>
                                        <span>$<span id="car-cost">0.00</span></span>
                                    </div>
                                    <div class="summary-item" style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                                        <span>Driver Cost:</span>
                                        <span>$<span id="driver-cost">0.00</span></span>
                                    </div>
                                    <hr style="margin: 1rem 0; border-color: var(--gray-300);">
                                    <div class="summary-item" style="display: flex; justify-content: space-between; font-weight: bold; font-size: 1.1rem;">
                                        <span>Total Cost:</span>
                                        <span>$<span id="total-cost">0.00</span></span>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label for="driver_id">Driver (Optional)</label>
                                    <select id="driver_id" name="driver_id" class="form-control">
                                        <option value="">No driver needed</option>
                                        <?php foreach ($availableDrivers as $currentDriver): ?>
                                            <option value="<?php echo $currentDriver['id']; ?>" data-rate="<?php echo $currentDriver['daily_rate']; ?>">
                                                <?php echo htmlspecialchars($currentDriver['name']); ?> - $<?php echo number_format($currentDriver['daily_rate'], 2); ?>/day
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <small class="form-text text-muted">Select a driver if you need one. Additional cost will be added to your total.</small>
                                </div>
                                
                                <button type="submit" class="btn btn-primary" style="width: 100%;" id="submit-btn">Confirm Rental</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Enhanced JavaScript with jQuery -->
    <script>
        $(document).ready(function() {
            const carDailyRate = <?php echo $selectedCar['price_per_day']; ?>;
            let currentDriverRate = 0;
            
            // Real-time price calculation
        function calculateTotal() {
                const startDate = new Date($('#start_date').val());
                const endDate = new Date($('#end_date').val());
            
            if (startDate && endDate && startDate < endDate) {
                const days = Math.ceil((endDate - startDate) / (1000 * 60 * 60 * 24));
                    const carCost = days * carDailyRate;
                    const driverCost = days * currentDriverRate;
                    const totalCost = carCost + driverCost;
                    
                    // Update summary
                    $('#rental-days').text(days);
                    $('#car-cost').text(carCost.toFixed(2));
                    $('#driver-cost').text(driverCost.toFixed(2));
                    $('#total-cost').text(totalCost.toFixed(2));
                    
                    return { days, carCost, driverCost, totalCost };
                } else {
                    // Reset values if dates are invalid
                    $('#rental-days').text('0');
                    $('#car-cost').text('0.00');
                    $('#driver-cost').text('0.00');
                    $('#total-cost').text('0.00');
                    return null;
                }
            }
            
            // Date validation
            function validateDates() {
                const startDate = new Date($('#start_date').val());
                const endDate = new Date($('#end_date').val());
                const today = new Date();
                today.setHours(0, 0, 0, 0);
                
                let isValid = true;
                let errorMessage = '';
                
                // Clear previous error styling
                $('#start_date, #end_date').removeClass('error');
                $('.date-error').remove();
                
                if ($('#start_date').val() && startDate < today) {
                    $('#start_date').addClass('error');
                    errorMessage = 'Start date cannot be in the past';
                    isValid = false;
                }
                
                if ($('#start_date').val() && $('#end_date').val() && startDate >= endDate) {
                    $('#end_date').addClass('error');
                    errorMessage = 'End date must be after start date';
                    isValid = false;
                }
                
                if (!isValid) {
                    $('#start_date').after('<div class="date-error" style="color: #ef4444; font-size: 0.875rem; margin-top: 0.25rem;">' + errorMessage + '</div>');
                }
                
                return isValid;
            }
            
            // Event listeners
            $('#start_date, #end_date').on('change', function() {
                if (validateDates()) {
                    calculateTotal();
                }
            });
            
            $('#driver_id').on('change', function() {
                const selectedOption = $(this).find('option:selected');
                if (selectedOption.val()) {
                    currentDriverRate = parseFloat(selectedOption.data('rate'));
                } else {
                    currentDriverRate = 0;
                }
                calculateTotal();
            });
            
            // Form submission with AJAX
            $('#rental-form').on('submit', function(e) {
                if (window.jQuery) {
                    e.preventDefault();
                    // Validate form
                    if (!validateDates()) {
                        return;
                    }
                    
                    const formData = $(this).serialize();
                    const $submitBtn = $('#submit-btn');
                    const originalText = $submitBtn.text();
                    
                    // Show loading state
                    $submitBtn.text('Processing...').prop('disabled', true);
                    
                    // Submit via AJAX
                    $.ajax({
                        url: 'ajax/process_rental.php',
                        method: 'POST',
                        data: formData,
                        dataType: 'json',
                        success: function(response) {
                            if (response.success) {
                                // Show success message
                                $('#alert-container').html('<div class="alert alert-success">' + response.message + '</div>');
                                
                                // Redirect to invoice page if rental ID is provided
                                if (response.rental_id) {
                                    setTimeout(function() {
                                        window.location.href = 'invoice.php?rental_id=' + response.rental_id;
                                    }, 2000);
                                }
                            } else {
                                // Show error message
                                $('#alert-container').html('<div class="alert alert-danger">' + response.message + '</div>');
                            }
                        },
                        error: function() {
                            $('#alert-container').html('<div class="alert alert-danger">An error occurred. Please try again.</div>');
                        },
                        complete: function() {
                            $submitBtn.text(originalText).prop('disabled', false);
                        }
                    });
                }
            });
            
            // Auto-set minimum end date when start date is selected
            $('#start_date').on('change', function() {
                const startDate = new Date($(this).val());
                const minEndDate = new Date(startDate);
                minEndDate.setDate(minEndDate.getDate() + 1);
                
                $('#end_date').attr('min', minEndDate.toISOString().split('T')[0]);
                
                // If end date is before new minimum, clear it
                const currentEndDate = new Date($('#end_date').val());
                if (currentEndDate <= startDate) {
                    $('#end_date').val('');
                }
            });
            
            // Add visual feedback for form interactions
            $('.form-control').on('focus', function() {
                $(this).parent().addClass('focused');
            }).on('blur', function() {
                $(this).parent().removeClass('focused');
            });
            
            // Add animation to rental summary
            $('.rental-summary').on('mouseenter', function() {
                $(this).css('transform', 'scale(1.02)');
            }).on('mouseleave', function() {
                $(this).css('transform', 'scale(1)');
            });
            
            // Add smooth transitions
            $('.card').on('mouseenter', function() {
                $(this).css('transform', 'translateY(-5px)');
            }).on('mouseleave', function() {
                $(this).css('transform', 'translateY(0)');
            });
            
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
            initThemeToggle();
        });
    </script>
    
    <style>
        .error {
            border-color: #ef4444 !important;
            box-shadow: 0 0 0 2px rgba(239, 68, 68, 0.2) !important;
        }
        
        .focused .form-label {
            color: var(--primary-color);
        }
        
        .rental-summary {
            transition: all 0.3s ease;
        }
        
        .card {
            transition: all 0.3s ease;
        }
        
        .summary-item {
            transition: all 0.2s ease;
        }
        
        .summary-item:hover {
            background: rgba(37, 99, 235, 0.05);
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            margin: 0 -0.5rem;
        }
    </style>
</body>
</html> 