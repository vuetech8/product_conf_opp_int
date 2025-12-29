/**
 * @file
 * Payment verification form JavaScript.
 */

(function ($, Drupal, once) {
  'use strict';

  Drupal.behaviors.paymentVerification = {
    attach: function (context, settings) {
      // Handle decision radio button change
      $(once('payment-decision', 'input[name="decision"]', context)).on('change', function () {
        var $form = $(this).closest('form');
        var reasonGroup = $form.find('.rejection-reason-group');
        var reasonTextarea = reasonGroup.find('textarea');
        
        if ($(this).val() === 'rejected') {
          reasonGroup.slideDown(200);
          reasonTextarea.prop('required', true);
        } else {
          reasonGroup.slideUp(200);
          reasonTextarea.prop('required', false).val('');
        }
        
        // Highlight selected decision option
        $(this).closest('.decision-option').addClass('selected')
          .siblings('.decision-option').removeClass('selected');
      });

      // Form validation before submit
      $(once('payment-form', 'form.payment-verify-form', context)).on('submit', function (e) {
        var $form = $(this);
        var decision = $form.find('input[name="decision"]:checked').val();
        
        if (!decision) {
          e.preventDefault();
          alert('Please select a decision (Approve or Reject)');
          return false;
        }
        
        if (decision === 'rejected') {
          var reason = $form.find('textarea[name="rejection_reason"]').val().trim();
          if (!reason) {
            e.preventDefault();
            alert('Please provide a rejection reason');
            $form.find('textarea[name="rejection_reason"]').focus();
            return false;
          }
        }
        
        // Confirm action
        var confirmMsg = decision === 'approved' 
          ? 'Are you sure you want to APPROVE this payment?' 
          : 'Are you sure you want to REJECT this payment?';
        
        if (!confirm(confirmMsg)) {
          e.preventDefault();
          return false;
        }
        
        // Disable button to prevent double submission
        $form.find('.btn-submit-verification').prop('disabled', true).text('Processing...');
        
        return true;
      });
    }
  };

})(jQuery, Drupal, once);
