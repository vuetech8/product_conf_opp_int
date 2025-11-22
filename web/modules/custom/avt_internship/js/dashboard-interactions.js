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
      once('dashboard-loading', '.action-btn', context).forEach(function(element) {
        element.addEventListener('click', function() {
          var btn = this;
          btn.classList.add('loading');
          
          // Remove loading state after navigation (in case of back button)
          setTimeout(function() {
            btn.classList.remove('loading');
          }, 2000);
        });
      });
      
      // Add hover effects and tooltips
      once('stat-hover', '.stat-card', context).forEach(function(element) {
        element.addEventListener('mouseenter', function() {
          this.classList.add('hover-effect');
        });
        element.addEventListener('mouseleave', function() {
          this.classList.remove('hover-effect');
        });
      });
      
      // Auto-refresh stats every 5 minutes (300000ms)
      if (context === document) {
        setInterval(function() {
          refreshDashboardStats();
        }, 300000);
      }
      
      // Notification handling
      once('approval-attention', '.approval-item', context).forEach(function(element) {
        var countElement = element.querySelector('.approval-count');
        if (countElement) {
          var count = parseInt(countElement.textContent, 10);
          
          if (count > 0) {
            element.classList.add('has-items');
            
            // Add subtle pulse animation for urgent items
            if (count > 5) {
              element.classList.add('urgent');
            }
          }
        }
      });
      
      // Quick search functionality
      once('quick-search', '#dashboard-quick-search', context).forEach(function(element) {
        element.addEventListener('input', function() {
          var searchTerm = this.value.toLowerCase();
          filterDashboardItems(searchTerm);
        });
      });
      
      // Smooth scrolling for anchor links
      once('smooth-scroll', 'a[href^="#"]', context).forEach(function(element) {
        element.addEventListener('click', function(e) {
          e.preventDefault();
          var target = document.querySelector(this.getAttribute('href'));
          
          if (target) {
            window.scrollTo({
              top: target.offsetTop - 100,
              behavior: 'smooth'
            });
          }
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

  /**
   * Filter applications by faculty review status - Dean Dashboard
   */
  window.filterApplicationsByFacultyStatus = function(status) {
    const rows = document.querySelectorAll('.applications-table tbody tr');
    let visibleCount = 0;
    
    // Categories for grouping multiple statuses
    const acceptedStatuses = ['recommended', 'accept', 'approved'];
    const rejectedStatuses = ['not_recommended', 'reject', 'rejected'];
    const pendingStatuses = ['pending', ''];
    
    rows.forEach(row => {
      const filterCategory = row.getAttribute('data-faculty-filter');
      const actualStatus = row.getAttribute('data-faculty-status');
      
      if (!filterCategory) return; // Skip rows without filter attribute
      
      let shouldShow = false;
      
      if (status === 'all') {
        shouldShow = true;
      } else if (status === 'accepted' && filterCategory === 'accepted') {
        shouldShow = true;
      } else if (status === 'rejected' && filterCategory === 'rejected') {
        shouldShow = true;
      } else if (status === 'pending' && filterCategory === 'pending') {
        shouldShow = true;
      } else if (actualStatus === status) {
        // Match specific status values
        shouldShow = true;
      }
      
      if (shouldShow) {
        row.style.display = '';
        visibleCount++;
      } else {
        row.style.display = 'none';
      }
    });
    
    // Show message if no results
    const tbody = document.querySelector('.applications-table tbody');
    let noResultsRow = tbody ? tbody.querySelector('.no-filter-results') : null;
    
    if (visibleCount === 0 && tbody) {
      if (!noResultsRow) {
        noResultsRow = document.createElement('tr');
        noResultsRow.className = 'no-filter-results';
        noResultsRow.innerHTML = '<td colspan="8" class="text-center py-4"><em>No applications match the selected filters.</em></td>';
        tbody.appendChild(noResultsRow);
      }
      noResultsRow.style.display = '';
    } else if (noResultsRow) {
      noResultsRow.style.display = 'none';
    }
  };
  
  /**
   * Advanced dual filter - Filter by both Faculty and Dean/SA status
   */
  window.filterApplications = function() {
    const facultyFilter = document.getElementById('facultyStatusFilter')?.value || 'all';
    const deanSaFilter = document.getElementById('deanSaStatusFilter')?.value || 'all';
    const rows = document.querySelectorAll('.applications-table tbody tr');
    let visibleCount = 0;
    
    rows.forEach(row => {
      const filterCategory = row.getAttribute('data-faculty-filter');
      const facultyStatus = row.getAttribute('data-faculty-status');
      const deanSaStatus = row.getAttribute('data-dean-sa-status');
      
      if (!filterCategory) return; // Skip rows without filter attributes
      
      let showByFacultyFilter = false;
      let showByDeanSaFilter = false;
      
      // Check faculty filter
      if (facultyFilter === 'all') {
        showByFacultyFilter = true;
      } else if (facultyFilter === 'accepted' && filterCategory === 'accepted') {
        showByFacultyFilter = true;
      } else if (facultyFilter === 'rejected' && filterCategory === 'rejected') {
        showByFacultyFilter = true;
      } else if (facultyFilter === 'pending' && filterCategory === 'pending') {
        showByFacultyFilter = true;
      } else if (facultyStatus === facultyFilter) {
        showByFacultyFilter = true;
      }
      
      // Check Dean/SA filter
      if (deanSaFilter === 'all') {
        showByDeanSaFilter = true;
      } else if (deanSaStatus === deanSaFilter) {
        showByDeanSaFilter = true;
      }
      
      // Show row only if it matches both filters
      if (showByFacultyFilter && showByDeanSaFilter) {
        row.style.display = '';
        visibleCount++;
      } else {
        row.style.display = 'none';
      }
    });
    
    // Show message if no results
    const tbody = document.querySelector('.applications-table tbody');
    let noResultsRow = tbody ? tbody.querySelector('.no-filter-results') : null;
    
    if (visibleCount === 0 && tbody) {
      if (!noResultsRow) {
        noResultsRow = document.createElement('tr');
        noResultsRow.className = 'no-filter-results';
        noResultsRow.innerHTML = '<td colspan="8" class="text-center py-4"><em>No applications match the selected filters.</em></td>';
        tbody.appendChild(noResultsRow);
      }
      noResultsRow.style.display = '';
    } else if (noResultsRow) {
      noResultsRow.style.display = 'none';
    }
  };
  
  /**
   * Reset all filters to default
   */
  window.resetAllFilters = function() {
    const facultyFilter = document.getElementById('facultyStatusFilter');
    const deanSaFilter = document.getElementById('deanSaStatusFilter');
    
    if (facultyFilter) {
      facultyFilter.value = 'accepted';
    }
    if (deanSaFilter) {
      deanSaFilter.value = 'all';
    }
    
    filterApplications();
  };

  // Initialize notifications on page load
  $(document).ready(function() {
    if ($('.dashboard-header').length > 0) {
      handleNotifications();
    }
    
    // Apply default filter on dean dashboard page load (show only accepted by faculty)
    if ($('#facultyStatusFilter').length > 0) {
      // Use the new dual filter function if both filters exist
      if ($('#deanSaStatusFilter').length > 0) {
        filterApplications();
      } else {
        // Fallback to single filter
        filterApplicationsByFacultyStatus('accepted');
      }
    }
  });

})(jQuery, Drupal, once);