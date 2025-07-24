/**
 * @file
 * Read More/Less Block JavaScript functionality
 */

(function ($, Drupal, once) {
  "use strict";

  Drupal.behaviors.readMoreBlock = {
    attach: function (context, settings) {
      // Initialize all read-more containers
      once(
        "read-more-init",
        ".read-more-block, .read-more-formatter",
        context
      ).forEach(function (container) {
        const $container = $(container);
        const $trimmed = $container.find(
          ".read-more-block__trimmed, .read-more-formatter__trimmed"
        );
        const $full = $container.find(
          ".read-more-block__full, .read-more-formatter__full"
        );

        // Ensure proper initial state
        if ($trimmed.length && $full.length) {
          $trimmed.show();
          $full.hide();
        }
      });

      // Use event delegation to handle all read-more-toggle buttons
      $(context).on("click", ".read-more-toggle", function (e) {
        e.preventDefault();

        const $clickedButton = $(this);
        const blockId = $clickedButton.data("block-id");
        const $container = $("#" + blockId);
        const $trimmed = $container.find(
          ".read-more-block__trimmed, .read-more-formatter__trimmed"
        );
        const $full = $container.find(
          ".read-more-block__full, .read-more-formatter__full"
        );
        const isAnimated = $container.hasClass("animated");

        // Check current state based on which span is visible
        const isCurrentlyExpanded = $full.is(":visible");

        if (!isCurrentlyExpanded) {
          // Expand - show full content, hide trimmed
          if (isAnimated) {
            $trimmed.fadeOut(300, function () {
              $full.fadeIn(300);
            });
          } else {
            $trimmed.hide();
            $full.show();
          }

          // Smooth scroll to container if it's long
          setTimeout(
            function () {
              if ($full.height() > 500) {
                $("html, body").animate(
                  {
                    scrollTop: $container.offset().top - 20,
                  },
                  300
                );
              }
            },
            isAnimated ? 350 : 50
          );
        } else {
          // Collapse - show trimmed content, hide full
          if (isAnimated) {
            $full.fadeOut(300, function () {
              $trimmed.fadeIn(300);
            });
          } else {
            $full.hide();
            $trimmed.show();
          }

          // Scroll back to top of container
          setTimeout(
            function () {
              $("html, body").animate(
                {
                  scrollTop: $container.offset().top - 20,
                },
                300
              );
            },
            isAnimated ? 350 : 50
          );
        }
      });
    },
  };
})(jQuery, Drupal, once);
