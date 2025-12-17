/* ============================================
   PRIME TILES - NAVIGATION MODULE
   Mega-menu, mobile nav, sticky header
   ============================================ */

const Navigation = (function() {
  'use strict';

  // DOM Elements
  let header = null;
  let mobileToggle = null;
  let mobileNav = null;
  let mobileClose = null;
  let mobileOverlay = null;
  let megaMenuItems = null;
  let mobileDropdowns = null;

  // State
  let isScrolled = false;
  let lastScrollY = 0;
  let isMobileNavOpen = false;

  // Configuration
  const config = {
    scrollThreshold: 100,
    hideOnScrollDown: false,
    megaMenuDelay: 150
  };

  /**
   * Initialize navigation module
   */
  function init() {
    cacheElements();
    if (!header) return;

    bindEvents();
    checkScrollPosition();
  }

  /**
   * Cache DOM elements
   */
  function cacheElements() {
    header = document.querySelector('.header');
    mobileToggle = document.querySelector('.mobile-nav-toggle');
    mobileNav = document.querySelector('.mobile-nav');
    mobileClose = document.querySelector('.mobile-nav__close');
    mobileOverlay = document.querySelector('.mobile-nav-overlay');
    megaMenuItems = document.querySelectorAll('.nav__item--mega');
    mobileDropdowns = document.querySelectorAll('.mobile-nav__dropdown');
  }

  /**
   * Bind event listeners
   */
  function bindEvents() {
    // Scroll events
    window.addEventListener('scroll', handleScroll, { passive: true });
    window.addEventListener('resize', handleResize, { passive: true });

    // Mobile navigation
    if (mobileToggle) {
      mobileToggle.addEventListener('click', openMobileNav);
    }
    if (mobileClose) {
      mobileClose.addEventListener('click', closeMobileNav);
    }
    if (mobileOverlay) {
      mobileOverlay.addEventListener('click', closeMobileNav);
    }

    // Mobile dropdowns
    mobileDropdowns.forEach(dropdown => {
      const trigger = dropdown.querySelector('.mobile-nav__link--has-children');
      if (trigger) {
        trigger.addEventListener('click', toggleMobileDropdown);
      }
    });

    // Mega menu (desktop)
    megaMenuItems.forEach(item => {
      let timeout;

      item.addEventListener('mouseenter', function() {
        clearTimeout(timeout);
        showMegaMenu(this);
      });

      item.addEventListener('mouseleave', function() {
        const self = this;
        timeout = setTimeout(() => {
          hideMegaMenu(self);
        }, config.megaMenuDelay);
      });

      // Keyboard accessibility
      const link = item.querySelector('.nav__link');
      if (link) {
        link.addEventListener('focus', function() {
          showMegaMenu(item);
        });
      }
    });

    // Close mega menu when clicking outside
    document.addEventListener('click', function(e) {
      if (!e.target.closest('.nav__item--mega')) {
        hideAllMegaMenus();
      }
    });

    // Escape key closes menus
    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') {
        hideAllMegaMenus();
        closeMobileNav();
      }
    });
  }

  /**
   * Handle scroll event
   */
  function handleScroll() {
    const currentScrollY = window.scrollY;

    // Add/remove scrolled class
    if (currentScrollY > config.scrollThreshold && !isScrolled) {
      header.classList.add('header--scrolled');
      isScrolled = true;
    } else if (currentScrollY <= config.scrollThreshold && isScrolled) {
      header.classList.remove('header--scrolled');
      isScrolled = false;
    }

    // Optional: Hide header on scroll down, show on scroll up
    if (config.hideOnScrollDown) {
      if (currentScrollY > lastScrollY && currentScrollY > 200) {
        header.classList.add('header--hidden');
      } else {
        header.classList.remove('header--hidden');
      }
    }

    lastScrollY = currentScrollY;
  }

  /**
   * Handle window resize
   */
  function handleResize() {
    // Close mobile nav on desktop
    if (window.innerWidth > 991 && isMobileNavOpen) {
      closeMobileNav();
    }
  }

  /**
   * Check initial scroll position
   */
  function checkScrollPosition() {
    if (window.scrollY > config.scrollThreshold) {
      header.classList.add('header--scrolled');
      isScrolled = true;
    }
  }

  /**
   * Open mobile navigation
   */
  function openMobileNav() {
    if (!mobileNav) return;

    mobileNav.classList.add('mobile-nav--open');
    if (mobileOverlay) {
      mobileOverlay.classList.add('mobile-nav-overlay--visible');
    }
    document.body.style.overflow = 'hidden';
    isMobileNavOpen = true;

    // Focus trap
    const firstFocusable = mobileNav.querySelector('a, button');
    if (firstFocusable) {
      firstFocusable.focus();
    }
  }

  /**
   * Close mobile navigation
   */
  function closeMobileNav() {
    if (!mobileNav) return;

    mobileNav.classList.remove('mobile-nav--open');
    if (mobileOverlay) {
      mobileOverlay.classList.remove('mobile-nav-overlay--visible');
    }
    document.body.style.overflow = '';
    isMobileNavOpen = false;

    // Return focus to toggle button
    if (mobileToggle) {
      mobileToggle.focus();
    }
  }

  /**
   * Toggle mobile dropdown
   */
  function toggleMobileDropdown(e) {
    e.preventDefault();
    const dropdown = e.currentTarget.closest('.mobile-nav__dropdown');
    const content = dropdown.querySelector('.mobile-nav__dropdown-content');
    const isOpen = dropdown.classList.contains('mobile-nav__dropdown--open');

    // Close other dropdowns
    mobileDropdowns.forEach(d => {
      if (d !== dropdown) {
        d.classList.remove('mobile-nav__dropdown--open');
        const c = d.querySelector('.mobile-nav__dropdown-content');
        if (c) c.style.maxHeight = null;
      }
    });

    // Toggle current dropdown
    if (isOpen) {
      dropdown.classList.remove('mobile-nav__dropdown--open');
      content.style.maxHeight = null;
    } else {
      dropdown.classList.add('mobile-nav__dropdown--open');
      content.style.maxHeight = content.scrollHeight + 'px';
    }
  }

  /**
   * Show mega menu
   */
  function showMegaMenu(item) {
    item.classList.add('nav__item--active');
    const megaMenu = item.querySelector('.mega-menu');
    if (megaMenu) {
      megaMenu.classList.add('mega-menu--visible');
    }
  }

  /**
   * Hide mega menu
   */
  function hideMegaMenu(item) {
    item.classList.remove('nav__item--active');
    const megaMenu = item.querySelector('.mega-menu');
    if (megaMenu) {
      megaMenu.classList.remove('mega-menu--visible');
    }
  }

  /**
   * Hide all mega menus
   */
  function hideAllMegaMenus() {
    megaMenuItems.forEach(item => {
      hideMegaMenu(item);
    });
  }

  // Public API
  return {
    init: init,
    openMobileNav: openMobileNav,
    closeMobileNav: closeMobileNav
  };
})();

// Export for module usage
if (typeof module !== 'undefined' && module.exports) {
  module.exports = Navigation;
}
