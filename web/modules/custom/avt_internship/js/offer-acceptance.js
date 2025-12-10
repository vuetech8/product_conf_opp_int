/**
 * @file
 * JavaScript for offer acceptance page interactions.
 * 
 * This file provides additional enhancements like countdown timer.
 * Main functionality is in the template's inline script.
 */

(function () {
  'use strict';

  // Only execute if we're on the offer acceptance page
  if (!document.querySelector('.offer-acceptance-container')) {
    return;
  }

  // Keyboard shortcuts
  document.addEventListener('keydown', function(e) {
    // ESC to close modals
    if (e.key === 'Escape') {
      const modals = document.querySelectorAll('.modal');
      modals.forEach(function(modal) {
        modal.style.display = 'none';
      });
    }
  });

  // Click outside modal to close
  const modals = document.querySelectorAll('.modal');
  modals.forEach(function(modal) {
    modal.addEventListener('click', function(e) {
      if (e.target === modal) {
        modal.style.display = 'none';
      }
    });
  });

  // Countdown timer for expiry (if element exists)
  const expiryElement = document.querySelector('.expires-at-timestamp');
  if (expiryElement) {
    const expiresAt = parseInt(expiryElement.dataset.timestamp);
    if (expiresAt) {
      updateCountdown(expiresAt);
      setInterval(function() {
        updateCountdown(expiresAt);
      }, 60000); // Update every minute
    }
  }

  function updateCountdown(expiresAt) {
    const countdownElement = document.querySelector('.countdown');
    if (!countdownElement) return;

    const now = Math.floor(Date.now() / 1000);
    const remaining = expiresAt - now;
    
    if (remaining <= 0) {
      countdownElement.textContent = 'Expired';
      countdownElement.classList.add('expired');
      return;
    }

    const days = Math.floor(remaining / 86400);
    const hours = Math.floor((remaining % 86400) / 3600);
    const minutes = Math.floor((remaining % 3600) / 60);

    let countdownText = '';
    if (days > 0) {
      countdownText = days + ' day' + (days > 1 ? 's' : '');
    } else if (hours > 0) {
      countdownText = hours + ' hour' + (hours > 1 ? 's' : '') + ' ' + minutes + ' min';
    } else {
      countdownText = minutes + ' minute' + (minutes > 1 ? 's' : '');
    }

    countdownElement.textContent = countdownText;
  }

})();
