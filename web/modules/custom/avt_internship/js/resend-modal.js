/**
 * @file
 * JavaScript for resend modal functionality.
 */

(function ($, Drupal) {
  'use strict';

  Drupal.behaviors.resendModal = {
    attach: function (context, settings) {
      // Form validation
      $('#resend-form', context).once('resend-form').on('submit', function(e) {
        const reason = $('#resend-reason').val();
        
        if (!reason) {
          e.preventDefault();
          alert('Please select a reason for resending.');
          return false;
        }

        // Disable submit button to prevent double submission
        $(this).find('button[type="submit"]').prop('disabled', true);
      });

      // Reset form when modal closes
      $('.close-modal', context).once('close-modal').on('click', function() {
        $('#resend-form')[0].reset();
        $('.loading').hide();
        $('.modal-actions').show();
        $('#resend-form button[type="submit"]').prop('disabled', false);
      });

      // Add confirmation before resending
      $('#resend-form', context).once('confirm-resend').on('submit', function(e) {
        const reason = $('#resend-reason option:selected').text();
        if (!confirm('Resend offer letter? Reason: ' + reason)) {
          e.preventDefault();
          return false;
        }
      });
    }
  };

})(jQuery, Drupal);
