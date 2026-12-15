/**
 * UrbanCart — Lightweight Vanilla JavaScript
 * Handles mobile navigation toggle, quantity steppers, confirm dialogs, and alert dismissal.
 */

document.addEventListener('DOMContentLoaded', () => {
  // 1. Mobile navigation menu toggle
  const navToggle = document.getElementById('navToggle');
  const mainNav = document.getElementById('mainNav');
  if (navToggle && mainNav) {
    navToggle.addEventListener('click', () => {
      mainNav.classList.toggle('open');
    });
  }

  // 2. Dismissible flash alerts
  document.querySelectorAll('.alert').forEach((alertEl) => {
    const closeBtn = alertEl.querySelector('.alert-close');
    if (closeBtn) {
      closeBtn.addEventListener('click', () => alertEl.remove());
    }
    if (alertEl.dataset.autoDismiss === 'true') {
      setTimeout(() => {
        alertEl.style.transition = 'opacity 0.4s ease';
        alertEl.style.opacity = '0';
        setTimeout(() => alertEl.remove(), 400);
      }, 4500);
    }
  });

  // 3. Quantity +/- buttons on product details and cart pages
  document.querySelectorAll('.qty-control').forEach((wrapper) => {
    const input = wrapper.querySelector('input[type="number"]');
    const decBtn = wrapper.querySelector('[data-qty="dec"]');
    const incBtn = wrapper.querySelector('[data-qty="inc"]');

    if (!input) return;

    if (decBtn) {
      decBtn.addEventListener('click', () => {
        const min = parseInt(input.min || '1', 10);
        const current = parseInt(input.value || '1', 10);
        if (current > min) {
          input.value = String(current - 1);
        }
      });
    }

    if (incBtn) {
      incBtn.addEventListener('click', () => {
        const max = parseInt(input.max || '99', 10);
        const current = parseInt(input.value || '1', 10);
        if (current < max) {
          input.value = String(current + 1);
        }
      });
    }
  });

  // 4. Confirmation dialog for delete/destructive forms
  document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      const msg = form.dataset.confirm || 'Are you sure you want to proceed?';
      if (!window.confirm(msg)) {
        event.preventDefault();
      }
    });
  });
});
