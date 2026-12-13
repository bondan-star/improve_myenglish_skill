/**
 * Performance Optimizer for Smooth & Responsive Experience
 * Includes: Lazy Loading, Debouncing, Throttling, Intersection Observer
 */

// ==================== LAZY LOADING MANAGER ====================
const LazyLoadManager = {
    images: [],
    observer: null,

    init() {
        this.images = document.querySelectorAll('img[data-src], img[loading="lazy"]');

        // Use Intersection Observer for modern browsers
        if ('IntersectionObserver' in window) {
            this.setupIntersectionObserver();
        } else {
            // Fallback for older browsers
            this.loadAllImages();
        }
    },

    setupIntersectionObserver() {
        const options = {
            root: null,
            rootMargin: '50px', // Load image 50px before it enters viewport
            threshold: 0.01
        };

        this.observer = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    this.loadImage(entry.target);
                    observer.unobserve(entry.target);
                }
            });
        }, options);

        this.images.forEach(img => this.observer.observe(img));
    },

    loadImage(img) {
        const src = img.dataset.src || img.src;

        if (!src) return;

        // Create a new image to preload
        const tempImg = new Image();

        tempImg.onload = () => {
            img.src = src;
            img.classList.add('loaded');
            img.removeAttribute('data-src');
        };

        tempImg.onerror = () => {
            console.error('Failed to load image:', src);
            img.classList.add('error');
        };

        tempImg.src = src;
    },

    loadAllImages() {
        this.images.forEach(img => this.loadImage(img));
    }
};

// ==================== DEBOUNCE & THROTTLE UTILITIES ====================
const PerformanceUtils = {
    /**
     * Debounce function - delays execution until after wait time has elapsed
     * Perfect for: search inputs, resize events, scroll events
     */
    debounce(func, wait = 300) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    },

    /**
     * Throttle function - limits execution to once per specified time period
     * Perfect for: scroll animations, mouse move events
     */
    throttle(func, limit = 100) {
        let inThrottle;
        return function (...args) {
            if (!inThrottle) {
                func.apply(this, args);
                inThrottle = true;
                setTimeout(() => inThrottle = false, limit);
            }
        };
    },

    /**
     * Request Animation Frame wrapper for smooth animations
     */
    rafThrottle(callback) {
        let requestId = null;
        let lastArgs;

        const later = (context) => () => {
            requestId = null;
            callback.apply(context, lastArgs);
        };

        const throttled = function (...args) {
            lastArgs = args;
            if (requestId === null) {
                requestId = requestAnimationFrame(later(this));
            }
        };

        throttled.cancel = () => {
            cancelAnimationFrame(requestId);
            requestId = null;
        };

        return throttled;
    }
};

// ==================== SMOOTH SCROLL MANAGER ====================
const SmoothScrollManager = {
    init() {
        // Add smooth scroll to all anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', (e) => {
                const href = anchor.getAttribute('href');

                // Ignore empty hash or just '#'
                if (!href || href === '#') return;

                const target = document.querySelector(href);
                if (!target) return;

                e.preventDefault();

                const headerOffset = 80; // Account for fixed header
                const elementPosition = target.getBoundingClientRect().top;
                const offsetPosition = elementPosition + window.pageYOffset - headerOffset;

                window.scrollTo({
                    top: offsetPosition,
                    behavior: 'smooth'
                });
            });
        });
    }
};

// ==================== VIEWPORT HEIGHT FIX (Mobile) ====================
const ViewportFix = {
    init() {
        // Fix for mobile browsers where 100vh includes address bar
        const setVH = () => {
            const vh = window.innerHeight * 0.01;
            document.documentElement.style.setProperty('--vh', `${vh}px`);
        };

        setVH();
        window.addEventListener('resize', PerformanceUtils.debounce(setVH, 150));
    }
};

// ==================== PREFETCH LINKS ====================
const LinkPrefetcher = {
    init() {
        // Prefetch links on hover for faster navigation
        const links = document.querySelectorAll('a[href^="/"], a[href^="./"], a[href^="../"]');

        links.forEach(link => {
            link.addEventListener('mouseenter', this.prefetchLink.bind(this), { once: true });
            link.addEventListener('touchstart', this.prefetchLink.bind(this), { once: true });
        });
    },

    prefetchLink(e) {
        const link = e.currentTarget;
        const href = link.getAttribute('href');

        if (!href || href === '#') return;

        // Check if already prefetched
        if (document.querySelector(`link[rel="prefetch"][href="${href}"]`)) return;

        // Create prefetch link
        const prefetchLink = document.createElement('link');
        prefetchLink.rel = 'prefetch';
        prefetchLink.href = href;
        document.head.appendChild(prefetchLink);
    }
};

// ==================== REDUCE MOTION PREFERENCE ====================
const MotionPreference = {
    init() {
        const motionQuery = window.matchMedia('(prefers-reduced-motion: reduce)');

        if (motionQuery.matches) {
            document.documentElement.classList.add('reduce-motion');
        }

        motionQuery.addEventListener('change', (e) => {
            if (e.matches) {
                document.documentElement.classList.add('reduce-motion');
            } else {
                document.documentElement.classList.remove('reduce-motion');
            }
        });
    }
};

