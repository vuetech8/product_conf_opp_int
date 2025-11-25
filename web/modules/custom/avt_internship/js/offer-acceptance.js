/**
 * @file
 * JavaScript for offer acceptance page interactions.
 */

(function ($, Drupal) {
  'use strict';

  Drupal.behaviors.offerAcceptance = {
    attach: function (context, settings) {
      // Add loading indicators
      $('.btn-accept, .btn-reject', context).once('offer-actions').on('click', function() {
        $(this).addClass('processing');
      });

      // Countdown timer for expiry
      const expiresAt = $('.expires-at-timestamp').data('timestamp');
      if (expiresAt) {
        updateCountdown(expiresAt);
        setInterval(function() {
          updateCountdown(expiresAt);
        }, 60000); // Update every minute
      }

      // Keyboard shortcuts
      $(document, context).once('keyboard-shortcuts').on('keydown', function(e) {
        // ESC to close modals
        if (e.key === 'Escape') {
          $('.modal').hide();
        }
      });

      // Click outside modal to close
      $('.modal', context).once('modal-close').on('click', function(e) {
        if ($(e.target).hasClass('modal')) {
          $(this).hide();
        }
      });
    }
  };

  function updateCountdown(expiresAt) {
    const now = Math.floor(Date.now() / 1000);
    const remaining = expiresAt - now;
    
    if (remaining <= 0) {
      $('.countdown').text('Expired').addClass('expired');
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

    $('.countdown').text(countdownText);
  }

})(jQuery, Drupal);
