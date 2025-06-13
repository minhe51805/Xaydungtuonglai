// VinTech Enhanced Features JavaScript - Complete Version
// Loading Screen, Enhanced Navbar, Scroll Effects, and UI Features

document.addEventListener('DOMContentLoaded', function() {
    
    // ==============================================
    // ENHANCED NAVBAR SCROLL EFFECTS
    // ==============================================
    
    const navbar = document.querySelector('.vintech-navbar');
    let lastScrollTop = 0;
    let scrollTimeout;
    
    // Create scroll progress indicator
    if (navbar && !navbar.querySelector('.vintech-scroll-progress')) {
        const progressBar = document.createElement('div');
        progressBar.className = 'vintech-scroll-progress';
        progressBar.style.cssText = `
            position: absolute;
            bottom: 0;
            left: 0;
            height: 3px;
            background: linear-gradient(90deg, #6fbb6b, #28a745);
            width: 0%;
            transition: width 0.1s ease;
            z-index: 1;
        `;
        navbar.appendChild(progressBar);
    }
    
    function updateScrollProgress() {
        const scrollProgress = navbar.querySelector('.vintech-scroll-progress');
        if (scrollProgress) {
            const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
            const scrollHeight = document.documentElement.scrollHeight - window.innerHeight;
            const progress = (scrollTop / scrollHeight) * 100;
            
            scrollProgress.style.width = Math.min(progress, 100) + '%';
            
            // Update CSS custom property for use in CSS animations
            document.documentElement.style.setProperty('--scroll-progress', progress / 100);
        }
    }
    
    function handleNavbarScroll() {
        const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
        const scrollThreshold = 100;
        
        // Add/remove scrolled class
        if (scrollTop > 50) {
            navbar.classList.add('scrolled');
        } else {
            navbar.classList.remove('scrolled');
        }
        
        // Update scroll progress
        updateScrollProgress();
        
        // Smooth navbar hide/show on scroll direction change
        clearTimeout(scrollTimeout);
        scrollTimeout = setTimeout(() => {
            if (scrollTop > lastScrollTop && scrollTop > scrollThreshold) {
                // Scrolling down - hide navbar
                navbar.style.transform = 'translateY(-100%)';
                navbar.style.opacity = '0.95';
            } else {
                // Scrolling up - show navbar
                navbar.style.transform = 'translateY(0)';
                navbar.style.opacity = '1';
            }
            lastScrollTop = scrollTop;
        }, 10);
    }
    
    // Throttled scroll listener for better performance
    let ticking = false;
    window.addEventListener('scroll', function() {
        if (!ticking) {
            requestAnimationFrame(function() {
                handleNavbarScroll();
                ticking = false;
            });
            ticking = true;
        }
    });
    
    // Initialize navbar state
    if (navbar) {
        handleNavbarScroll();
    }
    
    // ==============================================
    // ENHANCED SCROLL TO TOP BUTTON
    // ==============================================
    
    const scrollTopButton = document.createElement('div');
    scrollTopButton.innerHTML = '<i class="fas fa-arrow-up"></i>';
    scrollTopButton.className = 'vintech-scroll-top';
    scrollTopButton.setAttribute('title', 'Lên đầu trang');
    
    // Apply enhanced styles
    Object.assign(scrollTopButton.style, {
        position: 'fixed',
        bottom: '30px',
        right: '30px',
        width: '50px',
        height: '50px',
        background: 'linear-gradient(135deg, #6fbb6b, #28a745)',
        color: 'white',
        borderRadius: '50%',
        display: 'flex',
        alignItems: 'center',
        justifyContent: 'center',
        cursor: 'pointer',
        zIndex: '1000',
        opacity: '0',
        visibility: 'hidden',
        transition: 'all 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94)',
        fontSize: '1.2rem',
        boxShadow: '0 4px 20px rgba(45, 90, 39, 0.3)',
        border: 'none',
        transform: 'translateY(10px)'
    });
    
    document.body.appendChild(scrollTopButton);
    
    // Enhanced scroll to top functionality
    scrollTopButton.addEventListener('click', function() {
        // Add click animation
        this.style.transform = 'scale(0.95) translateY(10px)';
        setTimeout(() => {
            this.style.transform = 'translateY(0)';
        }, 150);
        
        // Smooth scroll to top
        window.scrollTo({
            top: 0,
            behavior: 'smooth'
        });
    });
    
    // Enhanced scroll behavior
    function handleScrollTop() {
        const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
        
        if (scrollTop > 300) {
            scrollTopButton.style.opacity = '1';
            scrollTopButton.style.visibility = 'visible';
            scrollTopButton.style.transform = 'translateY(0)';
        } else {
            scrollTopButton.style.opacity = '0';
            scrollTopButton.style.visibility = 'hidden';
            scrollTopButton.style.transform = 'translateY(10px)';
        }
    }
    
    // Add scroll listener for scroll-to-top
    let scrollTopTicking = false;
    window.addEventListener('scroll', function() {
        if (!scrollTopTicking) {
            requestAnimationFrame(function() {
                handleScrollTop();
                scrollTopTicking = false;
            });
            scrollTopTicking = true;
        }
    });
    
    // ==============================================
    // ENHANCED ANIMATIONS
    // ==============================================
    
    // Intersection Observer for scroll animations
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('animated');
                
                // Add staggered animation for card grids
                const cards = entry.target.querySelectorAll('.vintech-stat-card, .vintech-feature-card, .vintech-content-card');
                cards.forEach((card, index) => {
                    setTimeout(() => {
                        card.style.opacity = '1';
                        card.style.transform = 'translateY(0)';
                    }, index * 100);
                });
            }
        });
    }, observerOptions);
    
    // Observe elements for animation
    const animatedElements = document.querySelectorAll(`
        .vintech-stats-section,
        .vintech-features-section,
        .vintech-content-section,
        .vintech-gallery,
        .vintech-testimonials,
        .vintech-cta
    `);
    
    animatedElements.forEach(el => observer.observe(el));
    
    // ==============================================
    // TOAST NOTIFICATION SYSTEM
    // ==============================================
    
    window.showToast = function(message, type = 'info', duration = 4000) {
        const toastContainer = document.querySelector('.vintech-toast-container') || createToastContainer();
        
        const toast = document.createElement('div');
        toast.className = `vintech-toast vintech-toast-${type}`;
        
        const icons = {
            success: 'fas fa-check-circle',
            error: 'fas fa-exclamation-circle',
            warning: 'fas fa-exclamation-triangle',
            info: 'fas fa-info-circle'
        };
        
        toast.innerHTML = `
            <i class="toast-icon ${type} ${icons[type]}"></i>
            <div class="toast-content">
                <p class="toast-message">${message}</p>
            </div>
            <button class="toast-close" type="button">
                <i class="fas fa-times"></i>
            </button>
        `;
        
        toastContainer.appendChild(toast);
        
        // Close button functionality
        const closeBtn = toast.querySelector('.toast-close');
        closeBtn.addEventListener('click', () => removeToast(toast));
        
        // Auto remove after duration
        setTimeout(() => {
            if (toast.parentNode) {
                removeToast(toast);
            }
        }, duration);
        
        return toast;
    };
    
    function createToastContainer() {
        const container = document.createElement('div');
        container.className = 'vintech-toast-container';
        document.body.appendChild(container);
        return container;
    }
    
    function removeToast(toast) {
        toast.classList.add('removing');
        setTimeout(() => {
            if (toast.parentNode) {
                toast.parentNode.removeChild(toast);
            }
        }, 300);
    }
    
    // ==============================================
    // ENHANCED LIGHTBOX FUNCTIONALITY
    // ==============================================
    
    function createLightbox() {
        const lightbox = document.createElement('div');
        lightbox.className = 'vintech-lightbox';
        lightbox.style.display = 'none';
        
        lightbox.innerHTML = `
            <div class="vintech-lightbox-backdrop"></div>
            <div class="vintech-lightbox-content">
                <button class="vintech-lightbox-close">
                    <i class="fas fa-times"></i>
                </button>
                <img src="" alt="">
                <div class="vintech-lightbox-info">
                    <h4></h4>
                    <p></p>
                </div>
            </div>
        `;
        
        document.body.appendChild(lightbox);
        
        // Close functionality
        const closeBtn = lightbox.querySelector('.vintech-lightbox-close');
        const backdrop = lightbox.querySelector('.vintech-lightbox-backdrop');
        
        closeBtn.addEventListener('click', () => closeLightbox(lightbox));
        backdrop.addEventListener('click', () => closeLightbox(lightbox));
        
        // ESC key to close
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && lightbox.style.display !== 'none') {
                closeLightbox(lightbox);
            }
        });
        
        return lightbox;
    }
    
    function openLightbox(imageSrc, title = '', description = '') {
        const lightbox = document.querySelector('.vintech-lightbox') || createLightbox();
        const img = lightbox.querySelector('img');
        const titleEl = lightbox.querySelector('h4');
        const descEl = lightbox.querySelector('p');
        
        img.src = imageSrc;
        titleEl.textContent = title;
        descEl.textContent = description;
        
        lightbox.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }
    
    function closeLightbox(lightbox) {
        lightbox.style.display = 'none';
        document.body.style.overflow = '';
    }
    
    // Auto-initialize lightbox for images with data-lightbox attribute
    document.querySelectorAll('[data-lightbox]').forEach(img => {
        img.style.cursor = 'pointer';
        img.addEventListener('click', () => {
            openLightbox(
                img.src || img.dataset.src,
                img.dataset.title || img.alt,
                img.dataset.description || ''
            );
        });
    });
    
    // Make functions globally available
    window.openLightbox = openLightbox;
});

