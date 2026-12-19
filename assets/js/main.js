/**
 * Car Rental System - Main JavaScript File
 * Contains common jQuery and AJAX functionality
 */

$(document).ready(function() {
    
    // Global variables
    let isLoading = false;
    
    // Utility functions
    const utils = {
        // Show loading spinner
        showLoading: function(element) {
            if (element) {
                $(element).addClass('loading');
            }
            isLoading = true;
        },
        
        // Hide loading spinner
        hideLoading: function(element) {
            if (element) {
                $(element).removeClass('loading');
            }
            isLoading = false;
        },
        
        // Show notification
        showNotification: function(message, type = 'info', duration = 3000) {
            const alertClass = type === 'success' ? 'alert-success' : 
                             type === 'error' ? 'alert-danger' : 
                             type === 'warning' ? 'alert-warning' : 'alert-info';
            
            const notification = $(`
                <div class="alert ${alertClass} notification" style="position: fixed; top: 20px; right: 20px; z-index: 9999; min-width: 300px; animation: slideInRight 0.3s ease;">
                    ${message}
                </div>
            `);
            
            $('body').append(notification);
            
            setTimeout(function() {
                notification.fadeOut(300, function() {
                    $(this).remove();
                });
            }, duration);
        },
        
        // Format currency
        formatCurrency: function(amount) {
            return '$' + parseFloat(amount).toFixed(2);
        },
        
        // Validate email
        validateEmail: function(email) {
            const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return re.test(email);
        },
        
        // Debounce function
        debounce: function(func, wait) {
            let timeout;
            return function executedFunction(...args) {
                const later = () => {
                    clearTimeout(timeout);
                    func(...args);
                };
                clearTimeout(timeout);
                timeout = setTimeout(later, wait);
            };
        }
    };
    
    // Form validation
    const formValidator = {
        // Validate required fields
        validateRequired: function(field) {
            const value = $(field).val().trim();
            const isValid = value.length > 0;
            
            if (!isValid) {
                this.showError(field, 'This field is required');
            } else {
                this.clearError(field);
            }
            
            return isValid;
        },
        
        // Validate email
        validateEmail: function(field) {
            const email = $(field).val().trim();
            const isValid = utils.validateEmail(email);
            
            if (!isValid && email.length > 0) {
                this.showError(field, 'Please enter a valid email address');
            } else {
                this.clearError(field);
            }
            
            return isValid;
        },
        
        // Validate password strength
        validatePassword: function(field) {
            const password = $(field).val();
            const minLength = 6;
            const hasUpperCase = /[A-Z]/.test(password);
            const hasLowerCase = /[a-z]/.test(password);
            const hasNumbers = /\d/.test(password);
            
            let isValid = password.length >= minLength;
            let errorMessage = '';
            
            if (!isValid) {
                errorMessage = `Password must be at least ${minLength} characters long`;
            } else if (!hasUpperCase || !hasLowerCase || !hasNumbers) {
                errorMessage = 'Password must contain uppercase, lowercase, and numbers';
                isValid = false;
            }
            
            if (!isValid) {
                this.showError(field, errorMessage);
            } else {
                this.clearError(field);
            }
            
            return isValid;
        },
        
        // Show error message
        showError: function(field, message) {
            $(field).addClass('error');
            if ($(field).next('.field-error').length === 0) {
                $(field).after(`<div class="field-error" style="color: #ef4444; font-size: 0.875rem; margin-top: 0.25rem;">${message}</div>`);
            } else {
                $(field).next('.field-error').text(message);
            }
        },
        
        // Clear error message
        clearError: function(field) {
            $(field).removeClass('error');
            $(field).next('.field-error').remove();
        }
    };
    
    // AJAX helper functions
    const ajaxHelper = {
        // Make AJAX request
        request: function(url, method = 'GET', data = {}, options = {}) {
            const defaultOptions = {
                dataType: 'json',
                beforeSend: function() {
                    if (options.showLoading !== false) {
                        utils.showLoading(options.loadingElement);
                    }
                },
                complete: function() {
                    if (options.showLoading !== false) {
                        utils.hideLoading(options.loadingElement);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('AJAX Error:', error);
                    utils.showNotification('An error occurred. Please try again.', 'error');
                }
            };
            
            const requestOptions = $.extend({}, defaultOptions, options);
            
            return $.ajax({
                url: url,
                method: method,
                data: data,
                ...requestOptions
            });
        },
        
        // POST request
        post: function(url, data = {}, options = {}) {
            return this.request(url, 'POST', data, options);
        },
        
        // GET request
        get: function(url, data = {}, options = {}) {
            return this.request(url, 'GET', data, options);
        }
    };
    
    // Animation helpers
    const animations = {
        // Fade in element
        fadeIn: function(element, duration = 300) {
            $(element).fadeIn(duration);
        },
        
        // Fade out element
        fadeOut: function(element, duration = 300) {
            $(element).fadeOut(duration);
        },
        
        // Slide down element
        slideDown: function(element, duration = 300) {
            $(element).slideDown(duration);
        },
        
        // Slide up element
        slideUp: function(element, duration = 300) {
            $(element).slideUp(duration);
        },
        
        // Add loading animation to button
        addButtonLoading: function(button, text = 'Loading...') {
            const $btn = $(button);
            $btn.data('original-text', $btn.text());
            $btn.text(text).prop('disabled', true);
        },
        
        // Remove loading animation from button
        removeButtonLoading: function(button) {
            const $btn = $(button);
            $btn.text($btn.data('original-text')).prop('disabled', false);
        }
    };
    
    // Common event handlers
    const eventHandlers = {
        // Initialize form validation
        initFormValidation: function() {
            $('.form-control').on('blur', function() {
                const field = $(this);
                const validationType = field.data('validation');
                
                switch (validationType) {
                    case 'email':
                        formValidator.validateEmail(field);
                        break;
                    case 'password':
                        formValidator.validatePassword(field);
                        break;
                    default:
                        if (field.prop('required')) {
                            formValidator.validateRequired(field);
                        }
                }
            });
            
            // Clear errors on input
            $('.form-control').on('input', function() {
                formValidator.clearError($(this));
            });
        },
        
        // Initialize smooth scrolling
        initSmoothScrolling: function() {
            $('a[href^="#"]').on('click', function(e) {
                e.preventDefault();
                const target = $(this.getAttribute('href'));
                if (target.length) {
                    $('html, body').animate({
                        scrollTop: target.offset().top - 80
                    }, 800);
                }
            });
        },
        
        // Initialize tooltips
        initTooltips: function() {
            $('[data-toggle="tooltip"]').tooltip();
        },
        
        // Initialize loading animations
        initLoadingAnimations: function() {
            $('.btn').on('click', function() {
                if (!$(this).hasClass('no-loading')) {
                    animations.addButtonLoading(this);
                    
                    // Auto-remove loading after 5 seconds as fallback
                    setTimeout(() => {
                        animations.removeButtonLoading(this);
                    }, 5000);
                }
            });
        }
    };
    
    // Search and filter functionality
    const searchFilter = {
        // Initialize search functionality
        init: function(container, options = {}) {
            const defaultOptions = {
                searchInput: '#search',
                filterSelect: '#filter',
                sortSelect: '#sort',
                itemSelector: '.item',
                noResultsSelector: '#no-results',
                animationDuration: 300
            };
            
            const config = $.extend({}, defaultOptions, options);
            
            // Search functionality
            $(config.searchInput).on('keyup', utils.debounce(function() {
                searchFilter.performSearch(container, config);
            }, 300));
            
            // Filter functionality
            $(config.filterSelect).on('change', function() {
                searchFilter.performSearch(container, config);
            });
            
            // Sort functionality
            $(config.sortSelect).on('change', function() {
                searchFilter.performSearch(container, config);
            });
        },
        
        // Perform search and filter
        performSearch: function(container, config) {
            const searchTerm = $(config.searchInput).val().toLowerCase();
            const selectedFilter = $(config.filterSelect).val();
            const selectedSort = $(config.sortSelect).val();
            
            let visibleItems = $(config.itemSelector).filter(function() {
                const $item = $(this);
                const searchData = $item.data('search') || '';
                const filterData = $item.data('filter') || '';
                
                const matchesSearch = searchData.toLowerCase().includes(searchTerm);
                const matchesFilter = !selectedFilter || filterData === selectedFilter;
                
                return matchesSearch && matchesFilter;
            });
            
            // Hide all items first
            $(config.itemSelector).hide();
            
            // Show filtered items with animation
            visibleItems.each(function(index) {
                $(this).delay(index * 50).fadeIn(config.animationDuration);
            });
            
            // Show/hide no results message
            if (visibleItems.length === 0) {
                if ($(config.noResultsSelector).length === 0) {
                    $(container).append(`
                        <div id="no-results" class="alert alert-warning" style="text-align: center;">
                            <h3>No results found</h3>
                            <p>Try adjusting your search or filters.</p>
                        </div>
                    `);
                }
            } else {
                $(config.noResultsSelector).remove();
            }
        }
    };
    
    // Initialize common functionality
    function init() {
        eventHandlers.initFormValidation();
        eventHandlers.initSmoothScrolling();
        eventHandlers.initTooltips();
        eventHandlers.initLoadingAnimations();
        
        // Add CSS animations
        addAnimations();
        
        // Initialize search functionality if elements exist
        if ($('#cars-container').length) {
            searchFilter.init('#cars-container', {
                searchInput: '#search-cars',
                filterSelect: '#filter-brand',
                sortSelect: '#sort-cars',
                itemSelector: '.car-card'
            });
        }
        
        if ($('#rentals-container').length) {
            searchFilter.init('#rentals-container', {
                searchInput: '#search-rentals',
                filterSelect: '#filter-status',
                sortSelect: '#sort-rentals',
                itemSelector: '.rental-card'
            });
        }
    }
    
    // Add CSS animations
    function addAnimations() {
        const animationsCSS = `
            <style>
                .notification {
                    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                    border-radius: 8px;
                }
                
                @keyframes slideInRight {
                    from {
                        opacity: 0;
                        transform: translateX(100%);
                    }
                    to {
                        opacity: 1;
                        transform: translateX(0);
                    }
                }
                
                .loading {
                    position: relative;
                    pointer-events: none;
                }
                
                .loading::after {
                    content: '';
                    position: absolute;
                    top: 50%;
                    left: 50%;
                    width: 20px;
                    height: 20px;
                    margin: -10px 0 0 -10px;
                    border: 2px solid #f3f3f3;
                    border-top: 2px solid #3498db;
                    border-radius: 50%;
                    animation: spin 1s linear infinite;
                }
                
                @keyframes spin {
                    0% { transform: rotate(0deg); }
                    100% { transform: rotate(360deg); }
                }
                
                .fade-in {
                    animation: fadeIn 0.5s ease;
                }
                
                @keyframes fadeIn {
                    from { opacity: 0; }
                    to { opacity: 1; }
                }
                
                .slide-up {
                    animation: slideUp 0.3s ease;
                }
                
                @keyframes slideUp {
                    from { transform: translateY(20px); opacity: 0; }
                    to { transform: translateY(0); opacity: 1; }
                }
            </style>
        `;
        
        $('head').append(animationsCSS);
    }
    
    // Make utilities available globally
    window.CarRentalUtils = utils;
    window.CarRentalFormValidator = formValidator;
    window.CarRentalAjax = ajaxHelper;
    window.CarRentalAnimations = animations;
    window.CarRentalSearchFilter = searchFilter;
    
    // Initialize
    init();
    
    // Export for use in other scripts
    return {
        utils,
        formValidator,
        ajaxHelper,
        animations,
        searchFilter
    };
}); 
