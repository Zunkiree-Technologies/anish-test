/* ============================================
   PRIME TILES - MAIN JAVASCRIPT
   Entry point for all modules
   ============================================ */

(function() {
  'use strict';

  // Global app namespace
  window.PrimeTiles = window.PrimeTiles || {};

  /**
   * Initialize application
   */
  function init() {
    // Initialize modules
    if (typeof Navigation !== 'undefined') {
      Navigation.init();
    }

    if (typeof HeroSlider !== 'undefined') {
      HeroSlider.init('.hero-slider');
    }

    if (typeof Animations !== 'undefined') {
      Animations.init();
    }

    if (typeof LazyLoad !== 'undefined') {
      LazyLoad.init();
    }

    // Initialize common functionality
    initScrollToTop();
    initSmoothScroll();
    initDropdowns();
  }

  /**
   * Scroll to top button
   */
  function initScrollToTop() {
    const scrollBtn = document.querySelector('.scroll-to-top');
    if (!scrollBtn) return;

    // Show/hide button based on scroll position
    let ticking = false;

    window.addEventListener('scroll', function() {
      if (!ticking) {
        requestAnimationFrame(function() {
          if (window.scrollY > 500) {
            scrollBtn.classList.add('scroll-to-top--visible');
          } else {
            scrollBtn.classList.remove('scroll-to-top--visible');
          }
          ticking = false;
        });
        ticking = true;
      }
    }, { passive: true });

    // Scroll to top on click
    scrollBtn.addEventListener('click', function(e) {
      e.preventDefault();
      window.scrollTo({
        top: 0,
        behavior: 'smooth'
      });
    });
  }

  /**
   * Smooth scroll for anchor links
   */
  function initSmoothScroll() {
    document.querySelectorAll('a[href^="#"]:not([href="#"])').forEach(anchor => {
      anchor.addEventListener('click', function(e) {
        const targetId = this.getAttribute('href');
        const targetElement = document.querySelector(targetId);

        if (targetElement) {
          e.preventDefault();

          const headerHeight = document.querySelector('.header')?.offsetHeight || 0;
          const targetPosition = targetElement.getBoundingClientRect().top + window.scrollY - headerHeight - 20;

          window.scrollTo({
            top: targetPosition,
            behavior: 'smooth'
          });

          // Update URL without scrolling
          history.pushState(null, null, targetId);
        }
      });
    });
  }

  /**
   * Generic dropdown functionality
   */
  function initDropdowns() {
    const dropdowns = document.querySelectorAll('[data-dropdown]');

    dropdowns.forEach(dropdown => {
      const trigger = dropdown.querySelector('[data-dropdown-trigger]');
      const content = dropdown.querySelector('[data-dropdown-content]');

      if (!trigger || !content) return;

      trigger.addEventListener('click', function(e) {
        e.stopPropagation();
        const isOpen = dropdown.classList.contains('dropdown--open');

        // Close all other dropdowns
        document.querySelectorAll('[data-dropdown].dropdown--open').forEach(d => {
          if (d !== dropdown) {
            d.classList.remove('dropdown--open');
          }
        });

        dropdown.classList.toggle('dropdown--open', !isOpen);
      });
    });

    // Close dropdowns when clicking outside
    document.addEventListener('click', function() {
      document.querySelectorAll('[data-dropdown].dropdown--open').forEach(d => {
        d.classList.remove('dropdown--open');
      });
    });
  }

  /**
   * Format number with commas
   */
  function formatNumber(num) {
    return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ',');
  }

  /**
   * Debounce function
   */
  function debounce(func, wait) {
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

  /**
   * Throttle function
   */
  function throttle(func, limit) {
    let inThrottle;
    return function(...args) {
      if (!inThrottle) {
        func.apply(this, args);
        inThrottle = true;
        setTimeout(() => inThrottle = false, limit);
      }
    };
  }

  // Expose utilities
  PrimeTiles.utils = {
    formatNumber: formatNumber,
    debounce: debounce,
    throttle: throttle
  };

  // Initialize when DOM is ready
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
