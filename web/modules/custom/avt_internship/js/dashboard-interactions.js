/**
 * Dashboard interactions for AVT Internship Management System
 */

(function ($, Drupal) {
  'use strict';

  /**
   * Faculty Review Form Enhancement - Simplified
   */
  Drupal.behaviors.facultyReviewForm = {
    attach: function (context, settings) {
      // Simple form validation without complex interactions
      const form = document.getElementById("reviewForm");
      if (!form) return;

      const statusSelect = document.getElementById("faculty_review_status");
      const submitBtn = document.getElementById("submitBtn");
      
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
      $('.action-btn', context).once('dashboard-loading').on('click', function() {
        var $btn = $(this);
        $btn.addClass('loading');
        
        // Remove loading state after navigation (in case of back button)
        setTimeout(function() {
          $btn.removeClass('loading');
        }, 2000);
      });
      
      // Add hover effects and tooltips
      $('.stat-card', context).once('stat-hover').hover(
        function() {
          $(this).addClass('hover-effect');
        },
        function() {
          $(this).removeClass('hover-effect');
        }
      );
      
      // Auto-refresh stats every 5 minutes (300000ms)
      if (context === document) {
        setInterval(function() {
          refreshDashboardStats();
        }, 300000);
      }
      
      // Notification handling
      $('.approval-item', context).once('approval-attention').each(function() {
        var $item = $(this);
        var count = parseInt($item.find('.approval-count').text(), 10);
        
        if (count > 0) {
          $item.addClass('has-items');
          
          // Add subtle pulse animation for urgent items
          if (count > 5) {
            $item.addClass('urgent');
          }
        }
      });
      
      // Quick search functionality
      $('#dashboard-quick-search', context).once('quick-search').on('input', function() {
        var searchTerm = $(this).val().toLowerCase();
        filterDashboardItems(searchTerm);
      });
      
      // Smooth scrolling for anchor links
      $('a[href^="#"]', context).once('smooth-scroll').on('click', function(e) {
        e.preventDefault();
        var target = $($(this).attr('href'));
        
        if (target.length) {
          $('html, body').animate({
            scrollTop: target.offset().top - 100
          }, 600);
        }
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

})(jQuery, Drupal);