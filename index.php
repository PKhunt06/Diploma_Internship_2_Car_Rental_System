<?php
session_start();
require_once 'config/database.php';

// Check if database connection is valid
if (!isset($pdo) || !$pdo) {
    die('<div style="color: red; text-align: center;">Database connection failed. Please try again later.</div>');
}

// Fetch available cars
$databaseStatement = $pdo->query("SELECT * FROM cars WHERE status = 'available' ORDER BY created_at DESC");
$availableCars = $databaseStatement->fetchAll(PDO::FETCH_ASSOC);

// Fetch cars rented by the logged-in customer (completed rentals only)
$customerCars = [];
if (isset($_SESSION['customer_id'])) {
    $stmt = $pdo->prepare("SELECT ca.id, ca.brand, ca.model FROM rentals r JOIN cars ca ON r.car_id = ca.id WHERE r.customer_id = ? AND r.status = 'completed' GROUP BY ca.id, ca.brand, ca.model");
    $stmt->execute([$_SESSION['customer_id']]);
    $customerCars = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title>Car Rental System - Find Your Perfect Ride</title>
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
                <li><a href="#cars">Cars</a></li>
                <?php if(isset($_SESSION['customer_id'])): ?>
                    <li><a href="my_rentals.php">My Rentals</a></li>
                    <li><a href="logout.php">Logout</a></li>
                <?php else: ?>
                    <li><a href="login.php">Login</a></li>
                    <li><a href="register.php">Register</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>

    <!-- Theme Toggle Button -->
    <button class="theme-toggle" id="theme-toggle" title="Toggle Dark/Light Mode">
        🌙
    </button>

    <main class="main">
        <div class="container">
            <section class="hero">
                <h1>Find Your Perfect Ride</h1>
                <p>Choose from our wide selection of quality vehicles for your next adventure</p>
                <a href="#cars" class="btn btn-primary">Browse Cars</a>
            </section>

            <section id="cars">
                <h2 style="color: white; text-align: center; margin-bottom: 2rem; font-size: 2.5rem;">Available Cars</h2>
                
                <!-- Search and Filter Section -->
                <div class="search-filter-section" style="background: rgba(255,255,255,0.1); padding: 2rem; border-radius: 12px; margin-bottom: 2rem; backdrop-filter: blur(10px);">
                    <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1rem;">
                        <div class="form-group">
                            <label for="search-cars" class="form-label" style="color: white;">Search Cars</label>
                            <input type="text" id="search-cars" class="form-control" placeholder="Search by brand, model, or license plate...">
                        </div>
                        <div class="form-group">
                            <label for="filter-brand" class="form-label" style="color: white;">Filter by Brand</label>
                            <select id="filter-brand" class="form-control">
                                <option value="">All Brands</option>
                                <?php
                                $brands = array_unique(array_column($availableCars, 'brand'));
                                foreach($brands as $brand):
                                ?>
                                <option value="<?php echo htmlspecialchars($brand); ?>"><?php echo htmlspecialchars($brand); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="filter-price" class="form-label" style="color: white;">Price Range</label>
                            <select id="filter-price" class="form-control">
                                <option value="">All Prices</option>
                                <option value="0-50">$0 - $50/day</option>
                                <option value="50-100">$50 - $100/day</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="sort-cars" class="form-label" style="color: white;">Sort By</label>
                            <select id="sort-cars" class="form-control">
                                <option value="default">Default</option>
                                <option value="price-low">Price: Low to High</option>
                                <option value="price-high">Price: High to Low</option>
                                <option value="year-new">Year: Newest First</option>
                                <option value="year-old">Year: Oldest First</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <div id="cars-container">
                    <?php if(empty($availableCars)): ?>
                        <div class="alert alert-warning" style="text-align: center; color: white;">
                            <h3>No cars available at the moment</h3>
                            <p>Please check back later for new arrivals.</p>
                        </div>
                    <?php else: ?>
                        <div class="grid" id="cars-grid">
                            <?php $carIndex = 0; foreach($availableCars as $currentCar): ?>
                                <div class="card car-card<?php echo ($carIndex >= 6) ? ' hidden-car' : ''; ?>"
                                     data-brand="<?php echo htmlspecialchars($currentCar['brand']); ?>"
                                     data-model="<?php echo htmlspecialchars($currentCar['model']); ?>"
                                     data-license="<?php echo htmlspecialchars($currentCar['license_plate']); ?>"
                                     data-price="<?php echo $currentCar['price_per_day']; ?>"
                                     data-year="<?php echo $currentCar['year']; ?>">
                                    <?php if($currentCar['image']): ?>
                                        <img src="uploads/<?php echo htmlspecialchars($currentCar['image']); ?>" alt="<?php echo htmlspecialchars($currentCar['brand'] . ' ' . $currentCar['model']); ?>" class="card-img">
                                    <?php else: ?>
                                        <div class="car-image">
                                            🚗 <?php echo htmlspecialchars($currentCar['brand'] . ' ' . $currentCar['model']); ?>
                                        </div>
                                    <?php endif; ?>
                                    <div class="card-body">
                                        <h3 class="card-title"><?php echo htmlspecialchars($currentCar['brand'] . ' ' . $currentCar['model']); ?></h3>
                                        <p class="card-text">
                                            <strong>Year:</strong> <?php echo htmlspecialchars($currentCar['year']); ?><br>
                                            <strong>License:</strong> <?php echo htmlspecialchars($currentCar['license_plate']); ?>
                                        </p>
                                        <?php if (!empty($currentCar['features'])): ?>
                                            <div class="car-features-block">
                                                <div class="features-title"><span class="car-icon">🚗</span><strong>Features:</strong></div>
                                                <ul class="car-features">
                                                    <?php foreach (explode(',', $currentCar['features']) as $feature): ?>
                                                        <li><?php echo htmlspecialchars(trim($feature)); ?></li>
                                                    <?php endforeach; ?>
                                                </ul>
                                            </div>
                                        <?php endif; ?>
                                        <div class="card-price">$<?php echo number_format($currentCar['price_per_day'], 2); ?> / day</div>
                                        <?php if(isset($_SESSION['customer_id'])): ?>
                                            <a href="rent_car.php?car_id=<?php echo $currentCar['id']; ?>" class="btn btn-primary rent-btn">Rent Now</a>
                                        <?php else: ?>
                                            <a href="login.php" class="btn btn-primary">Login to Rent</a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php $carIndex++; endforeach; ?>
                        </div>
                        <?php if(count($availableCars) > 6): ?>
                        <div style="text-align: center; margin-top: 2rem;">
                            <button id="view-more-cars" class="btn btn-primary" style="min-width: 200px;">View More Cars</button>
                        </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
                
                <!-- Loading indicator -->
                <div id="loading-cars" class="loading" style="display: none; text-align: center; color: white; padding: 2rem;">
                    <div class="spinner"></div>
                    <p>Loading cars...</p>
                </div>
            </section>
        </div>
    </main>

    <footer style="background: rgba(0,0,0,0.8); color: white; text-align: center; padding: 2rem 0; margin-top: 3rem;">
        <div class="container">
            <p>&copy; 2025 Car Rental System. All rights reserved.</p>
        </div>
    </footer>

    <!-- Custom JavaScript with jQuery -->
    <script>
        $(document).ready(function() {
            // Car search and filter functionality
            function filterCars() {
                const searchTerm = $('#search-cars').val().toLowerCase();
                const selectedBrand = $('#filter-brand').val();
                const selectedPrice = $('#filter-price').val();
                const selectedSort = $('#sort-cars').val();
                
                let visibleCars = $('.car-card').filter(function() {
                    const $card = $(this);
                    const brand = $card.data('brand').toLowerCase();
                    const model = $card.data('model').toLowerCase();
                    const license = $card.data('license').toLowerCase();
                    const price = parseFloat($card.data('price'));
                    
                    // Search filter
                    const matchesSearch = brand.includes(searchTerm) || 
                                        model.includes(searchTerm) || 
                                        license.includes(searchTerm);
                    
                    // Brand filter
                    const matchesBrand = !selectedBrand || brand === selectedBrand.toLowerCase();
                    
                    // Price filter
                    let matchesPrice = true;
                    if (selectedPrice) {
                        const [min, max] = selectedPrice.split('-').map(p => p === '+' ? Infinity : parseFloat(p));
                        matchesPrice = price >= min && (max === Infinity ? true : price <= max);
                    }
                    
                    return matchesSearch && matchesBrand && matchesPrice;
                });
                
                // Hide all cards first
                $('.car-card').hide().removeClass('hidden-car');
                
                // Show filtered cards with animation
                visibleCars.each(function(index) {
                    if (index < 6) {
                        $(this).fadeIn(300);
                    } else {
                        $(this).addClass('hidden-car').hide();
                    }
                });
                
                // Show or hide the View More Cars button
                if (visibleCars.length > 6) {
                    $('#view-more-cars').show();
                } else {
                    $('#view-more-cars').hide();
                }
                
                // Sort functionality
                if (selectedSort !== 'default') {
                    const $grid = $('#cars-grid');
                    const $cards = visibleCars.toArray();
                    
                    $cards.sort(function(a, b) {
                        const $a = $(a);
                        const $b = $(b);
                        
                        switch(selectedSort) {
                            case 'price-low':
                                return parseFloat($a.data('price')) - parseFloat($b.data('price'));
                            case 'price-high':
                                return parseFloat($b.data('price')) - parseFloat($a.data('price'));
                            case 'year-new':
                                return parseInt($b.data('year')) - parseInt($a.data('year'));
                            case 'year-old':
                                return parseInt($a.data('year')) - parseInt($b.data('year'));
                            default:
                                return 0;
                        }
                    });
                    $grid.empty();
                    $cards.forEach(function(card) {
                        $grid.append(card);
                    });
                }
                
                // Show no results message if needed
                if (visibleCars.length === 0) {
                    if ($('#no-results').length === 0) {
                        $('#cars-container').append('<div id="no-results" class="alert alert-warning" style="text-align: center; color: white;"><h3>No cars match your criteria</h3><p>Try adjusting your search or filters.</p></div>');
                    }
                } else {
                    $('#no-results').remove();
                }
            }
            
            // Event listeners for search and filter
            $('#search-cars, #filter-brand, #filter-price, #sort-cars').on('change keyup', function() {
                filterCars();
            });
            
            // Star rating functionality
            $('.star').on('click', function() {
                const rating = $(this).data('rating');
                $('#rating').val(rating);
                
                // Update star display
                $('.star').each(function(index) {
                    const starIndex = index + 1;
                    if (starIndex <= rating) {
                        $(this).text('★').css('color', '#fbbf24');
                    } else {
                        $(this).text('☆').css('color', '#ccc');
                    }
                });
            });
            
            // Hover effect for stars
            $('.star').on('mouseenter', function() {
                const rating = $(this).data('rating');
                $('.star').each(function(index) {
                    const starIndex = index + 1;
                    if (starIndex <= rating) {
                        $(this).text('★').css('color', '#fbbf24');
                    } else {
                        $(this).text('☆').css('color', '#ccc');
                    }
                });
            }).on('mouseleave', function() {
                const selectedRating = $('#rating').val();
                $('.star').each(function(index) {
                    const starIndex = index + 1;
                    if (starIndex <= selectedRating) {
                        $(this).text('★').css('color', '#fbbf24');
                    } else {
                        $(this).text('☆').css('color', '#ccc');
                    }
                });
            });
            
            // Smooth scrolling for anchor links
            $('a[href^="#"]').on('click', function(e) {
                e.preventDefault();
                const target = $(this.getAttribute('href'));
                if (target.length) {
                    $('html, body').animate({
                        scrollTop: target.offset().top - 80
                    }, 800);
                }
            });
            
            // Add loading animation to rent buttons
            $('.rent-btn').on('click', function() {
                const $btn = $(this);
                const originalText = $btn.text();
                $btn.text('Loading...').prop('disabled', true);
                
                // Re-enable after a short delay (in case of navigation)
                setTimeout(function() {
                    $btn.text(originalText).prop('disabled', false);
                }, 2000);
            });
            
            // Initialize tooltips for car cards
            $('.car-card').on('mouseenter', function() {
                const $card = $(this);
                const price = parseFloat($card.data('price'));
                const brand = $card.data('brand');
                const model = $card.data('model');
                
                $card.attr('title', `${brand} ${model} - $${price.toFixed(2)}/day`);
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

            // View More Cars functionality
            $('#view-more-cars').on('click', function() {
                // Only show more of the currently filtered (visible) cars
                var $hidden = $('.car-card.hidden-car:visible, .car-card.hidden-car').filter(function(){
                    // Only consider those that are not currently shown
                    return $(this).css('display') === 'none';
                });
                $hidden.slice(0, 1000).removeClass('hidden-car').fadeIn(300); // Show all remaining filtered cars
                $(this).hide();
            });
        });
    </script>
</body>
</html> 