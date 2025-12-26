/**
 * @file
 * AJAX functionality for Post Applying For fields.
 * Uses field names from drupalSettings.avtOpportunity.fieldMapping
 */

(function ($, Drupal, once) {
  'use strict';

  Drupal.behaviors.postApplyingAjax = {
    attach: function (context, settings) {
      // Get configured field names from settings
      var fieldMapping = settings.avtOpportunity?.fieldMapping || {};
      var postField = fieldMapping.postField || 'post_applying_for';
      var deptField = fieldMapping.departmentField || 'department_applying_to';
      
      // Handle post field change
      var postSelector = 'select[name="' + postField + '"]';
      once('post-applying', postSelector, context).forEach(function (element) {
        $(element).on('change', function () {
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
      });

      // Handle department field change
      var deptSelector = 'select[name="' + deptField + '"]';
      once('department-applying', deptSelector, context).forEach(function (element) {
        $(element).on('change', function () {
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
      });

      // Remove loading indicators after AJAX completes
      $(document).ajaxComplete(function() {
        $('.ajax-progress-throbber').remove();
      });
    }
  };

})(jQuery, Drupal, once);
