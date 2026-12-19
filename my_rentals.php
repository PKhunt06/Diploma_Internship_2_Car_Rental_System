<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['customer_id'])) {
    header('Location: login.php');
    exit();
}

// Fetch user's rentals using prepared statement
$databaseStatement = $pdo->prepare("
    SELECT r.*, c.brand, c.model, c.year, c.license_plate, d.name as driver_name
    FROM rentals r
    JOIN cars c ON r.car_id = c.id
    LEFT JOIN drivers d ON r.driver_id = d.id
    WHERE r.customer_id = ?
    ORDER BY r.created_at DESC
");
$databaseStatement->execute([$_SESSION['customer_id']]);
$userRentalsList = $databaseStatement->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Rentals - Car Rental System</title>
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

    <main class="main">
        <div class="container">
            <h2 style="text-align: center; margin-bottom: 2rem; color: white;">My Rentals</h2>
            
            <!-- Filter and Search Section -->
            <div class="search-filter-section" style="background: rgba(255,255,255,0.1); padding: 2rem; border-radius: 12px; margin-bottom: 2rem; backdrop-filter: blur(10px);">
                <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1rem;">
                    <div class="form-group">
                        <label for="search-rentals" class="form-label" style="color: white;">Search Rentals</label>
                        <input type="text" id="search-rentals" class="form-control" placeholder="Search by car brand, model, or rental ID...">
                    </div>
                    <div class="form-group">
                        <label for="filter-status" class="form-label" style="color: white;">Filter by Status</label>
                        <select id="filter-status" class="form-control">
                            <option value="">All Status</option>
                            <option value="active">Active</option>
                            <option value="completed">Completed</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="sort-rentals" class="form-label" style="color: white;">Sort By</label>
                        <select id="sort-rentals" class="form-control">
                            <option value="newest">Newest First</option>
                            <option value="oldest">Oldest First</option>
                            <option value="price-high">Price: High to Low</option>
                            <option value="price-low">Price: Low to High</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <div id="rentals-container">
                <?php if(empty($userRentalsList)): ?>
                    <div class="alert alert-warning" style="text-align: center; color: white;">
                        <h3>No rentals found</h3>
                        <p>You haven't rented any cars yet. <a href="index.php" style="color: #667eea;">Browse available cars</a></p>
                    </div>
                <?php else: ?>
                    <div class="grid" id="rentals-grid">
                        <?php foreach($userRentalsList as $currentRental): ?>
                            <div class="card rental-card" 
                                 data-brand="<?php echo htmlspecialchars($currentRental['brand']); ?>"
                                 data-model="<?php echo htmlspecialchars($currentRental['model']); ?>"
                                 data-rental-id="<?php echo $currentRental['id']; ?>"
                                 data-status="<?php echo $currentRental['status']; ?>"
                                 data-price="<?php echo $currentRental['total_amount']; ?>"
                                 data-created="<?php echo strtotime($currentRental['created_at']); ?>">
                                <div class="card-body">
                                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1rem;">
                                        <h3 class="card-title"><?php echo htmlspecialchars($currentRental['brand'] . ' ' . $currentRental['model']); ?></h3>
                                        <span class="badge badge-<?php echo $currentRental['status'] == 'active' ? 'available' : ($currentRental['status'] == 'completed' ? 'success' : 'danger'); ?>">
                                            <?php echo ucfirst($currentRental['status']); ?>
                                        </span>
                                    </div>
                                    <p class="card-text">
                                        <strong>Rental ID:</strong> #<?php echo $currentRental['id']; ?><br>
                                        <strong>Year:</strong> <?php echo htmlspecialchars($currentRental['year']); ?><br>
                                        <strong>License:</strong> <?php echo htmlspecialchars($currentRental['license_plate']); ?><br>
                                        <strong>Start Date:</strong> <?php echo date('M d, Y', strtotime($currentRental['start_date'])); ?><br>
                                        <strong>End Date:</strong> <?php echo date('M d, Y', strtotime($currentRental['end_date'])); ?><br>
                                        <?php if($currentRental['driver_name']): ?>
                                            <strong>Driver:</strong> <?php echo htmlspecialchars($currentRental['driver_name']); ?><br>
                                        <?php endif; ?>
                                    </p>
                                    <?php
                                    // Calculate GST and total for display
                                    $gstRate = 0.10;
                                    $gstAmount = $currentRental['total_amount'] * $gstRate;
                                    $totalWithGST = $currentRental['total_amount'] + $gstAmount;
                                    ?>
                                    <div class="card-price" style="color: #f59e42; font-size: 1.3em; font-weight: bold; margin-bottom: 0.5em;">
                                        $<?php echo number_format($totalWithGST, 2); ?>
                                    </div>
                                    
                                    <div class="rental-actions" style="margin-top: 1rem;">
                                        <?php if($currentRental['status'] == 'active'): ?>
                                            <a href="invoice.php?id=<?php echo $currentRental['id']; ?>" class="btn btn-primary view-invoice-btn">View Invoice</a>
                                            <button class="btn btn-outline cancel-rental-btn" data-rental-id="<?php echo $currentRental['id']; ?>" style="margin-left: 0.5rem;">Cancel Rental</button>
                                        <?php elseif($currentRental['status'] == 'completed'): ?>
                                            <a href="invoice.php?id=<?php echo $currentRental['id']; ?>" class="btn btn-success view-invoice-btn">View Invoice</a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Loading indicator -->
            <div id="loading-rentals" class="loading" style="display: none; text-align: center; color: white; padding: 2rem;">
                <div class="spinner"></div>
                <p>Loading rentals...</p>
            </div>
        </div>
    </main>

    <!-- Custom JavaScript with jQuery -->
    <script>
        $(document).ready(function() {
            // Rental search and filter functionality
            function filterRentals() {
                const searchTerm = $('#search-rentals').val().toLowerCase();
                const selectedStatus = $('#filter-status').val();
                const selectedSort = $('#sort-rentals').val();
                
                let visibleRentals = $('.rental-card').filter(function() {
                    const $card = $(this);
                    const brand = $card.data('brand').toLowerCase();
                    const model = $card.data('model').toLowerCase();
                    const rentalId = $card.data('rental-id').toString();
                    const status = $card.data('status');
                    
                    // Search filter
                    const matchesSearch = brand.includes(searchTerm) || 
                                        model.includes(searchTerm) || 
                                        rentalId.includes(searchTerm);
                    
                    // Status filter
                    const matchesStatus = !selectedStatus || status === selectedStatus;
                    
                    return matchesSearch && matchesStatus;
                });
                
                // Hide all cards first
                $('.rental-card').hide();
                
                // Show filtered cards with animation
                visibleRentals.each(function(index) {
                    $(this).delay(index * 100).fadeIn(300);
                });
                
                // Sort functionality
                if (selectedSort !== 'newest') {
                    const $grid = $('#rentals-grid');
                    const $cards = visibleRentals.toArray();
                    
                    $cards.sort(function(a, b) {
                        const $a = $(a);
                        const $b = $(b);
                        
                        switch(selectedSort) {
                            case 'oldest':
                                return $a.data('created') - $b.data('created');
                            case 'price-high':
                                return parseFloat($b.data('price')) - parseFloat($a.data('price'));
                            case 'price-low':
                                return parseFloat($a.data('price')) - parseFloat($b.data('price'));
                            default:
                                return $b.data('created') - $a.data('created');
                        }
                    });
                    
                    $grid.empty();
                    $cards.forEach(function(card) {
                        $grid.append(card);
                    });
                }
                
                // Show no results message if needed
                if (visibleRentals.length === 0) {
                    if ($('#no-rentals-results').length === 0) {
                        $('#rentals-container').append('<div id="no-rentals-results" class="alert alert-warning" style="text-align: center; color: white;"><h3>No rentals match your criteria</h3><p>Try adjusting your search or filters.</p></div>');
                    }
                } else {
                    $('#no-rentals-results').remove();
                }
            }
            
            // Event listeners for search and filter
            $('#search-rentals, #filter-status, #sort-rentals').on('change keyup', function() {
                filterRentals();
            });
            
            // Cancel rental functionality
            $('.cancel-rental-btn').on('click', function() {
                const rentalId = $(this).data('rental-id');
                const $btn = $(this);
                const originalText = $btn.text();
                
                if (confirm('Are you sure you want to cancel this rental? This action cannot be undone.')) {
                    $btn.text('Cancelling...').prop('disabled', true);
                    
                    $.ajax({
                        url: 'ajax/cancel_rental.php',
                        method: 'POST',
                        data: { rental_id: rentalId },
                        dataType: 'json',
                        success: function(response) {
                            if (response.success) {
                                // Show success message
                                $('<div class="alert alert-success" style="margin-bottom: 1rem;">Rental cancelled successfully!</div>')
                                    .insertBefore('#rentals-container')
                                    .delay(3000)
                                    .fadeOut();
                                
                                // Refresh the page to update the rental status
                                setTimeout(function() {
                                    location.reload();
                                }, 2000);
                            } else {
                                alert('Error: ' + response.message);
                                $btn.text(originalText).prop('disabled', false);
                            }
                        },
                        error: function() {
                            alert('An error occurred. Please try again.');
                            $btn.text(originalText).prop('disabled', false);
                        }
                    });
                }
            });
            
            // Add loading animation to invoice buttons
            $('.view-invoice-btn').on('click', function() {
                const $btn = $(this);
                const originalText = $btn.text();
                $btn.text('Loading...').prop('disabled', true);
                
                // Re-enable after a short delay (in case of navigation)
                setTimeout(function() {
                    $btn.text(originalText).prop('disabled', false);
                }, 2000);
            });
            
            // Add hover effects to rental cards
            $('.rental-card').on('mouseenter', function() {
                $(this).css('transform', 'translateY(-5px)');
            }).on('mouseleave', function() {
                $(this).css('transform', 'translateY(0)');
            });
            
            // Add tooltips for rental cards
            $('.rental-card').on('mouseenter', function() {
                const $card = $(this);
                const brand = $card.data('brand');
                const model = $card.data('model');
                const status = $card.data('status');
                const price = parseFloat($card.data('price'));
                
                $card.attr('title', `${brand} ${model} - ${status} - $${price.toFixed(2)}`);
            });
            
            // Add animation to status badges
            $('.badge').on('mouseenter', function() {
                $(this).css('transform', 'scale(1.1)');
            }).on('mouseleave', function() {
                $(this).css('transform', 'scale(1)');
            });
            
            // Add smooth transitions
            $('.card').css('transition', 'all 0.3s ease');
            $('.badge').css('transition', 'all 0.2s ease');
        });
    </script>
    
    <style>
        .rental-card {
            transition: all 0.3s ease;
        }
        
        .badge {
            transition: all 0.2s ease;
        }
        
        .rental-actions {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }
        
        .btn-outline {
            background: transparent;
            border: 2px solid var(--gray-400);
            color: var(--gray-700);
        }
        
        .btn-outline:hover {
            background: var(--gray-100);
            border-color: var(--gray-500);
        }
        
        .search-filter-section {
            transition: all 0.3s ease;
        }
        
        .search-filter-section:hover {
            background: rgba(255,255,255,0.15) !important;
        }
    </style>
</body>
</html> 