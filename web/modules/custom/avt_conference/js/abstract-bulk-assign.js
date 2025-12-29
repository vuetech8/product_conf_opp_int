/**
 * @file
 * Bulk assign reviewer functionality for abstract management.
 */

(function ($, Drupal, drupalSettings) {
  'use strict';

  Drupal.behaviors.abstractBulkAssign = {
    attach: function (context, settings) {
      const $table = $('#abstracts-table', context);
      if ($table.length === 0 || $table.hasClass('bulk-assign-processed')) {
        return;
      }
      
      $table.addClass('bulk-assign-processed');

      const $selectAll = $('#select-all-abstracts', context);
      const $checkboxes = $('.abstract-checkbox', context);
      const $bulkBtn = $('#bulk-assign-btn', context);
      const $selectedCount = $('#selected-count', context);

      // Update button state and counter
      function updateBulkAssignButton() {
        const checkedCount = $checkboxes.filter(':checked').length;
        $selectedCount.text(checkedCount + ' selected');
        
        if (checkedCount > 0) {
          $bulkBtn.prop('disabled', false);
        } else {
          $bulkBtn.prop('disabled', true);
        }
      }

      // Handle select all checkbox
      $selectAll.on('change', function() {
        const isChecked = $(this).is(':checked');
        $checkboxes.prop('checked', isChecked);
        updateBulkAssignButton();
      });

      // Handle individual checkboxes
      $checkboxes.on('change', function() {
        // Update select-all checkbox state
        const totalCheckboxes = $checkboxes.length;
        const checkedCheckboxes = $checkboxes.filter(':checked').length;
        
        if (checkedCheckboxes === 0) {
          $selectAll.prop('checked', false);
          $selectAll.prop('indeterminate', false);
        } else if (checkedCheckboxes === totalCheckboxes) {
          $selectAll.prop('checked', true);
          $selectAll.prop('indeterminate', false);
        } else {
          $selectAll.prop('checked', false);
          $selectAll.prop('indeterminate', true);
        }
        
        updateBulkAssignButton();
      });

      // Handle bulk assign button click
      $bulkBtn.on('click', function(e) {
        e.preventDefault();
        
        const selectedAbstracts = [];
        let conferenceId = null;
        
        $checkboxes.filter(':checked').each(function() {
          selectedAbstracts.push($(this).data('abstract-id'));
          if (!conferenceId) {
            conferenceId = $(this).data('conference-id');
          }
        });
        
        if (selectedAbstracts.length === 0) {
          alert('Please select at least one abstract.');
          return;
        }
        
        // Build URL for bulk assign form
        const abstractIds = selectedAbstracts.join(',');
        const url = '/conference-admin/conference/' + conferenceId + '/bulk-assign/' + abstractIds;
        
        // Create modal with iframe
        const $modalContent = $('<div class="bulk-assign-modal-content"><iframe src="' + url + '" style="width:100%;height:500px;border:none;"></iframe></div>');
        
        const dialog = Drupal.dialog($modalContent[0], {
          title: 'Assign Reviewers to ' + selectedAbstracts.length + ' Abstract(s)',
          width: '800px',
          dialogClass: 'bulk-assign-dialog',
          modal: true,
          closeOnEscape: true,
          buttons: []
        });
        
        dialog.showModal();
      });

      // Initialize button state
      updateBulkAssignButton();
    }
  };

  // Handle cancel button in the modal iframe
  Drupal.behaviors.bulkAssignCancelButton = {
    attach: function (context, settings) {
      $('.bulk-assign-cancel', context).each(function() {
        if (!$(this).hasClass('cancel-processed')) {
          $(this).addClass('cancel-processed');
          $(this).on('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            // Use the same closing mechanism as the submit button
            if (window.parent && window.parent.jQuery) {
              window.parent.jQuery(".bulk-assign-dialog").dialog("close");
              window.parent.location.reload();
            }
            
            return false;
          });
        }
      });
    }
  };

  // Fix dialog titlebar sticky positioning and add visible close button
  Drupal.behaviors.bulkAssignDialogTitlebar = {
    attach: function (context, settings) {
      if (window.parent && window.parent.document) {
        var checkElements = setInterval(function() {
          var titlebar = window.parent.document.querySelector('.ui-dialog-titlebar');
          if (titlebar) {
            titlebar.style.position = 'sticky';
            titlebar.style.top = '0px';
            titlebar.style.zIndex = '1000';
            
            // Add custom close button if not already added
            if (!titlebar.querySelector('.custom-close-btn')) {
              var closeBtn = document.createElement('button');
              closeBtn.className = 'custom-close-btn';
              closeBtn.type = 'button';
              closeBtn.innerHTML = '✕';
              closeBtn.style.cssText = 'position:absolute;right:15px;top:50%;transform:translateY(-50%);background:rgba(255,255,255,0.2);border:none;color:white;font-size:18px;font-weight:bold;width:32px;height:32px;border-radius:4px;cursor:pointer;display:flex;align-items:center;justify-content:center;';
              closeBtn.onclick = function(e) {
                e.preventDefault();
                e.stopPropagation();
                // Find and click the original close button or remove dialog
                var dialog = window.parent.document.querySelector('.ui-dialog');
                if (dialog) {
                  dialog.style.display = 'none';
                  // Remove overlay
                  var overlay = window.parent.document.querySelector('.ui-widget-overlay');
                  if (overlay) {
                    overlay.style.display = 'none';
                  }
                  // Reload the parent page
                  window.parent.location.reload();
                }
              };
              closeBtn.onmouseover = function() {
                this.style.background = 'rgba(255,255,255,0.3)';
              };
              closeBtn.onmouseout = function() {
                this.style.background = 'rgba(255,255,255,0.2)';
              };
              titlebar.appendChild(closeBtn);
            }
            
            clearInterval(checkElements);
          }
        }, 100);
        
        setTimeout(function() {
          clearInterval(checkElements);
        }, 3000);
      }
    }
  };

})(jQuery, Drupal, drupalSettings);
