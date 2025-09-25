<?php
/**
 * Footer Component
 * 
 * This file contains the footer section of the BookSwap application.
 * It includes navigation links, contact information, and JavaScript libraries.
 * 
 * @package BookSwap
 * @version 1.0
 */

// ============================================================================
// FOOTER STRUCTURE
// ============================================================================

// Close main container and content area for non-admin pages
if (!defined('IN_ADMIN_AREA')): ?>
        </div><!-- End of container -->
    </main>
<?php endif; ?>

<!-- Footer Section -->
<footer class="bg-dark text-white py-5 <?= !defined('IN_ADMIN_AREA') ? 'mt-5' : '' ?>">
    <div class="container">
        <div class="row">
            <!-- About BookSwap Section -->
            <div class="col-lg-4 mb-4 mb-lg-0">
                <h5 class="text-uppercase mb-4">عن BookSwap</h5>
                <p>
                    منصة BookSwap تتيح لمحبي القراءة تبادل الكتب بسهولة مع الآخرين في منطقتهم، 
                    مما يساهم في نشر المعرفة وتقليل تكاليف القراءة.
                </p>
                <!-- Social Media Links -->
                <div class="mt-4">
                    <a href="#" class="text-white me-3" aria-label="Facebook" rel="noopener noreferrer">
                        <i class="fab fa-facebook-f"></i>
                    </a>
                    <a href="#" class="text-white me-3" aria-label="Twitter" rel="noopener noreferrer">
                        <i class="fab fa-twitter"></i>
                    </a>
                    <a href="#" class="text-white me-3" aria-label="Instagram" rel="noopener noreferrer">
                        <i class="fab fa-instagram"></i>
                    </a>
                    <a href="#" class="text-white" aria-label="LinkedIn" rel="noopener noreferrer">
                        <i class="fab fa-linkedin-in"></i>
                    </a>
                </div>
            </div>
            
            <!-- Quick Links Section -->
            <div class="col-md-4 mb-4 mb-md-0">
                <h5 class="text-uppercase mb-4">روابط سريعة</h5>
                <ul class="list-unstyled">
                    <li class="mb-2">
                        <a href="<?= htmlspecialchars(ROOT_URL, ENT_QUOTES, 'UTF-8') ?>/index.php" 
                           class="text-white text-decoration-none">الرئيسية</a>
                    </li>
                    <li class="mb-2">
                        <a href="<?= htmlspecialchars(ROOT_URL, ENT_QUOTES, 'UTF-8') ?>/books.php" 
                           class="text-white text-decoration-none">الكتب المتاحة</a>
                    </li>
                    <?php if (is_logged_in()): ?>
                        <li class="mb-2">
                            <a href="<?= htmlspecialchars(ROOT_URL, ENT_QUOTES, 'UTF-8') ?>/add_book.php" 
                               class="text-white text-decoration-none">إضافة كتاب</a>
                        </li>
                        <li class="mb-2">
                            <a href="<?= htmlspecialchars(ROOT_URL, ENT_QUOTES, 'UTF-8') ?>/profile.php" 
                               class="text-white text-decoration-none">الملف الشخصي</a>
                        </li>
                    <?php else: ?>
                        <li class="mb-2">
                            <a href="<?= htmlspecialchars(ROOT_URL, ENT_QUOTES, 'UTF-8') ?>/login.php" 
                               class="text-white text-decoration-none">تسجيل الدخول</a>
                        </li>
                        <li class="mb-2">
                            <a href="<?= htmlspecialchars(ROOT_URL, ENT_QUOTES, 'UTF-8') ?>/register.php" 
                               class="text-white text-decoration-none">إنشاء حساب</a>
                        </li>
                    <?php endif; ?>
                    <li class="mb-2">
                        <a href="<?= htmlspecialchars(ROOT_URL, ENT_QUOTES, 'UTF-8') ?>/about.php" 
                           class="text-white text-decoration-none">من نحن</a>
                    </li>
                    <li class="mb-2">
                        <a href="<?= htmlspecialchars(ROOT_URL, ENT_QUOTES, 'UTF-8') ?>/contact.php" 
                           class="text-white text-decoration-none">اتصل بنا</a>
                    </li>
                </ul>
            </div>
            
            <!-- Contact Information Section -->
            <div class="col-md-4">
                <h5 class="text-uppercase mb-4">اتصل بنا</h5>
                <ul class="list-unstyled">
                    <li class="mb-2">
                        <i class="fas fa-map-marker-alt me-2"></i> الخرطوم، السودان
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-phone-alt me-2"></i> +249 123 456 789
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-envelope me-2"></i> 
                        <a href="mailto:info@bookswap.sd" class="text-white text-decoration-none">
                            info@bookswap.sd
                        </a>
                    </li>
                </ul>
            </div>
        </div>
        
        <!-- Footer Divider -->
        <hr class="my-4 bg-light">
        
        <!-- Copyright Section -->
        <div class="text-center">
            <p class="mb-0">
                &copy; <?= date('Y') ?> BookSwap. جميع الحقوق محفوظة.
            </p>
        </div>
    </div>
