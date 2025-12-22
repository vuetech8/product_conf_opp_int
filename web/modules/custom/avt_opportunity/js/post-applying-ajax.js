/**
 * @file
 * AJAX functionality for Post Applying For fields.
 */

(function ($, Drupal) {
  'use strict';

  Drupal.behaviors.postApplyingAjax = {
    attach: function (context, settings) {
      // Handle post applying for field change
      $('select[name="post_applying_for"]', context).once('post-applying').on('change', function () {
        var postId = $(this).val();
        
        if (!postId) {
          return;
        }

        // Show loading message
        var $deptWrapper = $('#avt-department-wrapper');
        if ($deptWrapper.length) {
          $deptWrapper.prepend('<div class="ajax-progress ajax-progress-throbber"><div class="throbber">&nbsp;</div></div>');
        }
      });

      // Handle department field change
      $('select[name="department_applying_to"]', context).once('department-applying').on('change', function () {
        var deptId = $(this).val();
        
        if (!deptId) {
          return;
        }

        // Show loading message
        var $facultyWrapper = $('#avt-faculty-wrapper');
        if ($facultyWrapper.length) {
          $facultyWrapper.prepend('<div class="ajax-progress ajax-progress-throbber"><div class="throbber">&nbsp;</div></div>');
        }
      });

      // Remove loading indicators after AJAX completes
      $(document).ajaxComplete(function() {
        $('.ajax-progress-throbber').remove();
      });
    }
  };

})(jQuery, Drupal);