// ==================== RESOURCE HINTS ====================
const ResourceHints = {
    init() {
        // DNS Prefetch for external resources
        this.addDNSPrefetch([
            'https://cdnjs.cloudflare.com',
            'https://fonts.googleapis.com',
            'https://fonts.gstatic.com'
        ]);

        // Preconnect to critical resources
        this.addPreconnect([
            'https://fonts.googleapis.com',
            'https://fonts.gstatic.com'
        ]);
    },

    addDNSPrefetch(urls) {
        urls.forEach(url => {
            if (!document.querySelector(`link[rel="dns-prefetch"][href="${url}"]`)) {
                const link = document.createElement('link');
                link.rel = 'dns-prefetch';
                link.href = url;
                document.head.appendChild(link);
            }
        });
    },

    addPreconnect(urls) {
        urls.forEach(url => {
            if (!document.querySelector(`link[rel="preconnect"][href="${url}"]`)) {
                const link = document.createElement('link');
                link.rel = 'preconnect';
                link.href = url;
                link.crossOrigin = 'anonymous';
                document.head.appendChild(link);
            }
        });
    }
};

// ==================== IMAGE OPTIMIZATION ====================
const ImageOptimizer = {
    init() {
        // Add loading="lazy" to images without it
        document.querySelectorAll('img:not([loading])').forEach(img => {
            // Don't lazy load images in viewport
            if (this.isInViewport(img)) {
                img.loading = 'eager';
            } else {
                img.loading = 'lazy';
            }
        });

        // Add blur-up effect for images
        this.setupBlurUpEffect();
    },

    isInViewport(element) {
        const rect = element.getBoundingClientRect();
        return (
            rect.top >= 0 &&
            rect.left >= 0 &&
            rect.bottom <= (window.innerHeight || document.documentElement.clientHeight) &&
            rect.right <= (window.innerWidth || document.documentElement.clientWidth)
        );
    },

    setupBlurUpEffect() {
        const images = document.querySelectorAll('img[data-blur-src]');

        images.forEach(img => {
            const blurSrc = img.dataset.blurSrc;
            const actualSrc = img.dataset.src || img.src;

            // Load blur image first
            img.src = blurSrc;
            img.style.filter = 'blur(10px)';
            img.style.transition = 'filter 0.3s ease';

            // Load actual image
            const tempImg = new Image();
            tempImg.onload = () => {
                img.src = actualSrc;
                img.style.filter = 'blur(0)';
            };
            tempImg.src = actualSrc;
        });
    }
};

// ==================== TOUCH OPTIMIZATION ====================
const TouchOptimizer = {
    init() {
        // Improve touch responsiveness
        if ('ontouchstart' in window) {
            document.body.classList.add('touch-device');

            // Remove hover effects on touch devices to prevent sticky hover
            this.removeHoverOnTouch();
        }
    },

    removeHoverOnTouch() {
        // CSS will handle this with .touch-device class
        // Add fast tap for buttons
        document.querySelectorAll('button, .btn, a').forEach(element => {
            element.addEventListener('touchstart', function () {
                this.classList.add('touch-active');
            }, { passive: true });

            element.addEventListener('touchend', function () {
                setTimeout(() => {
                    this.classList.remove('touch-active');
                }, 300);
            }, { passive: true });
        });
    }
};

// ==================== SCROLL PERFORMANCE ====================
const ScrollPerformance = {
    ticking: false,
    lastScrollY: 0,

    init() {
        window.addEventListener('scroll', this.onScroll.bind(this), { passive: true });
    },

    onScroll() {
        this.lastScrollY = window.scrollY;

        if (!this.ticking) {
            window.requestAnimationFrame(() => {
                this.updateScrollEffects(this.lastScrollY);
                this.ticking = false;
            });

            this.ticking = true;
        }
    },

    updateScrollEffects(scrollY) {
        // Add/remove scrolled class to header
        const header = document.querySelector('.header');
        if (header) {
            if (scrollY > 50) {
                header.classList.add('scrolled');
            } else {
                header.classList.remove('scrolled');
            }
        }

        // Update scroll progress indicator if exists
        const progressBar = document.querySelector('.scroll-progress');
        if (progressBar) {
            const windowHeight = document.documentElement.scrollHeight - document.documentElement.clientHeight;
            const scrolled = (scrollY / windowHeight) * 100;
            progressBar.style.width = `${scrolled}%`;
        }
    }
};

// ==================== RENDER OPTIMIZATION ====================
const RenderOptimizer = {
    init() {
        // Use CSS containment for performance
        this.applyContainment();

        // Optimize repaints
        this.optimizeRepaints();
    },

    applyContainment() {
        // Add contain property to independent components
        const containElements = document.querySelectorAll('.card, .modal, .dropdown');
        containElements.forEach(el => {
            el.style.contain = 'layout style paint';
        });
    },

    optimizeRepaints() {
        // Use will-change for elements that will animate
        const animatedElements = document.querySelectorAll('[class*="animate"], .reveal, .hero-visual');
        animatedElements.forEach(el => {
            el.style.willChange = 'transform, opacity';
        });

        // Remove will-change after animation completes
        animatedElements.forEach(el => {
            el.addEventListener('animationend', function () {
                this.style.willChange = 'auto';
            }, { once: true });
        });
    }
};

// ==================== MAIN INIT ====================
const PerformanceManager = {
    init() {
        // Wait for DOM to be ready
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => this.initAll());
        } else {
            this.initAll();
        }
    },

    initAll() {
        console.log('🚀 Initializing Performance Optimizations...');

        // Core optimizations
        LazyLoadManager.init();
        ViewportFix.init();
        SmoothScrollManager.init();
        MotionPreference.init();
        TouchOptimizer.init();
        ScrollPerformance.init();
        RenderOptimizer.init();

        // Resource optimizations
        ResourceHints.init();
        ImageOptimizer.init();

        // Prefetch after page load
        window.addEventListener('load', () => {
            setTimeout(() => {
                LinkPrefetcher.init();
            }, 2000); // Delay to not interfere with page load
        });

        console.log('✅ Performance Optimizations Complete!');
    }
};

// Auto-initialize
PerformanceManager.init();

// Export utilities for use in other scripts
window.PerformanceUtils = PerformanceUtils;
window.LazyLoadManager = LazyLoadManager;
