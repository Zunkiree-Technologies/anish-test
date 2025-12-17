/* ============================================
   PRIME TILES - SLIDER MODULE
   Hero carousel with autoplay and touch support
   ============================================ */

const HeroSlider = (function() {
  'use strict';

  // DOM Elements
  let slider = null;
  let track = null;
  let slides = [];
  let dots = [];
  let prevBtn = null;
  let nextBtn = null;
  let progressBar = null;

  // State
  let currentIndex = 0;
  let slideCount = 0;
  let isPlaying = true;
  let autoplayTimer = null;
  let progressTimer = null;
  let touchStartX = 0;
  let touchEndX = 0;

  // Configuration
  const config = {
    autoplay: true,
    autoplayDelay: 6000,
    transitionDuration: 800,
    pauseOnHover: true,
    touchThreshold: 50
  };

  /**
   * Initialize slider
   */
  function init(selector = '.hero-slider') {
    slider = document.querySelector(selector);
    if (!slider) return;

    cacheElements();
    if (slideCount === 0) return;

    buildDots();
    bindEvents();
    goToSlide(0);

    if (config.autoplay) {
      startAutoplay();
    }
  }

  /**
   * Cache DOM elements
   */
  function cacheElements() {
    track = slider.querySelector('.hero-slider__track');
    slides = Array.from(slider.querySelectorAll('.hero-slide'));
    prevBtn = slider.querySelector('.hero-slider__btn--prev');
    nextBtn = slider.querySelector('.hero-slider__btn--next');
    progressBar = slider.querySelector('.hero-slider__progress-fill');
    slideCount = slides.length;
  }

  /**
   * Build navigation dots
   */
  function buildDots() {
    const dotsContainer = slider.querySelector('.hero-slider__dots');
    if (!dotsContainer || slideCount <= 1) return;

    dotsContainer.innerHTML = '';

    for (let i = 0; i < slideCount; i++) {
      const dot = document.createElement('button');
      dot.className = 'hero-slider__dot';
      dot.setAttribute('aria-label', `Go to slide ${i + 1}`);
      dot.setAttribute('data-index', i);

      if (i === 0) {
        dot.classList.add('hero-slider__dot--active');
      }

      dot.addEventListener('click', () => goToSlide(i));
      dotsContainer.appendChild(dot);
    }

    dots = Array.from(dotsContainer.querySelectorAll('.hero-slider__dot'));
  }

  /**
   * Bind event listeners
   */
  function bindEvents() {
    // Navigation buttons
    if (prevBtn) {
      prevBtn.addEventListener('click', prevSlide);
    }
    if (nextBtn) {
      nextBtn.addEventListener('click', nextSlide);
    }

    // Pause on hover
    if (config.pauseOnHover) {
      slider.addEventListener('mouseenter', pauseAutoplay);
      slider.addEventListener('mouseleave', resumeAutoplay);
    }

    // Touch events
    slider.addEventListener('touchstart', handleTouchStart, { passive: true });
    slider.addEventListener('touchend', handleTouchEnd, { passive: true });

    // Keyboard navigation
    slider.addEventListener('keydown', handleKeyboard);

    // Visibility change (pause when tab not visible)
    document.addEventListener('visibilitychange', handleVisibilityChange);
  }

  /**
   * Go to specific slide
   */
  function goToSlide(index) {
    // Handle bounds
    if (index < 0) {
      index = slideCount - 1;
    } else if (index >= slideCount) {
      index = 0;
    }

    // Update slides
    slides.forEach((slide, i) => {
      slide.classList.remove('hero-slide--active', 'hero-slide--prev');
      if (i === index) {
        slide.classList.add('hero-slide--active');
      } else if (i === currentIndex) {
        slide.classList.add('hero-slide--prev');
      }
    });

    // Update dots
    dots.forEach((dot, i) => {
      dot.classList.toggle('hero-slider__dot--active', i === index);
    });

    currentIndex = index;

    // Reset progress bar
    resetProgress();
  }

  /**
   * Go to next slide
   */
  function nextSlide() {
    goToSlide(currentIndex + 1);
    if (config.autoplay && isPlaying) {
      restartAutoplay();
    }
  }

  /**
   * Go to previous slide
   */
  function prevSlide() {
    goToSlide(currentIndex - 1);
    if (config.autoplay && isPlaying) {
      restartAutoplay();
    }
  }

  /**
   * Start autoplay
   */
  function startAutoplay() {
    if (slideCount <= 1) return;

    isPlaying = true;
    autoplayTimer = setInterval(nextSlide, config.autoplayDelay);
    startProgress();
  }

  /**
   * Stop autoplay
   */
  function stopAutoplay() {
    isPlaying = false;
    clearInterval(autoplayTimer);
    clearInterval(progressTimer);
    autoplayTimer = null;
  }

  /**
   * Pause autoplay (temporary)
   */
  function pauseAutoplay() {
    if (!isPlaying) return;
    clearInterval(autoplayTimer);
    clearInterval(progressTimer);
    if (progressBar) {
      progressBar.style.animationPlayState = 'paused';
    }
  }

  /**
   * Resume autoplay
   */
  function resumeAutoplay() {
    if (!isPlaying) return;
    autoplayTimer = setInterval(nextSlide, config.autoplayDelay);
    if (progressBar) {
      progressBar.style.animationPlayState = 'running';
    }
  }

  /**
   * Restart autoplay timer
   */
  function restartAutoplay() {
    clearInterval(autoplayTimer);
    autoplayTimer = setInterval(nextSlide, config.autoplayDelay);
    resetProgress();
  }

  /**
   * Start progress bar animation
   */
  function startProgress() {
    if (!progressBar) return;
    progressBar.style.animation = `none`;
    progressBar.offsetHeight; // Trigger reflow
    progressBar.style.animation = `sliderProgress ${config.autoplayDelay}ms linear infinite`;
  }

  /**
   * Reset progress bar
   */
  function resetProgress() {
    if (!progressBar) return;
    progressBar.style.animation = 'none';
    progressBar.offsetHeight; // Trigger reflow
    if (isPlaying) {
      progressBar.style.animation = `sliderProgress ${config.autoplayDelay}ms linear`;
    }
  }

  /**
   * Handle touch start
   */
  function handleTouchStart(e) {
    touchStartX = e.changedTouches[0].screenX;
  }

  /**
   * Handle touch end
   */
  function handleTouchEnd(e) {
    touchEndX = e.changedTouches[0].screenX;
    handleSwipe();
  }

  /**
   * Handle swipe gesture
   */
  function handleSwipe() {
    const diff = touchStartX - touchEndX;

    if (Math.abs(diff) > config.touchThreshold) {
      if (diff > 0) {
        nextSlide();
      } else {
        prevSlide();
      }
    }
  }

  /**
   * Handle keyboard navigation
   */
  function handleKeyboard(e) {
    if (e.key === 'ArrowLeft') {
      prevSlide();
    } else if (e.key === 'ArrowRight') {
      nextSlide();
    }
  }

  /**
   * Handle visibility change
   */
  function handleVisibilityChange() {
    if (document.hidden) {
      pauseAutoplay();
    } else {
      resumeAutoplay();
    }
  }

  /**
   * Destroy slider
   */
  function destroy() {
    stopAutoplay();
    // Remove event listeners would go here
  }

  // Public API
  return {
    init: init,
    next: nextSlide,
    prev: prevSlide,
    goTo: goToSlide,
    play: startAutoplay,
    pause: stopAutoplay,
    destroy: destroy
  };
})();

// Add CSS keyframes for progress bar
const styleSheet = document.createElement('style');
styleSheet.textContent = `
  @keyframes sliderProgress {
    from { transform: scaleX(0); }
    to { transform: scaleX(1); }
  }
`;
document.head.appendChild(styleSheet);

// Export for module usage
if (typeof module !== 'undefined' && module.exports) {
  module.exports = HeroSlider;
}
