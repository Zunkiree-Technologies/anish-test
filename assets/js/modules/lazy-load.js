/* ============================================
   PRIME TILES - LAZY LOAD MODULE
   Intersection Observer based image loading
   ============================================ */

const LazyLoad = (function() {
  'use strict';

  let observer = null;

  // Configuration
  const config = {
    rootMargin: '50px 0px',
    threshold: 0.01
  };

  /**
   * Initialize lazy loading
   */
  function init() {
    const lazyImages = document.querySelectorAll('[data-src], [data-srcset], [data-bg]');

    if (lazyImages.length === 0) return;

    // Check for native lazy loading support
    if ('loading' in HTMLImageElement.prototype) {
      lazyImages.forEach(img => {
        if (img.tagName === 'IMG') {
          loadImage(img);
        } else {
          // For background images, still use observer
          observeElement(img);
        }
      });
    } else {
      // Use Intersection Observer for all elements
      lazyImages.forEach(img => observeElement(img));
    }
  }

  /**
   * Create or get observer
   */
  function getObserver() {
    if (observer) return observer;

    if (!('IntersectionObserver' in window)) {
      // Fallback: load all images immediately
      return null;
    }

    observer = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          loadElement(entry.target);
          observer.unobserve(entry.target);
        }
      });
    }, config);

    return observer;
  }

  /**
   * Observe an element
   */
  function observeElement(element) {
    const obs = getObserver();

    if (obs) {
      obs.observe(element);
    } else {
      // Fallback: load immediately
      loadElement(element);
    }
  }

  /**
   * Load an element (image or background)
   */
  function loadElement(element) {
    if (element.tagName === 'IMG') {
      loadImage(element);
    } else if (element.tagName === 'SOURCE') {
      loadSource(element);
    } else {
      loadBackground(element);
    }
  }

  /**
   * Load an image element
   */
  function loadImage(img) {
    const src = img.dataset.src;
    const srcset = img.dataset.srcset;

    if (srcset) {
      img.srcset = srcset;
    }

    if (src) {
      // Create a new image to preload
      const tempImage = new Image();

      tempImage.onload = function() {
        img.src = src;
        img.classList.add('lazy-loaded');
        img.removeAttribute('data-src');
        img.removeAttribute('data-srcset');
      };

      tempImage.onerror = function() {
        img.classList.add('lazy-error');
      };

      tempImage.src = src;
    }
  }

  /**
   * Load a source element (for picture)
   */
  function loadSource(source) {
    const srcset = source.dataset.srcset;

    if (srcset) {
      source.srcset = srcset;
      source.removeAttribute('data-srcset');
    }
  }

  /**
   * Load a background image
   */
  function loadBackground(element) {
    const bg = element.dataset.bg;

    if (bg) {
      // Preload the image
      const tempImage = new Image();

      tempImage.onload = function() {
        element.style.backgroundImage = `url('${bg}')`;
        element.classList.add('lazy-loaded');
        element.removeAttribute('data-bg');
      };

      tempImage.onerror = function() {
        element.classList.add('lazy-error');
      };

      tempImage.src = bg;
    }
  }

  /**
   * Manually load an element
   */
  function load(element) {
    loadElement(element);
  }

  /**
   * Refresh observer for new elements
   */
  function refresh() {
    const lazyImages = document.querySelectorAll('[data-src], [data-srcset], [data-bg]');
    lazyImages.forEach(img => observeElement(img));
  }

  /**
   * Destroy observer
   */
  function destroy() {
    if (observer) {
      observer.disconnect();
      observer = null;
    }
  }

  // Public API
  return {
    init: init,
    load: load,
    refresh: refresh,
    destroy: destroy
  };
})();

// Export for module usage
if (typeof module !== 'undefined' && module.exports) {
  module.exports = LazyLoad;
}
