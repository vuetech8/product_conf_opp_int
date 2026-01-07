/**
 * @file
 * JavaScript for reference email validation.
 * 
 * Ensures that the same email cannot be entered for multiple references
 * in composite fields marked with #send_reference_approval property.
 */

(function ($, Drupal, once) {
  'use strict';

  Drupal.behaviors.referenceEmailValidation = {
    attach: function (context, settings) {
      // Get reference approval fields from drupalSettings (set by backend)
      const referenceApprovalFields = settings.avtInternship?.referenceApprovalFields;
      
      if (!referenceApprovalFields || Object.keys(referenceApprovalFields).length === 0) {
        return;
      }

      // Process each reference approval field
      Object.keys(referenceApprovalFields).forEach(function(fieldName) {
        const fieldInfo = referenceApprovalFields[fieldName];
        
        // Find the composite field container
        const $fieldContainer = $('[data-drupal-selector="edit-' + fieldName.replace(/_/g, '-') + '"]', context);
        
        if ($fieldContainer.length === 0) {
          return;
        }

        // Process only once
        const processed = once('reference-email-validation-' + fieldName, $fieldContainer.get(0), context);
        if (!processed.length) {
          return;
        }

        // Find all email input fields within this composite field
        const emailSelectors = [
          'input[name*="[email]"]',
          'input[name*="[email_id]"]',
          'input[type="email"]'
        ];

        /**
         * Get all email inputs within this field
         */
        function getEmailInputs() {
          const $emails = $();
          emailSelectors.forEach(function(selector) {
            const $found = $fieldContainer.find(selector);
            $found.each(function() {
              const name = $(this).attr('name') || '';
              // Make sure it belongs to our field
              if (name.indexOf(fieldName) !== -1) {
                $.merge($emails, $(this));
              }
            });
          });
          return $emails;
        }

        /**
         * Extract row index from input name
         */
        function getRowIndex(inputName) {
          const match = inputName.match(/\[(\d+)\]/);
          return match ? parseInt(match[1], 10) : -1;
        }

        /**
         * Validate email uniqueness
         */
        function validateEmailUniqueness() {
          const $emailInputs = getEmailInputs();
          const emailValues = {};
          const duplicates = [];
          let isValid = true;

          // Remove previous error states
          $emailInputs.removeClass('error duplicate-email-error');
          $fieldContainer.find('.duplicate-email-message').remove();

          // Collect all email values
          $emailInputs.each(function() {
            const $input = $(this);
            const email = $.trim($input.val()).toLowerCase();
            const inputName = $input.attr('name');
            const rowIndex = getRowIndex(inputName);

            if (email && email !== '') {
              if (emailValues[email] !== undefined) {
                // Duplicate found
                duplicates.push({
                  email: email,
                  firstRow: emailValues[email].rowIndex + 1,
                  currentRow: rowIndex + 1,
                  $currentInput: $input,
                  $firstInput: emailValues[email].$input
                });
                isValid = false;
              } else {
                emailValues[email] = {
                  rowIndex: rowIndex,
                  $input: $input
                };
              }
            }
          });

          // Mark duplicates and show errors
          if (duplicates.length > 0) {
            duplicates.forEach(function(dup) {
              // Mark both inputs as error
              dup.$currentInput.addClass('error duplicate-email-error');
              dup.$firstInput.addClass('error duplicate-email-error');

              // Add error message near the duplicate input
              const $wrapper = dup.$currentInput.closest('.js-form-item, .form-item, td');
              if ($wrapper.length && !$wrapper.find('.duplicate-email-message').length) {
                $wrapper.append(
                  '<div class="duplicate-email-message form-item--error-message" style="color: #dc3545; font-size: 12px; margin-top: 4px;">' +
                  'This email is the same as Reference #' + dup.firstRow + '. Please use unique emails.' +
                  '</div>'
                );
              }
            });

            // Show main error message at top of field
            if (!$fieldContainer.find('.duplicate-email-error-banner').length) {
              $fieldContainer.prepend(
                '<div class="duplicate-email-error-banner messages messages--error" style="margin-bottom: 15px; padding: 12px; background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 4px; color: #721c24;">' +
                '<strong>Error:</strong> Each reference must have a unique email address. Duplicate emails are not allowed.' +
                '</div>'
              );
            }
          } else {
            // Remove banner if no duplicates
            $fieldContainer.find('.duplicate-email-error-banner').remove();
          }

          return isValid;
        }

        // Bind to email input changes
        $fieldContainer.on('change blur keyup', emailSelectors.join(', '), function() {
          // Debounce the validation
          clearTimeout($(this).data('validate-timeout'));
          const $input = $(this);
          $input.data('validate-timeout', setTimeout(function() {
            validateEmailUniqueness();
          }, 300));
        });

        // Also validate when new rows are added (for AJAX-enabled composite fields)
        const observer = new MutationObserver(function(mutations) {
          mutations.forEach(function(mutation) {
            if (mutation.addedNodes.length > 0) {
              // Re-bind events to new inputs and validate
              setTimeout(function() {
                validateEmailUniqueness();
              }, 100);
            }
          });
        });

        observer.observe($fieldContainer.get(0), {
          childList: true,
          subtree: true
        });

        // Form submission validation
        $fieldContainer.closest('form').on('submit', function(e) {
          if (!validateEmailUniqueness()) {
            e.preventDefault();
            e.stopPropagation();

            // Scroll to error
            const $error = $fieldContainer.find('.duplicate-email-error-banner, .duplicate-email-error').first();
            if ($error.length) {
              $('html, body').animate({
                scrollTop: $error.offset().top - 100
              }, 500);
            }

            return false;
          }
        });

        // Initial validation
        setTimeout(function() {
          validateEmailUniqueness();
        }, 500);
      });

      // Add CSS styles if not already added
      if (!document.getElementById('reference-email-validation-styles')) {
        const style = document.createElement('style');
        style.id = 'reference-email-validation-styles';
        style.textContent = `
          .duplicate-email-error {
            border-color: #dc3545 !important;
            background-color: #fff5f5 !important;
          }
          .duplicate-email-error:focus {
            border-color: #dc3545 !important;
            box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25) !important;
          }
          .duplicate-email-message {
            animation: fadeIn 0.3s ease-in;
          }
          .duplicate-email-error-banner {
            animation: slideDown 0.3s ease-out;
          }
          @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
          }
          @keyframes slideDown {
            from { 
              opacity: 0;
              transform: translateY(-10px);
            }
            to { 
              opacity: 1;
              transform: translateY(0);
            }
          }
        `;
        document.head.appendChild(style);
      }
    }
  };

})(jQuery, Drupal, once);
