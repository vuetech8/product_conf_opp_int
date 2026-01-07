/**
 * @file
 * JavaScript for topic preference validation.
 * 
 * Ensures that the same topic cannot be selected in multiple preference fields.
 * Also handles the case where only one topic is available.
 * 
 * This script dynamically detects topic preference fields based on drupalSettings
 * configured by the backend (fields marked with #faculty_topic_field property).
 */

(function ($, Drupal, once) {
  'use strict';

  Drupal.behaviors.topicPreferenceValidation = {
    attach: function (context, settings) {
      // Get topic preference fields from drupalSettings (set by backend)
      const topicPreferenceFields = settings.avtInternship?.topicPreferenceFields;
      
      if (!topicPreferenceFields || Object.keys(topicPreferenceFields).length === 0) {
        return;
      }

      // Sort fields by preference position
      const sortedFields = Object.entries(topicPreferenceFields)
        .sort((a, b) => (a[1].position || 99) - (b[1].position || 99))
        .map(entry => entry[0]);

      // Build selectors for all preference fields
      const preferenceSelects = [];
      sortedFields.forEach(function(fieldName) {
        const $select = $('select[name="' + fieldName + '"]', context);
        if ($select.length) {
          preferenceSelects.push({
            name: fieldName,
            $element: $select,
            position: topicPreferenceFields[fieldName].position || 99,
            title: topicPreferenceFields[fieldName].title || fieldName
          });
        }
      });

      // If no preference selects found, exit
      if (preferenceSelects.length === 0) {
        return;
      }

      // Get first preference select for checking if we should process
      const $firstPref = preferenceSelects[0].$element;
      
      // Process only once using the first select as reference
      const processed = once('topic-preference-validation', $firstPref.get(0), context);
      if (!processed.length) {
        return;
      }

      // Create jQuery collection of all preference selects
      const $allPrefs = $();
      preferenceSelects.forEach(function(pref) {
        $allPrefs.add(pref.$element);
      });

      /**
       * Get all available topics (non-empty options) from first preference
       */
      function getAvailableTopics() {
        const topics = [];
        $firstPref.find('option').each(function() {
          const val = $(this).val();
          if (val && val !== '' && val !== '_none') {
            topics.push({
              value: val,
              text: $(this).text()
            });
          }
        });
        return topics;
      }

      /**
       * Handle case when topics are limited
       */
      function handleLimitedTopics() {
        const topics = getAvailableTopics();
        const topicCount = topics.length;
        const prefCount = preferenceSelects.length;
        
        if (topicCount === 0) {
          return false;
        }
        
        if (topicCount === 1 && prefCount > 1) {
          // Only one topic - auto select in first preference
          $firstPref.val(topics[0].value).trigger('change');
          
          // Hide other preference fields
          for (let i = 1; i < preferenceSelects.length; i++) {
            preferenceSelects[i].$element.closest('.js-form-item, .form-item').hide();
            preferenceSelects[i].$element.val('');
          }
          
          // Add info message
          const $firstPrefWrapper = $firstPref.closest('.js-form-item, .form-item');
          if (!$firstPrefWrapper.find('.single-topic-notice').length) {
            $firstPrefWrapper.append(
              '<div class="single-topic-notice messages messages--status" style="margin-top: 10px; padding: 10px; background: #d4edda; border: 1px solid #c3e6cb; border-radius: 4px; color: #155724;">' +
              '<strong>Note:</strong> Only one topic is available, so it has been automatically selected as your preference.' +
              '</div>'
            );
          }
          
          return true;
        }
        
        // If topics are less than preference fields, hide extra preference fields
        if (topicCount < prefCount) {
          for (let i = topicCount; i < preferenceSelects.length; i++) {
            preferenceSelects[i].$element.closest('.js-form-item, .form-item').hide();
            preferenceSelects[i].$element.val('');
          }
        } else {
          // Show all fields
          preferenceSelects.forEach(function(pref) {
            pref.$element.closest('.js-form-item, .form-item').show();
          });
        }
        
        return false;
      }

      /**
       * Update available options in all preference selects
       */
      function updateAvailableOptions() {
        // Get currently selected values
        const selectedValues = {};
        preferenceSelects.forEach(function(pref) {
          selectedValues[pref.name] = pref.$element.val();
        });

        // For each preference field, disable options selected in other fields
        preferenceSelects.forEach(function(currentPref) {
          const currentName = currentPref.name;
          const $currentSelect = currentPref.$element;

          // Get values selected in OTHER preference fields
          const otherSelectedValues = [];
          Object.keys(selectedValues).forEach(function(name) {
            if (name !== currentName && selectedValues[name] && selectedValues[name] !== '' && selectedValues[name] !== '_none') {
              otherSelectedValues.push(selectedValues[name]);
            }
          });

          // Update each option
          $currentSelect.find('option').each(function() {
            const $option = $(this);
            const optionValue = $option.val();
            
            // Skip empty/placeholder options
            if (!optionValue || optionValue === '' || optionValue === '_none') {
              return;
            }

            // Disable if selected in another field
            if (otherSelectedValues.includes(optionValue)) {
              $option.prop('disabled', true);
              // Add visual indicator
              if (!$option.data('original-text')) {
                $option.data('original-text', $option.text());
              }
              $option.text($option.data('original-text') + ' (Already selected)');
            } else {
              $option.prop('disabled', false);
              // Restore original text if it was modified
              if ($option.data('original-text')) {
                $option.text($option.data('original-text'));
              }
            }
          });
        });
      }

      /**
       * Validate that no duplicate selections exist
       */
      function validateSelections() {
        const values = [];
        let hasDuplicate = false;
        
        preferenceSelects.forEach(function(pref) {
          const val = pref.$element.val();
          if (val && val !== '' && val !== '_none') {
            if (values.includes(val)) {
              hasDuplicate = true;
            }
            values.push(val);
          }
        });

        // Remove any existing error messages
        $('.preference-duplicate-error').remove();

        if (hasDuplicate) {
          // Show error message
          $firstPref.closest('.webform-wizard-page, fieldset, .form-wrapper').prepend(
            '<div class="preference-duplicate-error messages messages--error" style="margin-bottom: 15px;">' +
            '<strong>Error:</strong> You cannot select the same topic for multiple preferences. Please select different topics for each preference.' +
            '</div>'
          );
          return false;
        }
        
        return true;
      }

      // Handle limited topics case first
      if (handleLimitedTopics()) {
        return; // Exit if only one topic
      }

      // Initial update
      updateAvailableOptions();

      // Bind change events to all preference selects
      preferenceSelects.forEach(function(pref) {
        pref.$element.on('change', function() {
          updateAvailableOptions();
          validateSelections();
        });
      });

      // Add form submission validation
      $firstPref.closest('form').on('submit', function(e) {
        if (!validateSelections()) {
          e.preventDefault();
          e.stopPropagation();
          
          // Scroll to error message
          const $error = $('.preference-duplicate-error');
          if ($error.length) {
            $('html, body').animate({
              scrollTop: $error.offset().top - 100
            }, 500);
          }
          
          return false;
        }
      });

      // Add visual styling for disabled options
      if (!document.getElementById('preference-validation-styles')) {
        const style = document.createElement('style');
        style.id = 'preference-validation-styles';
        style.textContent = `
          .preference-duplicate-error {
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
            padding: 12px 15px;
            border-radius: 4px;
          }
          .single-topic-notice {
            font-size: 14px;
          }
        `;
        document.head.appendChild(style);
      }
      
      // Add dynamic styles for disabled options based on field names
      const disabledStyles = preferenceSelects.map(function(pref) {
        return 'select[name="' + pref.name + '"] option:disabled';
      }).join(',\n');
      
      if (!document.getElementById('preference-disabled-styles')) {
        const disabledStyle = document.createElement('style');
        disabledStyle.id = 'preference-disabled-styles';
        disabledStyle.textContent = disabledStyles + ` {
          color: #999 !important;
          background-color: #f5f5f5 !important;
          font-style: italic;
        }`;
        document.head.appendChild(disabledStyle);
      }
    }
  };

})(jQuery, Drupal, once);
