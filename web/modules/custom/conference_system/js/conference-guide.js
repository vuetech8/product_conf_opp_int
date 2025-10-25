(function ($, Drupal) {
  "use strict";

  Drupal.behaviors.conferenceGuide = {
    attach: function (context, settings) {
      // Toggle guide sections
      $(".section-header")
        .once("guide-toggle")
        .on("click", function () {
          var $header = $(this);
          var $content = $header.next(".section-content");
          var $icon = $header.find(".section-status");

          // Toggle content visibility
          $content.slideToggle(300);
          $content.toggleClass("active");

          // Toggle icon
          if ($content.hasClass("active")) {
            $icon.html("▼");
          } else {
            $icon.html("▶");
          }
        });

      // Progress tracker
      updateProgress();

      // Mark section as completed
      $(".mark-completed")
        .once("mark-completed")
        .on("click", function (e) {
          e.preventDefault();
          var sectionId = $(this).data("section");
          markSectionCompleted(sectionId);
          updateProgress();
        });

      function updateProgress() {
        var totalSteps = $(".progress-step").length;
        var completedSteps = $(".progress-step .step-circle.completed").length;
        var progressPercentage = (completedSteps / totalSteps) * 100;

        $(".progress-line").css("width", progressPercentage + "%");

        // Update step states
        $(".progress-step").each(function (index) {
          var $step = $(this);
          var $circle = $step.find(".step-circle");
          var $label = $step.find(".step-label");

          if (index < completedSteps) {
            $circle.addClass("completed").removeClass("active");
            $label.addClass("completed").removeClass("active");
          } else if (index === completedSteps) {
            $circle.addClass("active").removeClass("completed");
            $label.addClass("active").removeClass("completed");
          } else {
            $circle.removeClass("completed active");
            $label.removeClass("completed active");
          }
        });
      }

      function markSectionCompleted(sectionId) {
        // Mark section header as completed
        $('.section-header[data-section="' + sectionId + '"]')
          .addClass("completed")
          .removeClass("active");

        // You can add AJAX call here to save completion status
        console.log("Section " + sectionId + " marked as completed");
      }

      // Smooth scrolling for anchor links
      $('a[href^="#"]')
        .once("smooth-scroll")
        .on("click", function (e) {
          e.preventDefault();
          var target = $(this.getAttribute("href"));
          if (target.length) {
            $("html, body").animate(
              {
                scrollTop: target.offset().top - 100,
              },
              500
            );
          }
        });

      // Auto-expand first incomplete section
      setTimeout(function () {
        var $firstIncomplete = $(".section-header:not(.completed)").first();
        if ($firstIncomplete.length) {
          $firstIncomplete.addClass("active").trigger("click");
        }
      }, 500);
    },
  };
})(jQuery, Drupal);
