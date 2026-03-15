/**
 * Custom JavaScript - MindSpark Courses Platform
 */

$(document).ready(function() {
    
    // ==================== SMOOTH SCROLL ====================
    $('a[href^="#"]').on('click', function(e) {
        const target = $(this.getAttribute('href'));
        if (target.length) {
            e.preventDefault();
            $('html, body').stop().animate({
                scrollTop: target.offset().top - 80
            }, 800);
        }
    });
    
    // ==================== FORM VALIDATION ====================
    
    // Registration form validation
    $('#registerForm').on('submit', function(e) {
        const password = $('#password').val();
        const confirmPassword = $('#confirm_password').val();
        
        if (password.length < 8) {
            e.preventDefault();
            showAlert('Password must be at least 8 characters long', 'danger');
            return false;
        }
        
        if (password !== confirmPassword) {
            e.preventDefault();
            showAlert('Passwords do not match', 'danger');
            return false;
        }
    });
    
    // Login form validation
    $('#loginForm').on('submit', function(e) {
        const email = $('#email').val();
        const password = $('#password').val();
        
        if (!isValidEmail(email)) {
            e.preventDefault();
            showAlert('Please enter a valid email address', 'danger');
            return false;
        }
        
        if (password.length === 0) {
            e.preventDefault();
            showAlert('Please enter your password', 'danger');
            return false;
        }
    });
    
    // ==================== PRICE RANGE SLIDER ====================
    
    const priceRange = $('#priceRange');
    const priceValue = $('#priceValue');
    
    if (priceRange.length) {
        priceRange.on('input', function() {
            priceValue.text('AED ' + $(this).val());
        });
    }
    
    // ==================== COURSE FILTERING ====================
    
    $('#searchInput, #categoryFilter, #levelFilter, #ratingFilter, #sortFilter').on('change', function() {
        $('#filterForm').submit();
    });
    
    // ==================== LOADING STATES ====================
    
    $('form').on('submit', function() {
        const submitBtn = $(this).find('button[type="submit"]');
        const originalText = submitBtn.html();
        
        submitBtn.prop('disabled', true);
        submitBtn.html('<i class="fas fa-spinner fa-spin"></i> Processing...');
        
        // Re-enable after 5 seconds as fallback
        setTimeout(function() {
            submitBtn.prop('disabled', false);
            submitBtn.html(originalText);
        }, 5000);
    });
    
    // ==================== MODAL HANDLING ====================
    
    $('.delete-course').on('click', function(e) {
        e.preventDefault();
        const courseId = $(this).data('id');
        const courseName = $(this).data('name');
        
        if (confirm('Are you sure you want to delete "' + courseName + '"?')) {
            window.location.href = '/mind/admin/courses.php?action=delete&id=' + courseId;
        }
    });
    
    // ==================== STAR RATING DISPLAY ====================
    
    function displayStars(rating) {
        let stars = '';
        const fullStars = Math.floor(rating);
        const halfStar = (rating - fullStars) >= 0.5;
        
        for (let i = 1; i <= 5; i++) {
            if (i <= fullStars) {
                stars += '<i class="fas fa-star text-warning"></i>';
            } else if (i === fullStars + 1 && halfStar) {
                stars += '<i class="fas fa-star-half-alt text-warning"></i>';
            } else {
                stars += '<i class="far fa-star text-warning"></i>';
            }
        }
        
        return stars;
    }
    
    // ==================== FADE IN ANIMATIONS ====================
    
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };
    
    const observer = new IntersectionObserver(function(entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('fade-in-up');
                observer.unobserve(entry.target);
            }
        });
    }, observerOptions);
    
    document.querySelectorAll('.card, .stat-card, .category-card').forEach(el => {
        observer.observe(el);
    });
    
    // ==================== UTILITY FUNCTIONS ====================
    
    function isValidEmail(email) {
        const regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return regex.test(email);
    }
    
    function showAlert(message, type = 'info') {
        const alertHtml = `
            <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `;
        
        // Insert at top of main content
        $('.main-content').prepend(alertHtml);
        
        // Auto-dismiss after 5 seconds
        setTimeout(function() {
            $('.alert').fadeOut(function() {
                $(this).remove();
            });
        }, 5000);
    }
    
    // ==================== NAVBAR SCROLL EFFECT ====================
    
    $(window).on('scroll', function() {
        if ($(window).scrollTop() > 50) {
            $('.navbar').addClass('shadow-sm');
        } else {
            $('.navbar').removeClass('shadow-sm');
        }
    });
    
    // ==================== ENROLLMENT CONFIRMATION ====================
    
    $('#enrollForm').on('submit', function(e) {
        const terms = $('#terms').is(':checked');
        
        if (!terms) {
            e.preventDefault();
            showAlert('Please accept the terms and conditions', 'warning');
            return false;
        }
    });
    
    // ==================== AUTO-HIDE ALERTS ====================
    
    setTimeout(function() {
        $('.alert').fadeOut('slow', function() {
            $(this).remove();
        });
    }, 5000);
    
});
