/**
 * Index Page JavaScript
 * 
 * Handles all JavaScript functionality for the BookSwap index page
 */

/**
 * Initialize Swiper slider for hero book section
 * @returns {Swiper|void} Returns Swiper instance if initialized
 */
function initSwiper() {
    const slider = document.querySelector('.hero-book-slider .swiper');
    if (!slider) return;
    
    return new Swiper(slider, {
        // Core parameters
        loop: true,
        speed: 600,
        grabCursor: true,
        centeredSlides: true,
        
        // Autoplay
        autoplay: {
            delay: 2500,
            disableOnInteraction: false,
        },
        
        // Responsive breakpoints
        slidesPerView: 1,
        spaceBetween: 20,
        breakpoints: {
            768: { slidesPerView: 1.5, spaceBetween: 20 },
            992: { slidesPerView: 2, spaceBetween: 25 },
            1200: { slidesPerView: 2.5, spaceBetween: 30 }
        },
        
        // Pagination
        pagination: {
            el: '.swiper-pagination',
            clickable: true,
        }
    });
}
/**
 * Initialize Bootstrap tooltips
 * Enables tooltips for elements with data-bs-toggle="tooltip"
 */
function initTooltips() {
    const tooltipTriggerList = Array.from(
        document.querySelectorAll('[data-bs-toggle="tooltip"]')
    );
    
    tooltipTriggerList.forEach(el => {
        new bootstrap.Tooltip(el, {
            trigger: 'hover',
            placement: 'top',
            container: 'body'
        });
    });
}


/**
 * Initialize infinite scroll text animation
 * Creates a smooth infinite scrolling effect for text items
 */
function initInfiniteScrollText() {
    const scrollContainer = document.querySelector('.scroll-text-container');
    if (!scrollContainer) return;
    
    const scrollContent = scrollContainer.querySelector('.scroll-text-content');
    if (!scrollContent) return;
    
    // Clone the content for seamless loop
    const clonedContent = scrollContent.cloneNode(true);
    scrollContainer.appendChild(clonedContent);
    
    // Pause animation on hover
    scrollContainer.addEventListener('mouseenter', () => {
        scrollContent.style.animationPlayState = 'paused';
        clonedContent.style.animationPlayState = 'paused';
    });
    
    scrollContainer.addEventListener('mouseleave', () => {
        scrollContent.style.animationPlayState = 'running';
        clonedContent.style.animationPlayState = 'running';
    });
}

/**
 * Initialize all components when DOM is loaded
 */
document.addEventListener('DOMContentLoaded', () => {
    // Initialize components
    initSwiper();
    initTooltips();
    initInfiniteScrollText();
    // Add loaded class to body when everything is ready
    document.body.classList.add('loaded');

    // Count-up animation for statistics counters
    function animateCounter(counter) {
        const target = +counter.getAttribute('data-target');
        const duration = 1800; // ms
        const start = 0;
        const startTime = performance.now();
        const isArabic = /[\u0600-\u06FF]/.test(counter.textContent);
        function update(currentTime) {
            const elapsed = currentTime - startTime;
            const progress = Math.min(elapsed / duration, 1);
            const value = Math.floor(progress * (target - start) + start);
            counter.textContent = isArabic ? value.toLocaleString('ar-EG') : value.toLocaleString();
            if (progress < 1) {
                requestAnimationFrame(update);
            } else {
                counter.textContent = isArabic ? target.toLocaleString('ar-EG') : target.toLocaleString();
            }
        }
        requestAnimationFrame(update);
    }

    // Trigger animation when statistics section enters viewport
    const statSection = document.querySelector('.statistics-section');
    let statsAnimated = false;
    if (statSection) {
        const observer = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting && !statsAnimated) {
                    statsAnimated = true;
                    document.querySelectorAll('.statistics-section .counter').forEach(animateCounter);
                    observer.disconnect();
                }
            });
        }, { threshold: 0.3 });
        observer.observe(statSection);
    }

    // Star rating and testimonial form validation for contact page
    const ratingInputs = document.querySelectorAll('.star-rating input[type="radio"]');
    const ratingError = document.getElementById('ratingError');
    const form = document.getElementById('testimonialForm');
    if (form) {
        form.addEventListener('submit', function(e) {
            let ratingChecked = false;
            ratingInputs.forEach(input => { if (input.checked) ratingChecked = true; });
            if (!ratingChecked) {
                if (ratingError) ratingError.style.display = 'block';
                e.preventDefault();
                e.stopPropagation();
            } else {
                if (ratingError) ratingError.style.display = 'none';
            }
        });
        ratingInputs.forEach(input => {
            input.addEventListener('change', function() {
                if (ratingError) ratingError.style.display = 'none';
            });
        });
    }
});

