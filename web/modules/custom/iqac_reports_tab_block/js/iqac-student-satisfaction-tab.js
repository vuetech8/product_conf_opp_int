(function ($, Drupal) {
  "use strict";

  Drupal.behaviors.iqacStudentSatisfactionTab = {
    attach: function (context, settings) {
      // Handle clicks on categories without children (simple buttons)
      $('.category-without-children[data-bs-toggle="tab"]', context)
        .not(".js-processed")
        .addClass("js-processed")
        .on("click", function (e) {
          e.preventDefault();
          e.stopPropagation();

          // Remove active class from all buttons
          $(".accordion-button").removeClass("active");
          $(".list-group-item .btn-link").removeClass("active");
          $(".category-without-children").removeClass("active");

          // Add active class to clicked button
          $(this).addClass("active");

          // Hide all tab panes
          $(".tab-pane").removeClass("show active");

          // Show the target tab pane
          var target = $(this).data("bs-target");
          var targetElement = $(target);
          if (targetElement.length) {
            targetElement.addClass("show active");
          }
        });

      // Handle clicks on child categories
      $('.list-group-item .btn-link[data-bs-toggle="tab"]', context)
        .not(".js-processed")
        .addClass("js-processed")
        .on("click", function (e) {
          e.preventDefault();
          e.stopPropagation();

          // Remove active class from all buttons
          $(".accordion-button").removeClass("active");
          $(".list-group-item .btn-link").removeClass("active");
          $(".category-without-children").removeClass("active");

          // Add active class to clicked button
          $(this).addClass("active");

          // Hide all tab panes
          $(".tab-pane").removeClass("show active");

          // Show the target tab pane
          var target = $(this).data("bs-target");
          $(target).addClass("show active");
        });

      // Initialize first active tab if none is active (only once per context)
      if (!$(context).hasClass("iqac-student-satisfaction-tabs-initialized")) {
        $(context).addClass("iqac-student-satisfaction-tabs-initialized");

        if ($(".tab-pane.show.active", context).length === 0) {
          var targetTab = null;

          // Check for URL parameters to activate specific category
          var urlParams = new URLSearchParams(window.location.search);
          var categoryId = urlParams.get("category_id");
          var categorySlug = urlParams.get("category");

          if (categoryId) {
            // Look for tab with matching term ID in the target attribute
            targetTab = $(
              '[data-bs-toggle="tab"][data-bs-target*="' + categoryId + '"]',
              context
            ).first();
          } else if (categorySlug) {
            // Look for tab with matching slug/name
            targetTab = $('[data-bs-toggle="tab"]', context)
              .filter(function () {
                var tabText = $(this)
                  .text()
                  .toLowerCase()
                  .replace(/[^a-z0-9]/g, "-");
                return tabText.includes(categorySlug.toLowerCase());
              })
              .first();
          }

          // If no specific tab found via URL params, use the first available tab
          if (!targetTab || targetTab.length === 0) {
            var allTabs = $(
              '.category-without-children[data-bs-toggle="tab"], .list-group-item .btn-link[data-bs-toggle="tab"]',
              context
            );
            if (allTabs.length > 0) {
              targetTab = allTabs.first();
            }
          }

          if (targetTab && targetTab.length > 0) {
            // If it's a child category, expand its parent accordion first
            if (targetTab.closest(".list-group-item").length) {
              var accordionButton = targetTab
                .closest(".accordion-item")
                .find(".accordion-button");
              if (accordionButton.length) {
                var collapseTarget = accordionButton.attr("data-bs-target");
                if (collapseTarget) {
                  $(collapseTarget).addClass("show");
                  accordionButton
                    .removeClass("collapsed")
                    .attr("aria-expanded", "true");
                }
              }
            }

            targetTab.trigger("click");
          }
        }
      }
    },
  };
})(jQuery, Drupal);
