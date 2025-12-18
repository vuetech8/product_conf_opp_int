/**
 * @file
 * Topic View Modal functionality for Dean topic management.
 */

(function (Drupal) {
  'use strict';

  // Store modal instance globally to prevent multiple instances
  var modalInstance = null;
  var isProcessed = false;

  Drupal.behaviors.topicViewModal = {
    attach: function (context, settings) {
      // Only process once
      if (isProcessed) {
        return;
      }

      var modalEl = document.getElementById('topicViewModal');
      if (!modalEl) {
        return;
      }

      // Check if Bootstrap is available
      if (typeof bootstrap === 'undefined' || typeof bootstrap.Modal === 'undefined') {
        console.error('Bootstrap Modal is not available');
        return;
      }

      // Initialize modal instance once
      if (!modalInstance) {
        try {
          modalInstance = new bootstrap.Modal(modalEl, {
            backdrop: 'static',
            keyboard: true,
            focus: true
          });

          // Clean up on modal hide
          modalEl.addEventListener('hidden.bs.modal', function () {
            // Remove any lingering backdrops
            var backdrops = document.querySelectorAll('.modal-backdrop');
            backdrops.forEach(function(backdrop) {
              backdrop.remove();
            });
            document.body.classList.remove('modal-open');
            document.body.style.overflow = '';
            document.body.style.paddingRight = '';
          });
        } catch (error) {
          console.error('Error initializing modal:', error);
          return;
        }
      }

      // Handle topic view button clicks
      var buttons = document.querySelectorAll('.topic-view-btn');
      buttons.forEach(function(button) {
        if (!button.hasAttribute('data-modal-initialized')) {
          button.setAttribute('data-modal-initialized', 'true');
          button.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            var topicId = this.getAttribute('data-topic-id');
            if (topicId) {
              loadTopicDetails(topicId);
            }
          });
        }
      });

      isProcessed = true;

      function loadTopicDetails(topicId) {
        console.log('Loading topic details for ID:', topicId);
        var content = document.getElementById('topicDetailsContent');

        if (!modalInstance) {
          console.error('Modal instance not found!');
          return;
        }

        // Show loading state
        content.innerHTML = '<div class="text-center py-5">' +
          '<div class="spinner-border text-info" role="status">' +
          '<span class="visually-hidden">Loading...</span></div>' +
          '<p class="mt-3">Loading topic details...</p></div>';

        try {
          modalInstance.show();
        } catch (error) {
          console.error('Error showing modal:', error);
          return;
        }

        // Fetch topic details via AJAX
        var xhr = new XMLHttpRequest();
        var apiUrl = '/dean/topic-details/';
        // Use dynamic URL if provided via drupalSettings
        if (drupalSettings && drupalSettings.avtInternship && drupalSettings.avtInternship.topicDetailsUrl) {
          apiUrl = drupalSettings.avtInternship.topicDetailsUrl;
        }
        xhr.open('GET', apiUrl + topicId, true);
        xhr.setRequestHeader('Content-Type', 'application/json');
        xhr.onload = function() {
          if (xhr.status === 200) {
            var data = JSON.parse(xhr.responseText);
            if (data.success) {
              content.innerHTML = formatTopicDetails(data.topic);
            } else {
              content.innerHTML = '<div class="alert alert-danger">' +
                '<i class="fas fa-exclamation-triangle"></i> Error loading topic details</div>';
            }
          } else {
            console.error('XHR Error:', xhr.status);
            content.innerHTML = '<div class="alert alert-danger">' +
              '<i class="fas fa-exclamation-triangle"></i> Error: Unable to load topic details (Status: ' + xhr.status + ')</div>';
          }
        };
        xhr.onerror = function() {
          console.error('XHR Network Error');
          content.innerHTML = '<div class="alert alert-danger">' +
            '<i class="fas fa-exclamation-triangle"></i> Error: Network error occurred</div>';
        };
        xhr.send();
      }

      function formatTopicDetails(topic) {
        var html = '<div class="topic-details">';
        
        // Topic Code and Academic Year (always present)
        html += '<div class="row mb-3">';
        html += '<div class="col-md-6">';
        html += '<strong><i class="fas fa-code"></i> Topic Code:</strong>';
        html += '<p class="ms-4">' + topic.topic_code + '</p></div>';
        html += '<div class="col-md-6">';
        html += '<strong><i class="fas fa-calendar"></i> Internship Year:</strong>';
        html += '<p class="ms-4">' + topic.academic_year + '</p></div></div>';

        // Topic Title (always present)
        html += '<div class="mb-3">';
        html += '<strong><i class="fas fa-heading"></i> Topic Title:</strong>';
        html += '<p class="ms-4">' + topic.topic_title + '</p></div>';

        // Project Description (only if present)
        if (topic.description) {
          html += '<div class="mb-3">';
          html += '<strong><i class="fas fa-align-left"></i> Project Description:</strong>';
          html += '<div class="ms-4 p-3 bg-light rounded">' + topic.description + '</div></div>';
        }

        // Eligibility Criteria (only if present)
        if (topic.eligibility) {
          html += '<div class="mb-3">';
          html += '<strong><i class="fas fa-check-circle"></i> Eligibility Criteria:</strong>';
          html += '<div class="ms-4 p-3 bg-light rounded">' + topic.eligibility + '</div></div>';
        }

        // Faculty and Department row (department optional)
        html += '<div class="row mb-3">';
        html += '<div class="col-md-6">';
        html += '<strong><i class="fas fa-user-tie"></i> Faculty:</strong>';
        html += '<p class="ms-4">' + topic.faculty_name + '</p></div>';
        if (topic.department) {
          html += '<div class="col-md-6">';
          html += '<strong><i class="fas fa-building"></i> Department:</strong>';
          html += '<p class="ms-4">' + topic.department + '</p></div>';
        }
        html += '</div>';

        // Max Students and Duration (only if present)
        if (topic.max_students || topic.duration) {
          html += '<div class="row mb-3">';
          if (topic.max_students) {
            html += '<div class="col-md-6">';
            html += '<strong><i class="fas fa-users"></i> Max Students:</strong>';
            html += '<p class="ms-4">' + topic.max_students + '</p></div>';
          }
          if (topic.duration) {
            html += '<div class="col-md-6">';
            html += '<strong><i class="fas fa-clock"></i> Duration:</strong>';
            html += '<p class="ms-4">' + topic.duration + '</p></div>';
          }
          html += '</div>';
        }

        // Prerequisites (only if present)
        if (topic.prerequisites) {
          html += '<div class="mb-3">';
          html += '<strong><i class="fas fa-clipboard-list"></i> Prerequisites:</strong>';
          html += '<div class="ms-4 p-3 bg-light rounded">' + topic.prerequisites + '</div></div>';
        }

        // Expected Outcomes (only if present)
        if (topic.expected_outcomes) {
          html += '<div class="mb-3">';
          html += '<strong><i class="fas fa-lightbulb"></i> Expected Outcomes:</strong>';
          html += '<div class="ms-4 p-3 bg-light rounded">' + topic.expected_outcomes + '</div></div>';
        }

        // Status and Submitted date (always present)
        html += '<div class="row mb-3">';
        html += '<div class="col-md-6">';
        html += '<strong><i class="fas fa-info-circle"></i> Status:</strong>';
        html += '<p class="ms-4">';
        if (topic.status === 'pending') {
          html += '<span class="badge bg-warning text-dark"><i class="fas fa-clock"></i> Pending</span>';
        } else if (topic.status === 'approved') {
          html += '<span class="badge bg-success"><i class="fas fa-check"></i> Approved</span>';
        } else {
          html += '<span class="badge bg-danger"><i class="fas fa-times"></i> Rejected</span>';
        }
        html += '</p></div>';
        html += '<div class="col-md-6">';
        html += '<strong><i class="fas fa-calendar-plus"></i> Submitted:</strong>';
        html += '<p class="ms-4">' + topic.created_at + '</p></div></div>';

        // Review Notes (only if present)
        if (topic.review_notes) {
          html += '<div class="mb-3">';
          html += '<strong><i class="fas fa-comment"></i> Review Notes:</strong>';
          html += '<div class="ms-4 p-3 bg-warning bg-opacity-10 border border-warning rounded">' + topic.review_notes + '</div></div>';
        }

        html += '</div>';
        return html;
      }
    }
  };

})(Drupal);