// ==============================================
// UTILITY FUNCTIONS
// ==============================================

// Smooth scroll to element
function scrollToElement(selector, offset = 90) {
    const element = document.querySelector(selector);
    if (element) {
        const elementPosition = element.offsetTop - offset;
        window.scrollTo({
            top: elementPosition,
            behavior: 'smooth'
        });
    }
}

// Check if element is in viewport
function isInViewport(element) {
    const rect = element.getBoundingClientRect();
    return (
        rect.top >= 0 &&
        rect.left >= 0 &&
        rect.bottom <= (window.innerHeight || document.documentElement.clientHeight) &&
        rect.right <= (window.innerWidth || document.documentElement.clientWidth)
    );
}

// Debounce function for performance
function debounce(func, wait, immediate) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            timeout = null;
            if (!immediate) func(...args);
        };
        const callNow = immediate && !timeout;
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
        if (callNow) func(...args);
    };
}

// Throttle function for scroll events
function throttle(func, limit) {
    let inThrottle;
    return function() {
        const args = arguments;
        const context = this;
        if (!inThrottle) {
            func.apply(context, args);
            inThrottle = true;
            setTimeout(() => inThrottle = false, limit);
        }
    };
}

// Make utility functions globally available
window.scrollToElement = scrollToElement;
window.isInViewport = isInViewport;
window.debounce = debounce;
window.throttle = throttle;