</footer>

<!-- ============================================================================
     JAVASCRIPT LIBRARIES AND CUSTOM SCRIPTS
     ============================================================================ -->

<!-- External JavaScript Libraries -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/swiper/swiper-bundle.min.js"></script>

<!-- Custom JavaScript -->
<script>
/**
 * Main application JavaScript
 * Handles initialization of Bootstrap components, animations, and toast notifications
 */
document.addEventListener('DOMContentLoaded', function() {
    // Initialize Bootstrap components
    initializeBootstrapComponents();
    
    // Initialize scroll animations
    initializeAnimations();
    
    // Initialize toast notification system
    initializeToastSystem();
});

/**
 * Initialize Bootstrap components (tooltips and popovers)
 */
function initializeBootstrapComponents() {
    // Initialize tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
    
    // Initialize popovers
    const popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    popoverTriggerList.map(function (popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });
}

/**
 * Initialize scroll animations using Intersection Observer
 */
function initializeAnimations() {
    // Function to handle intersection changes for animations
    const handleIntersection = (entries, observer) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('visible');
                observer.unobserve(entry.target);
            }
        });
    };

    // Create observer for scroll animations
    const observer = new IntersectionObserver(handleIntersection, {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    });

    // Observe all elements with animation classes
    const animatedElements = document.querySelectorAll('.fade-in, .scale-in, .slide-in-left, .slide-in-right, .animate-on-scroll');
    animatedElements.forEach(el => {
        // Add initial state if needed
        if (!el.classList.contains('fade-in') && 
            !el.classList.contains('scale-in') && 
            !el.classList.contains('slide-in-left') && 
            !el.classList.contains('slide-in-right')) {
            el.classList.add('fade-in');
        }
        
        // Add to observer
        observer.observe(el);
        
        // Force reflow to trigger animation
        void el.offsetWidth;
    });
    
    // Add specific classes to hero elements
    const heroContent = document.querySelector('.hero-content');
    const heroImage = document.querySelector('.hero-image');
    
    if (heroContent) {
        heroContent.classList.add('slide-in-left');
        observer.observe(heroContent);
    }
    
    if (heroImage) {
        heroImage.classList.add('slide-in-right');
        observer.observe(heroImage);
    }
    
    // Add staggered delays to specific elements
    const staggeredElements = document.querySelectorAll('.book-card, .book-card-modern, .testimonial-card, .testimonial-card-modern');
    staggeredElements.forEach((el, index) => {
        el.style.transitionDelay = `${0.1 + (index * 0.1)}s`;
    });
}

/**
 * Initialize toast notification system
 * Provides a global showToast function for displaying notifications
 */
function initializeToastSystem() {
    // Show toast notification
    window.showToast = function(type, title, message) {
        // Validate input parameters
        if (!type || !title || !message) {
            console.error('showToast: Missing required parameters');
            return;
        }
        
        // Sanitize input to prevent XSS
        const sanitizedType = String(type).replace(/[^a-zA-Z-]/g, '');
        const sanitizedTitle = String(title).replace(/[<>]/g, '');
        const sanitizedMessage = String(message).replace(/[<>]/g, '');
        
        // Check if toast container exists, if not create it
        let toastContainer = document.getElementById('toastContainer');
        if (!toastContainer) {
            toastContainer = document.createElement('div');
            toastContainer.id = 'toastContainer';
            toastContainer.style.position = 'fixed';
            toastContainer.style.top = '20px';
            toastContainer.style.right = '20px';
            toastContainer.style.zIndex = '1100';
            document.body.appendChild(toastContainer);
        }

        // Create toast element
        const toast = document.createElement('div');
        toast.className = `toast show align-items-center text-white bg-${sanitizedType} border-0 mb-2`;
        toast.role = 'alert';
        toast.setAttribute('aria-live', 'assertive');
        toast.setAttribute('aria-atomic', 'true');
        
        const toastContent = `
            <div class="d-flex">
                <div class="toast-body">
                    <strong>${sanitizedTitle}</strong><br>${sanitizedMessage}
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" 
                        data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        `;
        
        toast.innerHTML = toastContent;
        toastContainer.appendChild(toast);
        
        // Auto-remove toast after 5 seconds
        setTimeout(() => {
            if (toast && toast.parentNode) {
                toast.classList.remove('show');
                toast.classList.add('hide');
                setTimeout(() => {
                    if (toast && toast.parentNode) {
                        toast.remove();
                    }
                }, 150);
            }
        }, 5000);
    };
}
</script>
</body>
</html>
