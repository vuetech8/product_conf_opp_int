/**
 * @file
 * JavaScript for Post Configuration Form - Faculty filtering and selection.
 */

(function ($, Drupal, once) {
  'use strict';

  /**
   * Faculty search and selection behavior.
   */
  Drupal.behaviors.postConfigFacultyFilter = {
    attach: function (context, settings) {
      // Initialize search functionality
      once('faculty-search', '#faculty-search-input', context).forEach(function (searchInput) {
        $(searchInput).on('keyup', function () {
          var searchTerm = $(this).val().toLowerCase();
          var $checkboxes = $('.faculty-checkboxes-wrapper .form-item');
          var visibleCount = 0;

          $checkboxes.each(function () {
            var $item = $(this);
            var labelText = $item.find('label').text().toLowerCase();
            
            if (labelText.indexOf(searchTerm) > -1) {
              $item.show();
              visibleCount++;
            } else {
              $item.hide();
            }
          });

          // Show/hide no results message
          var $noResults = $('#faculty-no-search-results');
          if (visibleCount === 0 && searchTerm !== '') {
            if ($noResults.length === 0) {
              $('.faculty-checkboxes-wrapper').append(
                '<div id="faculty-no-search-results" style="padding: 20px; text-align: center; color: #6c757d;">' +
                'No faculty found matching "' + searchTerm + '"' +
                '</div>'
              );
            }
          } else {
            $noResults.remove();
          }
        });
      });

      // Select all visible functionality
      once('faculty-select-all', '#faculty-select-all', context).forEach(function (btn) {
        $(btn).on('click', function (e) {
          e.preventDefault();
          $('.faculty-checkboxes-wrapper .form-item:visible input[type="checkbox"]').prop('checked', true);
          updateSelectedCount();
        });
      });

      // Deselect all functionality
      once('faculty-deselect-all', '#faculty-deselect-all', context).forEach(function (btn) {
        $(btn).on('click', function (e) {
          e.preventDefault();
          $('.faculty-checkboxes-wrapper input[type="checkbox"]').prop('checked', false);
          updateSelectedCount();
        });
      });

      // Update count on checkbox change
      once('faculty-checkbox-change', '.faculty-checkboxes-wrapper', context).forEach(function (wrapper) {
        $(wrapper).on('change', 'input[type="checkbox"]', function () {
          updateSelectedCount();
        });
      });

      // Initial count update
      updateSelectedCount();

      /**
       * Update the selected faculty count display.
       */
      function updateSelectedCount() {
        var $countSpan = $('#selected-count-number');
        if ($countSpan.length) {
          var selectedCount = $('.faculty-checkboxes-wrapper input[type="checkbox"]:checked').length;
          $countSpan.text(selectedCount);
          
          // Update styling based on selection
          var $countWrapper = $('#faculty-selected-count');
          if (selectedCount > 0) {
            $countWrapper.css('background', '#d4edda');
          } else {
            $countWrapper.css('background', '#e3f2fd');
          }
        }
      }
    }
  };

})(jQuery, Drupal, once);
