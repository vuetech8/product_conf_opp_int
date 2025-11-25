/**
 * @file
 * JavaScript for offer manager dashboard.
 */

(function ($, Drupal) {
  'use strict';

  Drupal.behaviors.offerManager = {
    attach: function (context, settings) {
      // Auto-refresh status every 30 seconds
      const submissionId = $('.offer-manager-dashboard').data('submission-id');
      if (submissionId) {
        setInterval(function() {
          refreshOfferStatus(submissionId);
        }, 30000);
      }

      // Confirm before generating/sending
      $('.action-btn[href*="generate"], .action-btn[href*="send"]', context)
        .once('confirm-action')
        .on('click', function(e) {
          const action = $(this).text().trim();
          if (!confirm('Are you sure you want to: ' + action + '?')) {
            e.preventDefault();
          }
        });

      // Copy token to clipboard
      $('.copy-token', context).once('copy-token').on('click', function() {
        const token = $(this).data('token');
        navigator.clipboard.writeText(token).then(function() {
          showNotification('Token copied to clipboard!', 'success');
        });
      });
    }
  };

  function refreshOfferStatus(submissionId) {
    $.ajax({
      url: '/admin/internship/offer-status/' + submissionId,
      method: 'GET',
      dataType: 'json',
      success: function(data) {
        if (data.offer) {
          updateStatusDisplay(data.offer);
        }
      },
      error: function() {
        console.log('Failed to refresh status');
      }
    });
  }

  function updateStatusDisplay(offer) {
    // Update status badge
    $('.status-badge').text(offer.status.toUpperCase())
      .removeClass('status-pending status-accepted status-rejected status-expired')
      .addClass('status-' + offer.status);

    // Update resend count if changed
    if (offer.resend_count !== undefined) {
      $('.info-table tr:contains("Resend Count") .value').text(offer.resend_count);
    }
  }

  function showNotification(message, type) {
    const notification = $('<div class=\"notification notification-' + type + '\">' + message + '</div>');
    $('body').append(notification);
    
    notification.fadeIn(300).delay(3000).fadeOut(300, function() {
      $(this).remove();
    });
  }

})(jQuery, Drupal);
