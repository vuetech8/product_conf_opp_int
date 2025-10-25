(function ($, Drupal) {
  "use strict";

  Drupal.behaviors.conferenceAdmin = {
    attach: function (context, settings) {
      // Auto-refresh system status
      setTimeout(function () {
        if ($(".system-status").length) {
          // You can add AJAX calls here to refresh status
          console.log("Conference Admin dashboard loaded");
        }
      }, 1000);

      // Animate stat numbers
      $(".stat-number").each(function () {
        var $this = $(this);
        var countTo = $this.attr("data-count") || $this.text();

        $({ countNum: 0 }).animate(
          {
            countNum: countTo,
          },
          {
            duration: 2000,
            easing: "linear",
            step: function () {
              $this.text(Math.floor(this.countNum));
            },
            complete: function () {
              $this.text(this.countNum);
            },
          }
        );
      });
    },
  };
})(jQuery, Drupal);
