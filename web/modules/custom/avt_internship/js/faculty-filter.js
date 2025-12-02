/**
 * @file
 * Faculty dashboard application filtering functionality.
 */

(function ($, Drupal) {
  'use strict';

  Drupal.behaviors.facultyApplicationFilter = {
    attach: function (context, settings) {
      // Attach click handlers to stat cards
      $('.clickable-stat-card', context).once('faculty-filter').on('click', function() {
        var $card = $(this);
        var filter = $card.data('filter');
        
        // Update active state
        $('.clickable-stat-card').removeClass('active');
        $card.addClass('active');
        
        // Filter applications
        filterApplications(filter);
        
        // Update title
        updateApplicationsTitle(filter, $card.find('.stat-label').text());
        
        // Scroll to applications table
        $('html, body').animate({
          scrollTop: $('#applications-title').offset().top - 100
        }, 500);
      });

      /**
       * Filter application rows based on status.
       */
      function filterApplications(filter) {
        var $rows = $('.application-row');
        
        if (filter === 'all') {
          // Show all rows
          $rows.show();
        } else if (filter === 'reviewed') {
          // Show all non-pending rows
          $rows.each(function() {
            var status = $(this).data('status');
            if (status === 'pending') {
              $(this).hide();
            } else {
              $(this).show();
            }
          });
        } else {
          // Show only rows matching the specific status
          $rows.each(function() {
            var status = $(this).data('status');
            if (status === filter) {
              $(this).show();
            } else {
              $(this).hide();
            }
          });
        }
        
        // Check if any rows are visible
        var visibleRows = $rows.filter(':visible').length;
        
        // Show/hide "no results" message
        $('.no-filter-results').remove();
        if (visibleRows === 0) {
          var message = '<div class="no-filter-results" style="padding: 40px; text-align: center; background: #f8f9fa; border-radius: 8px; margin: 20px 0;">' +
            '<p style="font-size: 18px; color: #666; margin: 0;">📭 No applications match this filter.</p>' +
            '<p style="color: #999; margin-top: 10px;">Try selecting a different category above.</p>' +
            '</div>';
          $('.applications-table-wrapper').after(message);
          $('.applications-table-wrapper').hide();
        } else {
          $('.applications-table-wrapper').show();
        }
      }

      /**
       * Update the applications section title.
       */
      function updateApplicationsTitle(filter, label) {
        var $title = $('#applications-title');
        var emoji = '📋';
        var text = 'Submitted Applications';
        
        if (filter === 'all') {
          emoji = '📋';
          text = 'All Submitted Applications';
        } else if (filter === 'pending') {
          emoji = '⏳';
          text = 'Pending Review Applications';
        } else if (filter === 'reviewed') {
          emoji = '✅';
          text = 'Reviewed Applications';
        } else if (filter === 'approved' || filter === 'accept') {
          emoji = '✅';
          text = 'Accepted Applications';
        } else if (filter === 'rejected' || filter === 'reject') {
          emoji = '❌';
          text = 'Rejected Applications';
        } else {
          emoji = '📋';
          text = label + ' Applications';
        }
        
        $title.html(emoji + ' ' + text);
      }
    }
  };

})(jQuery, Drupal);
