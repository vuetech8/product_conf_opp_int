/**
 * Dashboard interactions for AVT Internship Management System
 */

(function ($, Drupal, once) {
  'use strict';

  /**
   * Faculty Review Form Enhancement - Simplified
   */
  Drupal.behaviors.facultyReviewForm = {
    attach: function (context, settings) {
      // Simple form validation without complex interactions
      const form = once('review-form', '#reviewForm', context)[0];
      if (!form) return;

      const statusSelect = form.querySelector('#faculty_review_status');
      const submitBtn = form.querySelector('#submitBtn');
      
      if (!statusSelect || !submitBtn) return;

      // Simple form validation
      form.addEventListener("submit", function(e) {
        const status = statusSelect.value;
        
        if (!status) {
          e.preventDefault();
          alert("⚠️ Please select a review status before saving.");
          statusSelect.focus();
          return false;
        }
        
        // Show loading state
        submitBtn.disabled = true;
        submitBtn.innerHTML = "⏳ Saving Review...";
        
        return true;
      });
    }
  };

  /**
   * Dashboard behavior for enhanced user experience.
   */
  Drupal.behaviors.avtInternshipDashboard = {
    attach: function (context, settings) {
      
      // Add loading states for action buttons
      const actionButtons = context.querySelectorAll('.action-btn');
      actionButtons.forEach(function(element) {
        if (!element || element.hasAttribute('data-dashboard-loading')) return;
        element.setAttribute('data-dashboard-loading', 'true');
        
        element.addEventListener('click', function() {
          var btn = this;
          if (btn && btn.classList) {
            btn.classList.add('loading');
            
            // Remove loading state after navigation (in case of back button)
            setTimeout(function() {
              if (btn && btn.classList) {
                btn.classList.remove('loading');
              }
            }, 2000);
          }
        });
      });
      
      // Add hover effects and tooltips
      const statCards = context.querySelectorAll('.stat-card');
      statCards.forEach(function(element) {
        if (!element || element.hasAttribute('data-stat-hover')) return;
        element.setAttribute('data-stat-hover', 'true');
        
        element.addEventListener('mouseenter', function() {
          if (this && this.classList) {
            this.classList.add('hover-effect');
          }
        });
        element.addEventListener('mouseleave', function() {
          if (this && this.classList) {
            this.classList.remove('hover-effect');
          }
        });
      });
      
      // Auto-refresh stats every 5 minutes (300000ms)
      if (context === document) {
        setInterval(function() {
          refreshDashboardStats();
        }, 300000);
      }
      
      // Notification handling
      const approvalItems = context.querySelectorAll('.approval-item');
      approvalItems.forEach(function(element) {
        if (!element || element.hasAttribute('data-approval-attention')) return;
        element.setAttribute('data-approval-attention', 'true');
        
        var countElement = element.querySelector('.approval-count');
        if (countElement && countElement.textContent) {
          var count = parseInt(countElement.textContent, 10);
          
          if (!isNaN(count) && count > 0) {
            element.classList.add('has-items');
            
            // Add subtle pulse animation for urgent items
            if (count > 5) {
              element.classList.add('urgent');
            }
          }
        }
      });
      
      // Quick search functionality
      const quickSearch = context.querySelector('#dashboard-quick-search');
      if (quickSearch && !quickSearch.hasAttribute('data-quick-search')) {
        quickSearch.setAttribute('data-quick-search', 'true');
        quickSearch.addEventListener('input', function() {
          if (this && this.value !== undefined) {
            var searchTerm = this.value.toLowerCase();
            filterDashboardItems(searchTerm);
          }
        });
      }
      
      // Smooth scrolling for anchor links
      const anchorLinks = context.querySelectorAll('a[href^="#"]');
      anchorLinks.forEach(function(element) {
        if (!element || element.hasAttribute('data-smooth-scroll')) return;
        element.setAttribute('data-smooth-scroll', 'true');
        
        element.addEventListener('click', function(e) {
          var href = this.getAttribute('href');
          if (!href || href === '#') return;
          
          e.preventDefault();
          var target = document.querySelector(href);
          
          if (target && target.offsetTop !== undefined) {
            window.scrollTo({
              top: target.offsetTop - 100,
              behavior: 'smooth'
            });
          }
        });
      });
    }
  };

  Drupal.behaviors.shareLinkCopy = {
    attach: function (context) {
      const buttons = once('share-link-copy', '.copy-url-btn', context);
      buttons.forEach(function(button) {
        button.addEventListener('click', function() {
          const targetId = button.getAttribute('data-copy-target');
          if (!targetId) {
            return;
          }

          const input = document.getElementById(targetId);
          if (!input) {
            return;
          }

          const textToCopy = input.value || input.getAttribute('value') || '';
          copyTextToClipboard(textToCopy, input, button);
        });
      });
    }
  };
  
  /**
   * Refresh dashboard statistics via AJAX.
   */
  function refreshDashboardStats() {
    // Only refresh if page is visible (performance optimization)
    if (document.visibilityState === 'visible') {
      $.ajax({
        url: '/internship/dashboard/stats',
        method: 'GET',
        dataType: 'json',
        success: function(data) {
          updateStatCards(data);
        },
        error: function() {
          console.log('Failed to refresh dashboard stats');
        }
      });
    }
  }

  function copyTextToClipboard(text, input, button) {
    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(text).then(function() {
        showCopySuccess(button);
      }).catch(function() {
        fallbackCopy(input, button);
      });
    } else {
      fallbackCopy(input, button);
    }
  }

  function fallbackCopy(input, button) {
    try {
      input.select();
      input.setSelectionRange(0, 99999);
      const successful = document.execCommand('copy');
      if (successful) {
        showCopySuccess(button);
      } else {
        showCopyError(button);
      }
    } catch (err) {
      showCopyError(button);
    }
  }

  function showCopySuccess(button) {
    const originalText = button.innerHTML;
    button.innerHTML = '✅ Copied!';
    button.classList.remove('btn-primary');
    button.classList.add('btn-success');
    setTimeout(function() {
      button.innerHTML = originalText;
      button.classList.remove('btn-success');
      button.classList.add('btn-primary');
    }, 2000);
  }

  function showCopyError(button) {
    const originalText = button.innerHTML;
    button.innerHTML = '❌ Failed';
    button.classList.remove('btn-primary');
    button.classList.add('btn-danger');
    setTimeout(function() {
      button.innerHTML = originalText;
      button.classList.remove('btn-danger');
      button.classList.add('btn-primary');
    }, 2000);
  }
  
  /**
   * Update stat cards with new data.
   */
  function updateStatCards(data) {
    $('.stat-number').each(function() {
      var $statCard = $(this).closest('.stat-card');
      var statType = $statCard.data('stat-type');
      
      if (data[statType] !== undefined) {
        var $number = $(this);
        var currentValue = parseInt($number.text(), 10);
        var newValue = data[statType];
        
        // Animate number change
        if (currentValue !== newValue) {
          $number.addClass('updating');
          animateNumber($number, currentValue, newValue);
        }
      }
    });
  }
  
  /**
   * Animate number transitions.
   */
  function animateNumber($element, from, to) {
    var duration = 1000;
    var startTime = performance.now();
    
    function updateNumber(currentTime) {
      var elapsed = currentTime - startTime;
      var progress = Math.min(elapsed / duration, 1);
      
      // Easing function
      var easedProgress = 1 - Math.pow(1 - progress, 3);
      var currentValue = Math.round(from + (to - from) * easedProgress);
      
      $element.text(currentValue);
      
      if (progress < 1) {
        requestAnimationFrame(updateNumber);
      } else {
        $element.removeClass('updating');
      }
    }
    
    requestAnimationFrame(updateNumber);
  }
  
  /**
   * Filter dashboard items based on search term.
   */
  function filterDashboardItems(searchTerm) {
    $('.application-item, .topic-item, .pending-item').each(function() {
      var $item = $(this);
      var text = $item.text().toLowerCase();
      
      if (text.indexOf(searchTerm) === -1) {
        $item.hide();
      } else {
        $item.show();
      }
    });
  }
  
  /**
   * Handle real-time notifications.
   */
  function handleNotifications() {
    // Check for new notifications every 2 minutes
    setInterval(function() {
      if (document.visibilityState === 'visible') {
        checkForNewNotifications();
      }
    }, 120000);
  }
  
  /**
   * Check for new notifications via AJAX.
   */
  function checkForNewNotifications() {
    $.ajax({
      url: '/internship/notifications/check',
      method: 'GET',
      dataType: 'json',
      success: function(data) {
        if (data.hasNew) {
          showNotificationBadge(data.count);
        }
      }
    });
  }
  
  /**
   * Show notification badge.
   */
  function showNotificationBadge(count) {
    var $badge = $('.notification-badge');
    
    if ($badge.length === 0) {
      $badge = $('<span class="notification-badge"></span>');
      $('.dashboard-header').append($badge);
    }
    
    $badge.text(count).addClass('visible');
    
    // Auto-hide after 10 seconds
    setTimeout(function() {
      $badge.removeClass('visible');
    }, 10000);
  }

  // Initialize notifications on page load
  $(document).ready(function() {
    if ($('.dashboard-header').length > 0) {
      handleNotifications();
    }
  });

})(jQuery, Drupal, once);
