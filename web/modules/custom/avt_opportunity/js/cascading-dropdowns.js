/**
 * @file
 * Cascading dropdown functionality for Post -> Department -> Faculty.
 *
 * Filters department and faculty options based on post configuration.
 */

(function ($, Drupal, drupalSettings, once) {
  'use strict';

  Drupal.behaviors.cascadingDropdowns = {
    attach: function (context, settings) {
      // Get configured field names from settings
      var fieldMapping = settings.avtOpportunity?.fieldMapping || {};
      var postField = fieldMapping.postField || 'post_applying_for';
      var deptField = fieldMapping.departmentField || 'department_applying_to';
      var facultyField = fieldMapping.facultyField || 'faculty_mentor';

      // Find the select fields
      var postSelector = 'select[name="' + postField + '"]';
      var deptSelector = 'select[name="' + deptField + '"]';
      var facultySelector = 'select[name="' + facultyField + '"]';

      var $postSelect = $(postSelector, context);
      var $deptSelect = $(deptSelector, context);
      var $facultySelect = $(facultySelector, context);

      // Reset all fields on page load to prevent stale browser-cached values
      once('cascading-reset', 'form.webform-submission-form', context).forEach(function (form) {
        // Reset post to first option (placeholder)
        if ($postSelect.length) {
          $postSelect.val('');
        }
        // Reset department to placeholder
        if ($deptSelect.length) {
          resetSelect($deptSelect, '- Select Department -');
        }
        // Reset faculty to placeholder
        if ($facultySelect.length) {
          resetSelect($facultySelect, '- Select Faculty Mentor -');
        }
        // Hide category-conditional fields on page load
        applyCategoryFieldVisibility(null, null);
      });

      // Process post field - on change, update departments
      once('cascading-post', postSelector, context).forEach(function (element) {
        var $post = $(element);

        $post.on('change', function () {
          var postId = $post.val();

          // Reset department and faculty
          if ($deptSelect.length) {
            $deptSelect.prop('disabled', true);
            loadDepartments(postId, $deptSelect, $facultySelect);
          }

          if ($facultySelect.length) {
            $facultySelect.prop('disabled', true);
            resetSelect($facultySelect, '- Select Faculty Mentor -');
          }
        });
      });

      // Process department field - on change, update faculty
      once('cascading-dept', deptSelector, context).forEach(function (element) {
        var $dept = $(element);

        $dept.on('change', function () {
          var postId = $postSelect.val();
          var deptId = $dept.val();

          if ($facultySelect.length) {
            $facultySelect.prop('disabled', true);
            loadFaculty(postId, deptId, $facultySelect);
          }
        });
      });

      /**
       * Load departments based on selected post.
       */
      function loadDepartments(postId, $deptSelect, $facultySelect) {
        if (!postId) {
          resetSelect($deptSelect, '- Select Department -');
          $deptSelect.prop('disabled', false);
          // Hide category-specific fields when no post selected
          applyCategoryFieldVisibility(null, null);
          return;
        }

        // Show loading
        $deptSelect.html('<option value="">Loading...</option>');

        $.ajax({
          url: drupalSettings.path.baseUrl + 'avt-opportunity/ajax/departments',
          data: { post_id: postId },
          dataType: 'json',
          success: function (response) {
            if (response.success) {
              // Always keep "- Select Department -" placeholder so user can trigger change
              updateSelectOptions($deptSelect, response.options);
              // Make sure placeholder is selected by default
              $deptSelect.val('');
              $deptSelect.prop('disabled', false);
              
              // Apply category-based field visibility
              applyCategoryFieldVisibility(response.category_tid, response.category_name);
            } else {
              resetSelect($deptSelect, '- Error loading departments -');
              $deptSelect.prop('disabled', false);
            }
          },
          error: function () {
            resetSelect($deptSelect, '- Error loading departments -');
            $deptSelect.prop('disabled', false);
          }
        });
      }

      /**
       * Load faculty based on selected post and department.
       */
      function loadFaculty(postId, deptId, $facultySelect) {
        if (!postId) {
          resetSelect($facultySelect, '- Select Faculty Mentor -');
          $facultySelect.prop('disabled', false);
          return;
        }

        // Show loading
        $facultySelect.html('<option value="">Loading...</option>');

        $.ajax({
          url: drupalSettings.path.baseUrl + 'avt-opportunity/ajax/faculty',
          data: { post_id: postId, department_id: deptId },
          dataType: 'json',
          success: function (response) {
            if (response.success) {
              // Always keep "- Select Faculty Mentor -" placeholder
              updateSelectOptions($facultySelect, response.options);
              // Make sure placeholder is selected by default
              $facultySelect.val('');
              $facultySelect.prop('disabled', false);
            } else {
              resetSelect($facultySelect, '- Error loading faculty -');
              $facultySelect.prop('disabled', false);
            }
          },
          error: function () {
            resetSelect($facultySelect, '- Error loading faculty -');
            $facultySelect.prop('disabled', false);
          }
        });
      }

      /**
       * Update select options from object.
       * Ensures placeholder (empty key) comes first.
       */
      function updateSelectOptions($select, options) {
        $select.empty();
        
        // First add the placeholder if it exists (empty string key)
        if (options.hasOwnProperty('')) {
          $select.append($('<option></option>').val('').text(options['']));
        }
        
        // Then add all other options
        $.each(options, function (value, label) {
          if (value !== '') {
            $select.append($('<option></option>').val(value).text(label));
          }
        });
      }

      /**
       * Reset select to default state.
       */
      function resetSelect($select, placeholder) {
        $select.html('<option value="">' + placeholder + '</option>');
      }

      /**
       * Apply category-based field visibility.
       * Populates a hidden field with category info so Webform conditions can work.
       *
       * @param {string|null} categoryTid - The category term ID.
       * @param {string|null} categoryName - The category name.
       */
      function applyCategoryFieldVisibility(categoryTid, categoryName) {
        // Get category field name from settings
        var categoryFieldName = fieldMapping.categoryField || '';
        var enableCategoryField = fieldMapping.enableCategoryField || false;
        
        // Only process if category field is enabled and configured
        if (!enableCategoryField || !categoryFieldName) {
          return;
        }
        
        // Find the hidden category field using configured name
        var $categoryField = $('input[name="' + categoryFieldName + '"]');
        
        if ($categoryField.length) {
          // Set the category ID value - this will trigger Webform's #states conditions
          $categoryField.val(categoryTid || '').trigger('change');
        }
        
        // Also set a data attribute on the form for CSS-based visibility if needed
        var $form = $('form.webform-submission-form');
        if ($form.length) {
          $form.attr('data-category-tid', categoryTid || '');
          $form.attr('data-category-name', categoryName || '');
        }
      }
    }
  };

  /**
   * Hide category indicator - we don't want to show it to users.
   */
  Drupal.behaviors.hideCategoryIndicator = {
    attach: function (context, settings) {
      // Hide the category indicator immediately
      once('hide-category', '.category-indicator', context).forEach(function (element) {
        $(element).hide();
      });

      // Also hide any future ones added dynamically
      $(document).ajaxComplete(function () {
        $('.category-indicator').hide();
      });
    }
  };

})(jQuery, Drupal, drupalSettings, once);
