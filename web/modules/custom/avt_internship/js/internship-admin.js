(function ($, Drupal) {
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
      $('.dashboard-nav a[href^="#"]', context)
        .once("dashboard-scroll")
        .click(function (e) {
          e.preventDefault();
          var target = $(this.getAttribute("href"));
          if (target.length) {
            $("html, body").animate(
              {
                scrollTop: target.offset().top - 20,
              },
              500
            );
          }
        });

      // Auto-refresh statistics every 5 minutes
      if ($(".statistics-grid", context).length) {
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
      $(".stat-card", context)
        .once("stat-hover")
        .hover(
          function () {
            $(this).addClass("stat-card-hover");
          },
          function () {
            $(this).removeClass("stat-card-hover");
          }
        );

      // Add click-to-expand functionality for detailed stats
      $(".stat-card", context)
        .once("stat-expand")
        .click(function () {
          var details = $(this).find(".stat-details");
          if (details.length) {
            details.slideToggle(300);
            $(this).toggleClass("expanded");
          }
        });
    },

    /**
     * Initialize quick actions functionality
     */
    initQuickActions: function (context) {
      // Add confirmation for critical actions
      $(".quick-action.critical", context)
        .once("action-confirm")
        .click(function (e) {
          if (!confirm("Are you sure you want to perform this action?")) {
            e.preventDefault();
            return false;
          }
        });

      // Add loading states for actions
      $(".quick-action", context)
        .once("action-loading")
        .click(function () {
          $(this)
            .addClass("loading")
            .prepend('<span class="loading-spinner">⟳</span>');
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
})(jQuery, Drupal);
