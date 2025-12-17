/**
 * Prime Tiles - Admin API Client
 * Handles all API requests for the admin dashboard
 */

const API = (function() {
  'use strict';

  const BASE_URL = '../api';

  /**
   * Make an API request
   */
  async function request(endpoint, options = {}) {
    const url = `${BASE_URL}/${endpoint}`;

    const defaultOptions = {
      headers: {
        'Content-Type': 'application/json',
      },
    };

    // Add auth token if available
    const token = localStorage.getItem('admin_token');
    if (token) {
      defaultOptions.headers['Authorization'] = `Bearer ${token}`;
    }

    const config = {
      ...defaultOptions,
      ...options,
      headers: {
        ...defaultOptions.headers,
        ...options.headers,
      },
    };

    // Convert body to JSON if it's an object
    if (config.body && typeof config.body === 'object' && !(config.body instanceof FormData)) {
      config.body = JSON.stringify(config.body);
    }

    // For FormData, remove Content-Type header
    if (config.body instanceof FormData) {
      delete config.headers['Content-Type'];
    }

    try {
      const response = await fetch(url, config);
      const data = await response.json();

      // Handle unauthorized (token expired)
      if (response.status === 401) {
        localStorage.removeItem('admin_token');
        localStorage.removeItem('admin_user');
        window.location.href = 'login.html';
        return { success: false, message: 'Session expired' };
      }

      return data;
    } catch (error) {
      console.error('API Error:', error);
      throw error;
    }
  }

  /**
   * GET request
   */
  function get(endpoint, params = {}) {
    const queryString = new URLSearchParams(params).toString();
    const url = queryString ? `${endpoint}?${queryString}` : endpoint;
    return request(url, { method: 'GET' });
  }

  /**
   * POST request
   */
  function post(endpoint, data = {}) {
    return request(endpoint, {
      method: 'POST',
      body: data,
    });
  }

  /**
   * PUT request
   */
  function put(endpoint, data = {}) {
    return request(endpoint, {
      method: 'PUT',
      body: data,
    });
  }

  /**
   * PATCH request
   */
  function patch(endpoint, data = {}) {
    return request(endpoint, {
      method: 'PATCH',
      body: data,
    });
  }

  /**
   * DELETE request
   */
  function del(endpoint) {
    return request(endpoint, { method: 'DELETE' });
  }

  /**
   * Upload file
   */
  function upload(endpoint, file, additionalData = {}) {
    const formData = new FormData();
    formData.append('file', file);

    for (const key in additionalData) {
      formData.append(key, additionalData[key]);
    }

    return request(endpoint, {
      method: 'POST',
      body: formData,
    });
  }

  // Public API
  return {
    get,
    post,
    put,
    patch,
    delete: del,
    upload,
    request,
  };
})();

// Export for module usage
if (typeof module !== 'undefined' && module.exports) {
  module.exports = API;
}
