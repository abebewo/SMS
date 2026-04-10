/**
 * assets/js/app.js
 * Core frontend utilities - IIFE wrapped, zero global pollution
 */
(function () {
  'use strict';

  document.addEventListener('DOMContentLoaded', () => {
    initApp();
  });

  function initApp() {
    setupGlobalEventDelegation();
    setupFormValidation();
    console.log('✅ SchoolMS Frontend initialized');
  }

  function setupGlobalEventDelegation() {
    document.body.addEventListener('click', (e) => {
      // Delete confirmation
      const deleteBtn = e.target.closest('.btn-delete');
      if (deleteBtn) {
        e.preventDefault();
        const url = deleteBtn.dataset.url || deleteBtn.getAttribute('href');
        const id = deleteBtn.dataset.id || 'unknown';
        if (confirm(`Delete record #${id}? This cannot be undone.`)) {
          handleDeleteRequest(url, id);
        }
      }
      // Logout confirmation
      const logoutLink = e.target.closest('.btn-logout');
      if (logoutLink) {
        e.preventDefault();
        if (confirm('Logout?')) {
          window.location.href = logoutLink.getAttribute('href');
        }
      }
    });
  }

  function setupFormValidation() {
    document.querySelectorAll('form[data-validate]').forEach(form => {
      form.addEventListener('submit', (e) => {
        const required = form.querySelectorAll('[required]');
        let valid = true;
        required.forEach(field => {
          if (!field.value.trim()) {
            valid = false;
            field.classList.add('input-error');
          } else {
            field.classList.remove('input-error');
          }
        });
        if (!valid) {
          e.preventDefault();
          showAlert('Please fill all required fields.', 'error');
        }
      });
      form.querySelectorAll('[required]').forEach(field => {
        field.addEventListener('input', () => field.classList.remove('input-error'));
      });
    });
  }

  async function handleDeleteRequest(url, id) {
    try {
      const res = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=delete&id=${encodeURIComponent(id)}`
      });
      const data = await res.json();
      if (data.success) {
        showAlert(data.message || 'Deleted successfully', 'success');
        setTimeout(() => location.reload(), 1500);
      } else {
        showAlert(data.message || 'Delete failed', 'error');
      }
    } catch (err) {
      console.error('Delete error:', err);
      showAlert('Network error. Try again.', 'error');
    }
  }

  // Expose safe utilities
  window.SMS = window.SMS || {};
  window.SMS.showAlert = function(message, type = 'success') {
    const existing = document.querySelector('.js-alert');
    if (existing) existing.remove();
    const alert = document.createElement('div');
    alert.className = `alert alert-${type} js-alert`;
    alert.textContent = message;
    const target = document.querySelector('main') || document.body;
    target.prepend(alert);
    setTimeout(() => alert.remove(), 5000);
  };

  function showAlert(message, type) {
    window.SMS.showAlert(message, type);
  }
})();