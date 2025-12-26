/**
 * @file
 * Category-based field visibility for webforms.
 *
 * Shows/hides webform fields based on the category of the selected post.
 * Uses field names from drupalSettings.avtOpportunity.fieldMapping
 */

(function ($, Drupal, drupalSettings, once) {
  'use strict';

  Drupal.behaviors.categoryFieldVisibility = {
    attach: function (context, settings) {
      // Get configuration from drupalSettings
      var postCategoryMap = settings.avtOpportunity?.postCategoryMap || {};
      var categoryFieldConfig = settings.avtOpportunity?.categoryFieldConfig || {};
      var fieldMapping = settings.avtOpportunity?.fieldMapping || {};
      var postField = fieldMapping.postField || 'post_applying_for';

      // Find the post select field using configured name
      var postSelector = 'select[name="' + postField + '"]';
      
      once('category-field-visibility', postSelector, context).forEach(function (element) {
        var $postSelect = $(element);

        $postSelect.on('change', function () {
          var postId = $(this).val();
          
          if (!postId) {
            // No post selected - show all fields or hide conditional ones
            resetFieldVisibility();
            return;
          }

          // Get category for selected post
          var categoryId = postCategoryMap[postId];

          if (!categoryId) {
            resetFieldVisibility();
            return;
          }

          // Get visible fields for this category
          var visibleFields = categoryFieldConfig[categoryId] || [];

          // Apply visibility
          applyFieldVisibility(visibleFields, categoryId, $postSelect);
        });

        // Apply on page load if a post is already selected
        if ($postSelect.val()) {
          $postSelect.trigger('change');
        }
      });

      /**
       * Reset all fields to visible (default state).
       */
      function resetFieldVisibility() {
        // Show all category-conditional fields
        $('.webform-submission-form .js-form-item').each(function () {
          var $item = $(this);
          if ($item.hasClass('category-conditional')) {
            $item.show().find(':input').prop('disabled', false);
          }
        });

        // Remove category indicator
        $('.category-indicator').remove();
      }

      /**
       * Apply field visibility based on category configuration.
       *
       * @param {array} visibleFields - Array of field machine names to show.
       * @param {string} categoryId - The category term ID.
       * @param {jQuery} $postSelect - The post select element.
       */
      function applyFieldVisibility(visibleFields, categoryId, $postSelect) {
        // Get category name for display (from select option data or make an AJAX call)
        var categoryName = getCategoryName(categoryId);

        // Show category indicator
        showCategoryIndicator(categoryName, $postSelect);

        // Process all form items with category-conditional class
        $('.webform-submission-form .category-conditional').each(function () {
          var $item = $(this);
          var fieldName = getFieldName($item);

          if (fieldName && visibleFields.indexOf(fieldName) === -1) {
            // Field not in visible list - hide it
            $item.hide().find(':input').prop('disabled', true);
          } else {
            // Field in visible list - show it
            $item.show().find(':input').prop('disabled', false);
          }
        });

        // Also check for data-webform-key attribute
        $('[data-webform-key]').each(function () {
          var $element = $(this);
          var fieldName = $element.attr('data-webform-key');
          var $wrapper = $element.closest('.js-form-item, .form-item, .webform-element');

          // Skip if no visible fields configured or field is always visible
          if (visibleFields.length === 0) {
            return;
          }

          // Check if this is a category-controlled field
          if ($wrapper.hasClass('category-controlled')) {
            if (visibleFields.indexOf(fieldName) === -1) {
              $wrapper.slideUp(200).find(':input').prop('disabled', true);
            } else {
              $wrapper.slideDown(200).find(':input').prop('disabled', false);
            }
          }
        });
      }

      /**
       * Get field machine name from form item.
       *
       * @param {jQuery} $item - The form item element.
       * @return {string|null} - The field machine name or null.
       */
      function getFieldName($item) {
        // Try to get from data attribute
        var fieldName = $item.find('[data-webform-key]').attr('data-webform-key');
        
        if (!fieldName) {
          // Try to get from input name
          var $input = $item.find(':input[name]').first();
          if ($input.length) {
            fieldName = $input.attr('name').replace(/\[.*\]$/, '');
          }
        }

        return fieldName || null;
      }

      /**
       * Get category name from ID.
       *
       * @param {string} categoryId - The category term ID.
       * @return {string} - The category name.
       */
      function getCategoryName(categoryId) {
        // This would ideally be loaded from drupalSettings
        // For now, return a placeholder
        return 'Category ' + categoryId;
      }

      /**
       * Show category indicator above the form.
       * NOTE: Currently disabled - category indicator is hidden from users.
       *
       * @param {string} categoryName - The category name to display.
       * @param {jQuery} $postSelect - The post select element.
       */
      function showCategoryIndicator(categoryName, $postSelect) {
        // Category indicator is now hidden - do nothing
        // Remove any existing indicator
        $('.category-indicator').remove();
      }
    }
  };

})(jQuery, Drupal, drupalSettings, once);
