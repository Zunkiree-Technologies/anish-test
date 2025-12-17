/* ============================================
   PRIME TILES - ANIMATIONS MODULE
   Scroll animations, counters, fade effects
   ============================================ */

const Animations = (function() {
  'use strict';

  // Configuration
  const config = {
    threshold: 0.15,
    rootMargin: '0px 0px -50px 0px',
    counterDuration: 2000,
    counterEasing: 'easeOutExpo'
  };

  // Easing functions
  const easings = {
    linear: t => t,
    easeOutQuad: t => t * (2 - t),
    easeOutCubic: t => (--t) * t * t + 1,
    easeOutExpo: t => t === 1 ? 1 : 1 - Math.pow(2, -10 * t),
    easeInOutQuad: t => t < 0.5 ? 2 * t * t : -1 + (4 - 2 * t) * t
  };

  /**
   * Initialize all animations
   */
  function init() {
    initScrollAnimations();
    initCounterAnimations();
    initParallax();
  }

  /**
   * Initialize scroll-triggered animations
   */
  function initScrollAnimations() {
    const animatedElements = document.querySelectorAll('[data-animate]');

    if (animatedElements.length === 0) return;

    // Check for Intersection Observer support
    if (!('IntersectionObserver' in window)) {
      animatedElements.forEach(el => el.classList.add('animated'));
      return;
    }

    const observer = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          const el = entry.target;
          const delay = el.dataset.animateDelay || 0;

          setTimeout(() => {
            el.classList.add('animated');
          }, parseInt(delay));

          // Unobserve after animation
          observer.unobserve(el);
        }
      });
    }, {
      threshold: config.threshold,
      rootMargin: config.rootMargin
    });

    animatedElements.forEach(el => observer.observe(el));
  }

  /**
   * Initialize counter animations
   */
  function initCounterAnimations() {
    const counters = document.querySelectorAll('[data-counter]');

    if (counters.length === 0) return;

    if (!('IntersectionObserver' in window)) {
      counters.forEach(counter => {
        counter.textContent = counter.dataset.counter;
      });
      return;
    }

    const observer = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          animateCounter(entry.target);
          observer.unobserve(entry.target);
        }
      });
    }, {
      threshold: 0.5
    });

    counters.forEach(counter => observer.observe(counter));
  }

  /**
   * Animate a single counter
   */
  function animateCounter(element) {
    const target = element.dataset.counter;
    const duration = parseInt(element.dataset.counterDuration) || config.counterDuration;
    const suffix = element.dataset.counterSuffix || '';
    const prefix = element.dataset.counterPrefix || '';

    // Parse the target value
    const isDecimal = target.includes('.');
    const targetValue = parseFloat(target.replace(/[^0-9.]/g, ''));
    const hasPlus = target.includes('+');

    if (isNaN(targetValue)) {
      element.textContent = target;
      return;
    }

    const startTime = performance.now();
    const easing = easings[config.counterEasing];

    function update(currentTime) {
      const elapsed = currentTime - startTime;
      const progress = Math.min(elapsed / duration, 1);
      const easedProgress = easing(progress);

      let currentValue = easedProgress * targetValue;

      if (isDecimal) {
        currentValue = currentValue.toFixed(1);
      } else {
        currentValue = Math.floor(currentValue);
      }

      element.textContent = prefix + currentValue + (hasPlus && progress === 1 ? '+' : '') + suffix;

      if (progress < 1) {
        requestAnimationFrame(update);
      }
    }

    requestAnimationFrame(update);
  }

  /**
   * Initialize parallax effects
   */
  function initParallax() {
    const parallaxElements = document.querySelectorAll('[data-parallax]');

    if (parallaxElements.length === 0) return;

    // Disable on mobile for performance
    if (window.innerWidth < 768) return;

    let ticking = false;

    function updateParallax() {
      const scrollY = window.scrollY;

      parallaxElements.forEach(el => {
        const speed = parseFloat(el.dataset.parallax) || 0.5;
        const rect = el.getBoundingClientRect();
        const visible = rect.top < window.innerHeight && rect.bottom > 0;

        if (visible) {
          const yPos = (scrollY - el.offsetTop) * speed;
          el.style.transform = `translate3d(0, ${yPos}px, 0)`;
        }
      });

      ticking = false;
    }

    window.addEventListener('scroll', () => {
      if (!ticking) {
        requestAnimationFrame(updateParallax);
        ticking = true;
      }
    }, { passive: true });
  }

  /**
   * Fade in element
   */
  function fadeIn(element, duration = 300) {
    element.style.opacity = 0;
    element.style.display = 'block';

    let start = null;

    function animate(timestamp) {
      if (!start) start = timestamp;
      const progress = timestamp - start;
      const opacity = Math.min(progress / duration, 1);

      element.style.opacity = opacity;

      if (progress < duration) {
        requestAnimationFrame(animate);
      }
    }

    requestAnimationFrame(animate);
  }

  /**
   * Fade out element
   */
  function fadeOut(element, duration = 300) {
    let start = null;
    const initialOpacity = parseFloat(getComputedStyle(element).opacity);

    function animate(timestamp) {
      if (!start) start = timestamp;
      const progress = timestamp - start;
      const opacity = initialOpacity - (progress / duration) * initialOpacity;

      element.style.opacity = Math.max(opacity, 0);

      if (progress < duration) {
        requestAnimationFrame(animate);
      } else {
        element.style.display = 'none';
      }
    }

    requestAnimationFrame(animate);
  }

  /**
   * Slide down element
   */
  function slideDown(element, duration = 300) {
    element.style.height = '0';
    element.style.overflow = 'hidden';
    element.style.display = 'block';

    const targetHeight = element.scrollHeight;
    let start = null;

    function animate(timestamp) {
      if (!start) start = timestamp;
      const progress = timestamp - start;
      const height = Math.min((progress / duration) * targetHeight, targetHeight);

      element.style.height = height + 'px';

      if (progress < duration) {
        requestAnimationFrame(animate);
      } else {
        element.style.height = '';
        element.style.overflow = '';
      }
    }

    requestAnimationFrame(animate);
  }

  /**
   * Slide up element
   */
  function slideUp(element, duration = 300) {
    const startHeight = element.offsetHeight;
    element.style.overflow = 'hidden';
    let start = null;

    function animate(timestamp) {
      if (!start) start = timestamp;
      const progress = timestamp - start;
      const height = startHeight - (progress / duration) * startHeight;

      element.style.height = Math.max(height, 0) + 'px';

      if (progress < duration) {
        requestAnimationFrame(animate);
      } else {
        element.style.display = 'none';
        element.style.height = '';
        element.style.overflow = '';
      }
    }

    requestAnimationFrame(animate);
  }

  // Public API
  return {
    init: init,
    fadeIn: fadeIn,
    fadeOut: fadeOut,
    slideDown: slideDown,
    slideUp: slideUp,
    animateCounter: animateCounter
  };
})();

// Export for module usage
if (typeof module !== 'undefined' && module.exports) {
  module.exports = Animations;
}
