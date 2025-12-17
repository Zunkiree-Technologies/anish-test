/**
 * Prime Tiles - Admin Authentication
 * Handles login, logout, and session management
 */

const Auth = (function() {
  'use strict';

  const TOKEN_KEY = 'admin_token';
  const USER_KEY = 'admin_user';

  /**
   * Login user
   */
  async function login(username, password, remember = false) {
    try {
      const response = await API.post('auth/login', { username, password });

      if (response.success && response.data && response.data.token) {
        // Store token
        if (remember) {
          localStorage.setItem(TOKEN_KEY, response.data.token);
          localStorage.setItem(USER_KEY, JSON.stringify(response.data.user));
        } else {
          sessionStorage.setItem(TOKEN_KEY, response.data.token);
          sessionStorage.setItem(USER_KEY, JSON.stringify(response.data.user));
        }

        return { success: true };
      }

      return { success: false, message: response.message || 'Login failed' };
    } catch (error) {
      console.error('Login error:', error);
      return { success: false, message: 'Login failed. Please try again.' };
    }
  }

  /**
   * Logout user
   */
  async function logout() {
    try {
      await API.post('auth/logout');
    } catch (error) {
      console.error('Logout error:', error);
    }

    // Clear storage
    localStorage.removeItem(TOKEN_KEY);
    localStorage.removeItem(USER_KEY);
    sessionStorage.removeItem(TOKEN_KEY);
    sessionStorage.removeItem(USER_KEY);

    // Redirect to login
    window.location.href = 'login.html';
  }

  /**
   * Check if user is logged in
   */
  function isLoggedIn() {
    return !!(getToken());
  }

  /**
   * Get stored token
   */
  function getToken() {
    return localStorage.getItem(TOKEN_KEY) || sessionStorage.getItem(TOKEN_KEY);
  }

  /**
   * Get current user
   */
  function getUser() {
    const userStr = localStorage.getItem(USER_KEY) || sessionStorage.getItem(USER_KEY);
    if (userStr) {
      try {
        return JSON.parse(userStr);
      } catch (e) {
        return null;
      }
    }
    return null;
  }

  /**
   * Verify token with server
   */
  async function verify() {
    if (!getToken()) {
      return false;
    }

    try {
      const response = await API.get('auth/me');
      return response.success;
    } catch (error) {
      return false;
    }
  }

  /**
   * Require authentication (redirect if not logged in)
   */
  function requireAuth() {
    if (!isLoggedIn()) {
      window.location.href = 'login.html';
      return false;
    }
    return true;
  }

  /**
   * Update stored user data
   */
  function updateUser(userData) {
    const isRemembered = !!localStorage.getItem(TOKEN_KEY);
    const storage = isRemembered ? localStorage : sessionStorage;
    storage.setItem(USER_KEY, JSON.stringify(userData));
  }

  // Public API
  return {
    login,
    logout,
    isLoggedIn,
    getToken,
    getUser,
    verify,
    requireAuth,
    updateUser,
  };
})();

// Export for module usage
if (typeof module !== 'undefined' && module.exports) {
  module.exports = Auth;
}
