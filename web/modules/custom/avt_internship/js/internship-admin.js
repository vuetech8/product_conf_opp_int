(function ($, Drupal, once) {
  "use strict";

  /**
   * JavaScript behaviors for AVT Internship Admin Interface.
   */
  Drupal.behaviors.avtInternshipAdmin = {
    attach: function (context, settings) {
      // Initialize admin dashboard functionality
      this.initDashboard(context);
      this.initStatistics(context);
      this.initQuickActions(context);
    },

    /**
     * Initialize dashboard functionality
     */
    initDashboard: function (context) {
      // Add smooth scrolling for anchor links
      once("dashboard-scroll", '.dashboard-nav a[href^="#"]', context).forEach(function(element) {
        element.addEventListener('click', function(e) {
          e.preventDefault();
          var target = document.querySelector(this.getAttribute("href"));
          if (target) {
            window.scrollTo({
              top: target.offsetTop - 20,
              behavior: 'smooth'
            });
          }
        });
      });

      // Auto-refresh statistics every 5 minutes
      if (context.querySelector(".statistics-grid")) {
        setInterval(function () {
          Drupal.behaviors.avtInternshipAdmin.refreshStatistics();
        }, 300000); // 5 minutes
      }
    },

    /**
     * Initialize statistics functionality
     */
    initStatistics: function (context) {
      // Add hover effects to statistics cards
      once("stat-hover", ".stat-card", context).forEach(function(element) {
        element.addEventListener('mouseenter', function() {
          this.classList.add("stat-card-hover");
        });
        element.addEventListener('mouseleave', function() {
          this.classList.remove("stat-card-hover");
        });
      });

      // Add click-to-expand functionality for detailed stats
      once("stat-expand", ".stat-card", context).forEach(function(element) {
        element.addEventListener('click', function() {
          var details = this.querySelector(".stat-details");
          if (details) {
            if (details.style.display === 'none' || !details.style.display) {
              details.style.display = 'block';
              this.classList.add("expanded");
            } else {
              details.style.display = 'none';
              this.classList.remove("expanded");
            }
          }
        });
      });
    },

    /**
     * Initialize quick actions functionality
     */
    initQuickActions: function (context) {
      // Add confirmation for critical actions
      once("action-confirm", ".quick-action.critical", context).forEach(function(element) {
        element.addEventListener('click', function(e) {
          if (!confirm("Are you sure you want to perform this action?")) {
            e.preventDefault();
            return false;
          }
        });
      });

      // Add loading states for actions
      once("action-loading", ".quick-action", context).forEach(function(element) {
        element.addEventListener('click', function() {
          this.classList.add("loading");
          var spinner = document.createElement('span');
          spinner.className = 'loading-spinner';
          spinner.textContent = '⟳';
          this.insertBefore(spinner, this.firstChild);
        });
      });
    },

    /**
     * Refresh statistics data
     */
    refreshStatistics: function () {
      // This would typically make an AJAX call to get updated statistics
      console.log("Refreshing statistics...");
      // Implementation would depend on specific endpoint setup
    },
  };

  /**
   * Utility functions for internship admin
   */
  Drupal.avtInternshipAdmin = {
    /**
     * Show notification message
     */
    showNotification: function (message, type) {
      type = type || "status";
      var notification = $(
        '<div class="admin-notification ' + type + '">' + message + "</div>"
      );
      $(".admin-dashboard").prepend(notification);

      setTimeout(function () {
        notification.fadeOut(function () {
          $(this).remove();
        });
      }, 5000);
    },

    /**
     * Format numbers for display
     */
    formatNumber: function (num) {
      return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
    },

    /**
     * Initialize data tables if present
     */
    initDataTables: function () {
      if (typeof $.fn.DataTable !== "undefined") {
        $(".admin-data-table").DataTable({
          responsive: true,
          pageLength: 25,
          order: [[0, "desc"]],
          language: {
            search: "Search applications:",
            lengthMenu: "Show _MENU_ applications per page",
            info: "Showing _START_ to _END_ of _TOTAL_ applications",
          },
        });
      }
    },
  };
})(jQuery, Drupal, once);
