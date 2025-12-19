/**
 * @file
 * Faculty Current Student Count Banner Handler
 */

(function ($, Drupal, once) {
  'use strict';

  Drupal.behaviors.currentStudentBanner = {
    attach: function (context, settings) {
      const $banner = $('#student-count-banner', context);
      const $form = $('#student-count-form', context);
      const $input = $('#current_student_count', context);
      const $warningDiv = $('#capacity-warning', context);
      const $overCapacityDiv = $('#over-capacity-warning', context);
      const $availableSlots = $('#available-slots', context);
      const $successMessage = $('#banner-success-message', context);
      
      if ($form.length === 0) {
        return;
      }

      // Get max capacity from banner
      const maxCapacity = parseInt($('.capacity-display .badge').text()) || 6;
      
      // Real-time capacity calculation
      $input.on('input change', function() {
        const currentCount = parseInt($(this).val()) || 0;
        const available = Math.max(0, maxCapacity - currentCount);
        
        if (currentCount > 0) {
          if (currentCount > maxCapacity) {
            $warningDiv.hide();
            $overCapacityDiv.show();
          } else {
            $availableSlots.text(available + ' slot(s) available');
            $warningDiv.show();
            $overCapacityDiv.hide();
          }
        } else {
          $warningDiv.hide();
          $overCapacityDiv.hide();
        }
      });
      
      // Form submission
      $(once('student-count-submit', $form, context)).on('submit', function(e) {
        e.preventDefault();
        
        const studentCount = parseInt($input.val());
        
        if (isNaN(studentCount) || studentCount < 0 || studentCount > maxCapacity) {
          alert('Please enter a valid number between 0 and ' + maxCapacity);
          return;
        }
        
        const $submitBtn = $(this).find('.btn-update-count');
        const originalText = $submitBtn.html();
        
        // Show loading state
        $submitBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Updating...');
        
        // Send AJAX request
        $.ajax({
          url: '/faculty/update-student-count',
          type: 'POST',
          contentType: 'application/json',
          data: JSON.stringify({
            student_count: studentCount
          }),
          success: function(response) {
            if (response.success) {
              // Show success message
              $successMessage.fadeIn();
              $form.fadeOut();
              
              // Hide banner after 3 seconds
              setTimeout(function() {
                $banner.fadeOut(500, function() {
                  $(this).remove();
                });
              }, 3000);
              
            } else {
              alert('Error: ' + (response.message || 'Failed to update student count'));
              $submitBtn.prop('disabled', false).html(originalText);
            }
          },
          error: function(xhr) {
            let errorMsg = 'An error occurred while updating student count.';
            if (xhr.responseJSON && xhr.responseJSON.message) {
              errorMsg = xhr.responseJSON.message;
            }
            alert('Error: ' + errorMsg);
            $submitBtn.prop('disabled', false).html(originalText);
          }
        });
      });
    }
  };

  // Capacity Widget Behavior
  Drupal.behaviors.capacityWidget = {
    attach: function (context, settings) {
      const $editBtn = $('#edit-capacity-btn', context);
      const $displaySection = $('#capacity-display-section', context);
      const $editSection = $('#capacity-edit-section', context);
      const $form = $('#capacity-update-form', context);
      const $input = $('#update_student_count', context);
      const $warningDiv = $('#widget-capacity-warning', context);
      const $overCapacityDiv = $('#widget-over-capacity-warning', context);
      const $availableSlots = $('#widget-available-slots', context);
      const $successMessage = $('#widget-success-message', context);
      
      if ($form.length === 0) {
        return;
      }

      const currentCount = parseInt($form.data('current-count')) || 0;
      const maxCapacity = parseInt($input.attr('max')) || 6;
      
      // Show edit form
      $(once('edit-capacity', $editBtn, context)).on('click', function() {
        $displaySection.slideUp();
        $editSection.slideDown();
      });
      
      // Cancel edit
      $(once('cancel-edit', '.cancel-edit-btn', context)).on('click', function() {
        $editSection.slideUp();
        $displaySection.slideDown();
        $input.val(currentCount);
        $warningDiv.hide();
        $overCapacityDiv.hide();
        $successMessage.hide();
      });
      
      // Real-time capacity calculation
      $input.on('input change', function() {
        const newCount = parseInt($(this).val()) || 0;
        const available = Math.max(0, maxCapacity - newCount);
        
        if (newCount > 0) {
          if (newCount > maxCapacity) {
            $warningDiv.hide();
            $overCapacityDiv.show();
          } else {
            $availableSlots.text(available + ' slot(s) available');
            $warningDiv.show();
            $overCapacityDiv.hide();
          }
        } else {
          $warningDiv.hide();
          $overCapacityDiv.hide();
        }
      });
      
      // Form submission
      $(once('widget-submit', $form, context)).on('submit', function(e) {
        e.preventDefault();
        
        const studentCount = parseInt($input.val());
        
        if (isNaN(studentCount) || studentCount < 0 || studentCount > maxCapacity) {
          alert('Please enter a valid number between 0 and ' + maxCapacity);
          return;
        }
        
        const $submitBtn = $(this).find('button[type="submit"]');
        const originalText = $submitBtn.html();
        
        // Show loading state
        $submitBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving...');
        
        // Send AJAX request
        $.ajax({
          url: '/faculty/update-student-count',
          type: 'POST',
          contentType: 'application/json',
          data: JSON.stringify({
            student_count: studentCount
          }),
          success: function(response) {
            if (response.success) {
              // Show success message
              $successMessage.fadeIn();
              $warningDiv.hide();
              $overCapacityDiv.hide();
              
              // Reload page after 2 seconds to update widget display
              setTimeout(function() {
                location.reload();
              }, 2000);
              
            } else {
              alert('Error: ' + (response.message || 'Failed to update student count'));
              $submitBtn.prop('disabled', false).html(originalText);
            }
          },
          error: function(xhr) {
            let errorMsg = 'An error occurred while updating student count.';
            if (xhr.responseJSON && xhr.responseJSON.message) {
              errorMsg = xhr.responseJSON.message;
            }
            alert('Error: ' + errorMsg);
            $submitBtn.prop('disabled', false).html(originalText);
          }
        });
      });
    }
  };

})(jQuery, Drupal, once);

