/**
 * Prime Tiles - Admin Dashboard Main Script
 * Common functionality for admin pages
 */

const Admin = (function() {
  'use strict';

  /**
   * Initialize admin dashboard
   */
  function init() {
    // Check authentication
    if (!Auth.requireAuth()) {
      return;
    }

    // Initialize components
    initSidebar();
    initUser();
    initToasts();
    initModals();
    initConfirmDialogs();
  }

  /**
   * Initialize sidebar
   */
  function initSidebar() {
    const sidebar = document.querySelector('.admin-sidebar');
    const toggle = document.querySelector('.admin-header__toggle');
    const overlay = document.querySelector('.admin-sidebar-overlay');

    if (toggle) {
      toggle.addEventListener('click', () => {
        sidebar.classList.toggle('admin-sidebar--open');
        if (overlay) {
          overlay.classList.toggle('admin-sidebar-overlay--visible');
        }
      });
    }

    if (overlay) {
      overlay.addEventListener('click', () => {
        sidebar.classList.remove('admin-sidebar--open');
        overlay.classList.remove('admin-sidebar-overlay--visible');
      });
    }

    // Mark current page as active
    const currentPage = window.location.pathname.split('/').pop() || 'index.html';
    const navLinks = document.querySelectorAll('.admin-nav__link');

    navLinks.forEach(link => {
      const href = link.getAttribute('href');
      if (href === currentPage || (currentPage === '' && href === 'index.html')) {
        link.classList.add('admin-nav__link--active');
      }
    });
  }

  /**
   * Initialize user display
   */
  function initUser() {
    const user = Auth.getUser();
    if (!user) return;

    const avatarEl = document.querySelector('.admin-header__avatar');
    const nameEl = document.querySelector('.admin-header__name');

    if (avatarEl && user.username) {
      avatarEl.textContent = user.username.charAt(0).toUpperCase();
    }

    if (nameEl && user.username) {
      nameEl.textContent = user.username;
    }

    // Logout button
    const logoutBtn = document.querySelector('[data-logout]');
    if (logoutBtn) {
      logoutBtn.addEventListener('click', (e) => {
        e.preventDefault();
        Auth.logout();
      });
    }
  }

  /**
   * Toast notification system
   */
  let toastContainer = null;

  function initToasts() {
    toastContainer = document.querySelector('.toast-container');
    if (!toastContainer) {
      toastContainer = document.createElement('div');
      toastContainer.className = 'toast-container';
      document.body.appendChild(toastContainer);
    }
  }

  function showToast(message, type = 'info', title = '', duration = 4000) {
    if (!toastContainer) initToasts();

    const icons = {
      success: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>',
      error: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>',
      warning: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>',
      info: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>'
    };

    const toast = document.createElement('div');
    toast.className = `toast toast--${type}`;
    toast.innerHTML = `
      <span class="toast__icon">${icons[type] || icons.info}</span>
      <div class="toast__content">
        ${title ? `<div class="toast__title">${title}</div>` : ''}
        <div class="toast__message">${message}</div>
      </div>
      <button class="toast__close">&times;</button>
    `;

    // Close button
    toast.querySelector('.toast__close').addEventListener('click', () => {
      removeToast(toast);
    });

    toastContainer.appendChild(toast);

    // Auto remove
    if (duration > 0) {
      setTimeout(() => removeToast(toast), duration);
    }

    return toast;
  }

  function removeToast(toast) {
    toast.style.opacity = '0';
    toast.style.transform = 'translateX(100%)';
    setTimeout(() => {
      if (toast.parentNode) {
        toast.parentNode.removeChild(toast);
      }
    }, 300);
  }

  /**
   * Modal system
   */
  function initModals() {
    document.querySelectorAll('[data-modal-close]').forEach(btn => {
      btn.addEventListener('click', () => {
        const modal = btn.closest('.modal-overlay');
        if (modal) {
          closeModal(modal);
        }
      });
    });

    // Close modal on overlay click
    document.querySelectorAll('.modal-overlay').forEach(overlay => {
      overlay.addEventListener('click', (e) => {
        if (e.target === overlay) {
          closeModal(overlay);
        }
      });
    });

    // Close modal on escape key
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        const openModal = document.querySelector('.modal-overlay--visible');
        if (openModal) {
          closeModal(openModal);
        }
      }
    });
  }

  function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
      modal.classList.add('modal-overlay--visible');
      document.body.style.overflow = 'hidden';
    }
  }

  function closeModal(modal) {
    if (typeof modal === 'string') {
      modal = document.getElementById(modal);
    }
    if (modal) {
      modal.classList.remove('modal-overlay--visible');
      document.body.style.overflow = '';
    }
  }

  /**
   * Confirm dialog
   */
  let confirmDialog = null;
  let confirmCallback = null;

  function initConfirmDialogs() {
    confirmDialog = document.getElementById('confirm-dialog');
    if (!confirmDialog) {
      // Create confirm dialog
      confirmDialog = document.createElement('div');
      confirmDialog.id = 'confirm-dialog';
      confirmDialog.className = 'modal-overlay';
      confirmDialog.innerHTML = `
        <div class="modal" style="max-width: 400px;">
          <div class="modal__header">
            <h3 class="modal__title" id="confirm-title">Confirm</h3>
            <button class="modal__close" data-modal-close>&times;</button>
          </div>
          <div class="modal__body">
            <p id="confirm-message">Are you sure?</p>
          </div>
          <div class="modal__footer">
            <button class="btn btn--secondary" data-modal-close>Cancel</button>
            <button class="btn btn--danger" id="confirm-btn">Delete</button>
          </div>
        </div>
      `;
      document.body.appendChild(confirmDialog);

      // Bind events
      confirmDialog.querySelector('[data-modal-close]').addEventListener('click', () => {
        closeModal(confirmDialog);
        confirmCallback = null;
      });

      confirmDialog.querySelector('#confirm-btn').addEventListener('click', () => {
        if (confirmCallback) {
          confirmCallback();
        }
        closeModal(confirmDialog);
        confirmCallback = null;
      });
    }
  }

  function confirm(message, callback, options = {}) {
    if (!confirmDialog) initConfirmDialogs();

    const title = options.title || 'Confirm';
    const btnText = options.btnText || 'Delete';
    const btnClass = options.btnClass || 'btn--danger';

    confirmDialog.querySelector('#confirm-title').textContent = title;
    confirmDialog.querySelector('#confirm-message').textContent = message;

    const btn = confirmDialog.querySelector('#confirm-btn');
    btn.textContent = btnText;
    btn.className = `btn ${btnClass}`;

    confirmCallback = callback;
    openModal('confirm-dialog');
  }

  /**
   * Loading overlay
   */
  function showLoading() {
    let overlay = document.querySelector('.loading-overlay');
    if (!overlay) {
      overlay = document.createElement('div');
      overlay.className = 'loading-overlay';
      overlay.innerHTML = '<div class="loading-spinner"></div>';
      document.body.appendChild(overlay);
    }
    overlay.style.display = 'flex';
  }

  function hideLoading() {
    const overlay = document.querySelector('.loading-overlay');
    if (overlay) {
      overlay.style.display = 'none';
    }
  }

  /**
   * Format date
   */
  function formatDate(dateStr, format = 'short') {
    const date = new Date(dateStr);
    const options = {
      short: { year: 'numeric', month: 'short', day: 'numeric' },
      long: { year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit' },
      time: { hour: '2-digit', minute: '2-digit' },
    };

    return date.toLocaleDateString('en-US', options[format] || options.short);
  }

  /**
   * Truncate text
   */
  function truncate(str, length = 50) {
    if (!str) return '';
    return str.length > length ? str.substring(0, length) + '...' : str;
  }

  /**
   * Debounce function
   */
  function debounce(func, wait) {
    let timeout;
    return function(...args) {
      clearTimeout(timeout);
      timeout = setTimeout(() => func.apply(this, args), wait);
    };
  }

  // Public API
  return {
    init,
    showToast,
    openModal,
    closeModal,
    confirm,
    showLoading,
    hideLoading,
    formatDate,
    truncate,
    debounce,
  };
})();

// Initialize on DOM ready
document.addEventListener('DOMContentLoaded', Admin.init);

// Export for module usage
if (typeof module !== 'undefined' && module.exports) {
  module.exports = Admin;
}
