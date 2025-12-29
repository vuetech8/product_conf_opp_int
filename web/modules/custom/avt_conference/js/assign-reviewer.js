(function ($, Drupal, once) {
  "use strict";

  Drupal.behaviors.assignReviewerForm = {
    attach: function (context, settings) {
      console.log('🎯 AssignReviewerForm behavior attached!');
      console.log('Bootstrap available:', typeof bootstrap !== 'undefined');
      console.log('Modals found:', $('.modal').length);
      
      // Ensure Bootstrap modals work properly with Drupal AJAX
      once('review-modal', '.modal', context).forEach(function(el) {
        var $modal = $(el);
        console.log('Initializing modal:', $modal.attr('id'));
        
        // Ensure modal can be triggered
        $modal.on('show.bs.modal', function (e) {
          console.log('✅ Opening review modal:', $modal.attr('id'));
        });
        
        // Clean up backdrop on close
        $modal.on('hidden.bs.modal', function (e) {
          $('.modal-backdrop').remove();
          $('body').removeClass('modal-open');
        });
      });

      // Handle view review link clicks with detailed debugging
      once('review-btn', '.view-review-btn', context).forEach(function(el) {
        $(el).on('click', function(e) {
          e.preventDefault();
          e.stopPropagation();
          
          var $btn = $(this);
          var targetModal = $btn.attr('data-bs-target');
          var reviewId = $btn.attr('data-review-id');
          
          console.log('🔍 View Review clicked!');
          console.log('Target:', targetModal);
          console.log('Review ID:', reviewId);
          console.log('Modal exists:', $(targetModal).length > 0);
          console.log('Bootstrap:', typeof bootstrap);
          
          // Try to manually trigger the modal
          if ($(targetModal).length > 0) {
            try {
              var modalEl = document.querySelector(targetModal);
              if (modalEl && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                var modal = new bootstrap.Modal(modalEl);
                modal.show();
                console.log('✅ Modal opened successfully');
              } else {
                console.error('❌ Bootstrap Modal not available');
                alert('Bootstrap Modal not available. Type: ' + typeof bootstrap);
              }
            } catch (err) {
              console.error('❌ Error opening modal:', err);
              alert('Error: ' + err.message);
            }
          } else {
            console.error('❌ Modal not found:', targetModal);
            alert('Modal not found: ' + targetModal);
          }
          
          return false;
        });
      });

      // Prevent form submission when clicking modal buttons
      once('modal-close', '.modal .btn-close, .modal button[data-bs-dismiss="modal"]', context).forEach(function(el) {
        $(el).on('click', function(e) {
          e.preventDefault();
          var modal = $(this).closest('.modal');
          if (modal.length) {
            var bsModal = bootstrap.Modal.getInstance(modal[0]);
            if (bsModal) {
              bsModal.hide();
            } else {
              modal.modal('hide');
            }
          }
        });
      });

      // Handle AJAX form rebuilds - reinitialize modals
      $(document).on('ajaxComplete', function(event, xhr, settings) {
        if (settings.url && settings.url.indexOf('assign') !== -1) {
          setTimeout(function() {
            // Reinitialize modals after AJAX
            $('.modal').each(function() {
              if (!$(this).hasClass('review-modal-processed')) {
                $(this).addClass('review-modal-processed');
                console.log('Reinitialized modal:', $(this).attr('id'));
              }
            });
          }, 100);
        }
      });
    }
  };
})(jQuery, Drupal, once);
