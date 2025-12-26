/**
 * @file
 * Quick review functionality for reviewer abstract list.
 */

(function ($, Drupal) {
  'use strict';

  Drupal.behaviors.reviewerQuickReview = {
    attach: function (context, settings) {
      // Initialize modal triggers - use simple class check to prevent duplicate handlers
      $('[data-bs-toggle="modal"]', context).each(function() {
        if ($(this).hasClass('modal-initialized')) {
          return;
        }
        $(this).addClass('modal-initialized');
        
        $(this).on('click', function(e) {
          e.preventDefault();
          var target = $(this).attr('data-bs-target');
          var modalEl = document.querySelector(target);
          
          if (!modalEl) return;
          
          // Try Bootstrap 5 first
          if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
            var modal = new bootstrap.Modal(modalEl);
            modal.show();
          } 
          // Fallback to jQuery modal if Bootstrap not available
          else if ($.fn.modal) {
            $(target).modal('show');
          }
          // Last resort: show with display block
          else {
            $(target).css('display', 'block').addClass('show');
            $('body').append('<div class="modal-backdrop fade show"></div>');
          }
        });
      });
      
      // Handle modal close buttons
      $('.modal .btn-close, .modal [data-bs-dismiss="modal"]', context).each(function() {
        if ($(this).hasClass('close-initialized')) {
          return;
        }
        $(this).addClass('close-initialized');
        
        $(this).on('click', function() {
          var modal = $(this).closest('.modal');
          modal.css('display', 'none').removeClass('show');
          $('.modal-backdrop').remove();
        });
      });
    }
  };

  /**
   * Submit quick review (Accept/Reject).
   */
  window.submitQuickReview = function(button) {
    const reviewId = button.getAttribute('data-review-id');
    const recommendation = button.getAttribute('data-recommendation');
    const abstractTitle = button.getAttribute('data-abstract-title');
    
    if (!confirm('Are you sure you want to ' + recommendation + ' the abstract "' + abstractTitle + '"?\n\nThis will submit your review with minimal details.')) {
      return;
    }
    
    button.disabled = true;
    const originalHTML = button.innerHTML;
    button.innerHTML = '⏳ Submitting...';
    
    // Submit via AJAX
    fetch('/reviewer/quick-review/' + reviewId, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
      },
      body: JSON.stringify({
        recommendation: recommendation
      })
    })
    .then(response => response.json())
    .then(data => {
      if (data.success) {
        alert('✅ Review submitted successfully!');
        location.reload();
      } else {
        alert('❌ Error: ' + (data.message || 'Failed to submit review'));
        button.disabled = false;
        button.innerHTML = originalHTML;
      }
    })
    .catch(error => {
      console.error('Error:', error);
      alert('❌ Error submitting review. Please try again.');
      button.disabled = false;
      button.innerHTML = originalHTML;
    });
  };

})(jQuery, Drupal, drupalSettings);
