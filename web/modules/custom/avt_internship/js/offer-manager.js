/**
 * @file
 * JavaScript for offer manager dashboard.
 */

(function ($, Drupal) {
  'use strict';

  Drupal.behaviors.offerManager = {
    attach: function (context, settings) {
      // Initialize accordion for multi-preference view
      initAccordion(context);
      
      // Initialize lifecycle forms
      initLifecycleForms(context);
      
      // Initialize resend modal
      initResendModal(context);
      
      // Initialize multi-preference resend modal
      initMultiPrefResendModal(context);
      
      // Auto-refresh status every 30 seconds
      var dashboard = context.querySelector('.offer-manager-dashboard');
      if (dashboard && dashboard.dataset.submissionId) {
        var submissionId = dashboard.dataset.submissionId;
        if (!dashboard.dataset.refreshInitialized) {
          dashboard.dataset.refreshInitialized = 'true';
          setInterval(function() {
            refreshOfferStatus(submissionId);
          }, 30000);
        }
      }

      // Confirm before generating/sending
      var actionButtons = context.querySelectorAll('.action-btn[href*="generate"], .action-btn[href*="send"]');
      actionButtons.forEach(function(btn) {
        if (!btn.dataset.confirmHandlerAttached) {
          btn.dataset.confirmHandlerAttached = 'true';
          btn.addEventListener('click', function(e) {
            const action = this.textContent.trim();
            if (!confirm('Are you sure you want to: ' + action + '?')) {
              e.preventDefault();
            }
          });
        }
      });

      // Copy token to clipboard
      var copyTokenButtons = context.querySelectorAll('.copy-token');
      copyTokenButtons.forEach(function(btn) {
        if (!btn.dataset.copyHandlerAttached) {
          btn.dataset.copyHandlerAttached = 'true';
          btn.addEventListener('click', function() {
            const token = this.dataset.token;
            if (token) {
              navigator.clipboard.writeText(token).then(function() {
                showNotification('Token copied to clipboard!', 'success');
              });
            }
          });
        }
      });
    }
  };

  /**
   * Initialize accordion for multi-preference view.
   */
  function initAccordion(context) {
    // Handle accordion toggle
    var accordionButtons = context.querySelectorAll('.accordion-button');
    accordionButtons.forEach(function(button) {
      if (!button.dataset.accordionAttached) {
        button.dataset.accordionAttached = 'true';
        button.addEventListener('click', function(e) {
          e.preventDefault();
          
          var target = this.getAttribute('data-bs-target') || this.getAttribute('aria-controls');
          if (target) {
            target = target.replace('#', '');
            var collapseElement = document.getElementById(target);
            
            if (collapseElement) {
              var isExpanded = this.getAttribute('aria-expanded') === 'true';
              
              // Toggle this accordion
              if (isExpanded) {
                collapseElement.classList.remove('show');
                this.classList.add('collapsed');
                this.setAttribute('aria-expanded', 'false');
              } else {
                collapseElement.classList.add('show');
                this.classList.remove('collapsed');
                this.setAttribute('aria-expanded', 'true');
              }
            }
          }
        });
      }
    });
  }

  /**
   * Initialize lifecycle forms.
   */
  function initLifecycleForms(context) {
    // Lifecycle Form Toggle Functions (only define once)
    if (!window.toggleJoinedForm) {
      window.toggleJoinedForm = function() {
        const container = document.getElementById('joined-form-container');
        if (container) {
          container.style.display = container.style.display === 'none' ? 'block' : 'none';
          if (container.style.display === 'block') {
            const studentIdField = document.getElementById('student_id');
            if (studentIdField) studentIdField.focus();
          }
        }
      };
    }

    if (!window.toggleCompletedForm) {
      window.toggleCompletedForm = function() {
        const container = document.getElementById('completed-form-container');
        const discontinuedContainer = document.getElementById('discontinued-form-container');
        if (discontinuedContainer) discontinuedContainer.style.display = 'none';
        if (container) {
          container.style.display = container.style.display === 'none' ? 'block' : 'none';
          if (container.style.display === 'block') {
            const titleField = document.getElementById('completed_project_title');
            if (titleField) titleField.focus();
          }
        }
      };
    }

    if (!window.toggleDiscontinuedForm) {
      window.toggleDiscontinuedForm = function() {
        const container = document.getElementById('discontinued-form-container');
        const completedContainer = document.getElementById('completed-form-container');
        if (completedContainer) completedContainer.style.display = 'none';
        if (container) {
          container.style.display = container.style.display === 'none' ? 'block' : 'none';
          if (container.style.display === 'block') {
            const dateField = document.getElementById('discontinuation_date');
            if (dateField) dateField.focus();
          }
        }
      };
    }

    // Handle Joined Form Submission
    var joinedForm = context.querySelector('#joined-form');
    if (joinedForm && !joinedForm.dataset.handlerAttached) {
      joinedForm.dataset.handlerAttached = 'true';
      joinedForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const studentId = document.getElementById('student_id').value;
        const projectTitle = document.getElementById('project_title').value;
        
        // Validate Student ID is not empty
        if (!studentId || studentId.trim().length === 0) {
          showMessage('joined-form-message', 'Student ID is required', 'error');
          return;
        }
        
        // Validate Project Title length
        if (projectTitle.trim().length < 10) {
          showMessage('joined-form-message', 'Project title must be at least 10 characters long', 'error');
          return;
        }
        
        const formData = new FormData(this);
        const submissionId = document.querySelector('.offer-manager-dashboard').dataset.submissionId;
        submitLifecycleForm('joined', formData, 'joined-form-message', submissionId);
      });
    }

    // Handle Completed Form Submission
    var completedForm = context.querySelector('#completed-form');
    if (completedForm && !completedForm.dataset.handlerAttached) {
      completedForm.dataset.handlerAttached = 'true';
      completedForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const projectTitle = document.getElementById('completed_project_title').value;
        if (projectTitle.trim().length < 10) {
          showMessage('completed-form-message', 'Project title must be at least 10 characters long', 'error');
          return;
        }
        
        const formData = new FormData(this);
        const submissionId = document.querySelector('.offer-manager-dashboard').dataset.submissionId;
        submitLifecycleForm('completed', formData, 'completed-form-message', submissionId);
      });
    }

    // Handle Discontinued Form Submission
    var discontinuedForm = context.querySelector('#discontinued-form');
    if (discontinuedForm && !discontinuedForm.dataset.handlerAttached) {
      discontinuedForm.dataset.handlerAttached = 'true';
      discontinuedForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const submissionId = document.querySelector('.offer-manager-dashboard').dataset.submissionId;
        submitLifecycleForm('discontinued', formData, 'discontinued-form-message', submissionId);
      });
    }
  }

  /**
   * Submit lifecycle form via AJAX.
   */
  function submitLifecycleForm(status, formData, messageElementId, submissionId) {
    const messageEl = document.getElementById(messageElementId);
    if (!messageEl) return;
    
    showMessage(messageElementId, '⏳ Updating status...', 'info');
    
    // Disable submit button
    const form = messageEl.closest('form');
    const submitBtn = form ? form.querySelector('button[type="submit"]') : null;
    if (submitBtn) submitBtn.disabled = true;
    
    fetch('/dean/update-lifecycle/' + submissionId + '/' + status, {
      method: 'POST',
      body: formData,
      headers: {
        'X-Requested-With': 'XMLHttpRequest'
      }
    })
    .then(response => response.json())
    .then(data => {
      if (data.success) {
        showMessage(messageElementId, '✅ ' + data.message, 'success');
        setTimeout(() => {
          window.location.reload();
        }, 1500);
      } else {
        showMessage(messageElementId, '❌ ' + (data.message || 'An error occurred'), 'error');
        if (submitBtn) submitBtn.disabled = false;
      }
    })
    .catch(error => {
      console.error('Lifecycle update error:', error);
      showMessage(messageElementId, '❌ Network error. Please try again.', 'error');
      if (submitBtn) submitBtn.disabled = false;
    });
  }

  /**
   * Show message in form.
   */
  function showMessage(elementId, message, type) {
    const el = document.getElementById(elementId);
    if (!el) return;
    
    el.style.display = 'block';
    el.style.padding = '12px';
    el.style.borderRadius = '4px';
    el.style.marginTop = '15px';
    
    if (type === 'success') {
      el.style.background = '#d4edda';
      el.style.color = '#155724';
      el.style.border = '1px solid #c3e6cb';
    } else if (type === 'error') {
      el.style.background = '#f8d7da';
      el.style.color = '#721c24';
      el.style.border = '1px solid #f5c6cb';
    } else if (type === 'info') {
      el.style.background = '#d1ecf1';
      el.style.color = '#0c5460';
      el.style.border = '1px solid #bee5eb';
    }
    
    el.textContent = message;
  }

  /**
   * Initialize resend modal functionality.
   */
  function initResendModal(context) {
    var resendBtn = context.querySelector('#resend-btn');
    if (resendBtn && !resendBtn.dataset.handlerAttached) {
      resendBtn.dataset.handlerAttached = 'true';
      resendBtn.addEventListener('click', function() {
        const resendModal = document.getElementById('resend-modal');
        if (resendModal) {
          resendModal.style.display = 'flex';
        }
      });
    }

    var closeButtons = context.querySelectorAll('.close-modal');
    closeButtons.forEach(function(btn) {
      if (!btn.dataset.handlerAttached) {
        btn.dataset.handlerAttached = 'true';
        btn.addEventListener('click', function() {
          const resendModal = document.getElementById('resend-modal');
          const resendForm = document.getElementById('resend-form');
          const otherReasonGroup = document.getElementById('other-reason-group');
          const otherReasonText = document.getElementById('other-reason-text');
          
          if (resendModal) {
            resendModal.style.display = 'none';
            // Reset form
            if (resendForm) {
              resendForm.reset();
              if (otherReasonGroup) otherReasonGroup.style.display = 'none';
              if (otherReasonText) otherReasonText.removeAttribute('required');
            }
          }
        });
      }
    });

    // Show/hide other reason textarea
    var resendReason = context.querySelector('#resend-reason');
    if (resendReason && !resendReason.dataset.handlerAttached) {
      resendReason.dataset.handlerAttached = 'true';
      resendReason.addEventListener('change', function() {
        const otherReasonGroup = document.getElementById('other-reason-group');
        const otherReasonText = document.getElementById('other-reason-text');
        
        if (otherReasonGroup && otherReasonText) {
          const selectedValue = this.value;
          if (selectedValue.toLowerCase().includes('other reason')) {
            otherReasonGroup.style.display = 'block';
            otherReasonText.setAttribute('required', 'required');
          } else {
            otherReasonGroup.style.display = 'none';
            otherReasonText.removeAttribute('required');
            otherReasonText.value = '';
          }
        }
      });
    }

    var resendForm = context.querySelector('#resend-form');
    if (resendForm && !resendForm.dataset.handlerAttached) {
      resendForm.dataset.handlerAttached = 'true';
      resendForm.addEventListener('submit', function(e) {
        e.preventDefault();

        const reasonField = document.getElementById('resend-reason');
        const expiryDaysField = document.getElementById('expiry-days');
        const otherReasonField = document.getElementById('other-reason-text');
        const resendModal = document.getElementById('resend-modal');
        
        if (!reasonField || !resendModal) return;
        
        const reason = reasonField.value;
        const expiryDays = expiryDaysField ? expiryDaysField.value : '';
        const otherReasonValue = otherReasonField ? otherReasonField.value : '';

        if (!reason) {
          alert('Please select a reason.');
          return;
        }

        // Validate other reason text if "Other" is selected
        if (reason.toLowerCase().includes('other reason') && !otherReasonValue.trim()) {
          alert('Please specify the reason in the text field.');
          return;
        }

        const loading = resendModal.querySelector('.loading');
        const actions = resendModal.querySelector('.modal-actions');
        if (actions) actions.style.display = 'none';
        if (loading) loading.style.display = 'block';

        const formData = new FormData();
        // If "Other reason" is selected, append the custom text to the reason
        if (reason.toLowerCase().includes('other reason') && otherReasonValue.trim()) {
          formData.append('reason', reason + ': ' + otherReasonValue.trim());
        } else {
          formData.append('reason', reason);
        }
        if (expiryDays) {
          formData.append('expiry_days', expiryDays);
        }

        const submissionId = document.querySelector('.offer-manager-dashboard').dataset.submissionId;
        fetch('/dean/resend-offer/' + submissionId, {
          method: 'POST',
          body: formData
        })
        .then(response => {
          if (response.redirected) {
            window.location.href = response.url;
          } else {
            return response.text();
          }
        })
        .then(data => {
          window.location.reload();
        })
        .catch(error => {
          console.error('Resend error:', error);
          alert('Error: ' + error.message);
          if (actions) actions.style.display = 'block';
          if (loading) loading.style.display = 'none';
        });
      });
    }
  }

  function refreshOfferStatus(submissionId) {
    $.ajax({
      url: '/admin/internship/offer-status/' + submissionId,
      method: 'GET',
      dataType: 'json',
      success: function(data) {
        if (data.offer) {
          updateStatusDisplay(data.offer);
        }
      },
      error: function() {
        console.log('Failed to refresh status');
      }
    });
  }

  function updateStatusDisplay(offer) {
    // Update status badge
    $('.status-badge').text(offer.status.toUpperCase())
      .removeClass('status-pending status-accepted status-rejected status-expired')
      .addClass('status-' + offer.status);

    // Update resend count if changed
    if (offer.resend_count !== undefined) {
      $('.info-table tr:contains("Resend Count") .value').text(offer.resend_count);
    }
  }

  function showNotification(message, type) {
    const notification = $('<div class=\"notification notification-' + type + '\">' + message + '</div>');
    $('body').append(notification);
    
    notification.fadeIn(300).delay(3000).fadeOut(300, function() {
      $(this).remove();
    });
  }

  /**
   * Initialize multi-preference resend modal functionality.
   */
  function initMultiPrefResendModal(context) {
    // Define global openResendModal function for multi-preference
    window.openResendModal = function(offerId, prefNum, submissionId) {
      console.log('openResendModal called with:', offerId, prefNum, submissionId);
      const modal = document.getElementById('resend-modal-multi-pref');
      if (modal) {
        document.getElementById('resend-offer-id').value = offerId;
        document.getElementById('resend-pref-num').value = prefNum;
        document.getElementById('resend-submission-id').value = submissionId;
        modal.style.display = 'block';
      } else {
        console.error('Modal #resend-modal-multi-pref not found');
      }
    };

    // Close modal handlers
    var closeButtons = context.querySelectorAll('#resend-modal-multi-pref .close-modal');
    closeButtons.forEach(function(btn) {
      if (!btn.dataset.multiPrefCloseAttached) {
        btn.dataset.multiPrefCloseAttached = 'true';
        btn.addEventListener('click', function() {
          const modal = document.getElementById('resend-modal-multi-pref');
          if (modal) modal.style.display = 'none';
        });
      }
    });

    // Close on outside click
    var modal = context.querySelector('#resend-modal-multi-pref');
    if (modal && !modal.dataset.outsideClickAttached) {
      modal.dataset.outsideClickAttached = 'true';
      window.addEventListener('click', function(event) {
        if (event.target === modal) {
          modal.style.display = 'none';
        }
      });
    }

    // Show/hide other reason text field
    var resendReason = context.querySelector('#resend-reason');
    if (resendReason && !resendReason.dataset.multiPrefChangeAttached) {
      resendReason.dataset.multiPrefChangeAttached = 'true';
      resendReason.addEventListener('change', function() {
        const otherGroup = document.getElementById('other-reason-group-multi-pref');
        const otherText = document.getElementById('other-reason-text-multi-pref');
        if (otherGroup && otherText) {
          if (this.value.toLowerCase().includes('other')) {
            otherGroup.style.display = 'block';
            otherText.required = true;
          } else {
            otherGroup.style.display = 'none';
            otherText.required = false;
          }
        }
      });
    }

    // Form submission handler
    var resendForm = context.querySelector('#resend-form-multi-pref');
    if (resendForm && !resendForm.dataset.multiPrefSubmitAttached) {
      resendForm.dataset.multiPrefSubmitAttached = 'true';
      resendForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const messageDiv = document.getElementById('resend-form-message');
        
        if (!messageDiv) return;
        
        // Show loading
        messageDiv.style.display = 'block';
        messageDiv.innerHTML = '<div style="color: #007bff;">⏳ Processing...</div>';
        
        // AJAX request to resend endpoint
        fetch('/dean/resend-offer-preference', {
          method: 'POST',
          body: formData,
          headers: {
            'X-Requested-With': 'XMLHttpRequest'
          }
        })
        .then(function(response) { return response.json(); })
        .then(function(data) {
          if (data.success) {
            messageDiv.innerHTML = '<div style="color: #28a745; padding: 10px; background: #d4edda; border-radius: 4px;">✅ ' + data.message + '</div>';
            setTimeout(function() {
              location.reload();
            }, 2000);
          } else {
            messageDiv.innerHTML = '<div style="color: #dc3545; padding: 10px; background: #f8d7da; border-radius: 4px;">❌ Error: ' + data.error + '</div>';
          }
        })
        .catch(function(error) {
          messageDiv.innerHTML = '<div style="color: #dc3545; padding: 10px; background: #f8d7da; border-radius: 4px;">❌ An error occurred. Please try again.</div>';
          console.error('Error:', error);
        });
      });
    }
  }

})(jQuery, Drupal);

