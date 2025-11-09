(function ($, Drupal) {
  "use strict";

  Drupal.behaviors.opportunityUserGuide = {
    attach: function (context, settings) {
      // Collapsible Table of Contents
      $(".guide-toc h2", context)
        .once("toc-toggle")
        .on("click", function () {
          var $toc = $(this).parent(".guide-toc");
          $toc.toggleClass("collapsed");

          if ($toc.hasClass("collapsed")) {
            $toc.find(".toc-list").slideUp(300);
          } else {
            $toc.find(".toc-list").slideDown(300);
          }
        });

      // Smooth scrolling for internal links
      $('.toc-list a[href^="#"]', context)
        .once("smooth-scroll")
        .on("click", function (e) {
          e.preventDefault();
          var target = $($(this).attr("href"));
          if (target.length) {
            $("html, body").animate(
              {
                scrollTop: target.offset().top - 80,
              },
              500
            );
          }
        });

      // Auto-expand/collapse TOC based on screen size
      function adjustTOC() {
        var $toc = $(".guide-toc");
        if ($(window).width() < 768) {
          $toc.addClass("collapsed");
          $toc.find(".toc-list").hide();
        } else {
          $toc.removeClass("collapsed");
          $toc.find(".toc-list").show();
        }
      }

      // Adjust on load and resize
      adjustTOC();
      $(window).on("resize.guide-toc", adjustTOC);

      // Active section highlighting
      $(window).on("scroll.guide-highlight", function () {
        var scrollPos = $(window).scrollTop() + 100;

        $(".guide-section").each(function () {
          var $section = $(this);
          var sectionTop = $section.offset().top;
          var sectionBottom = sectionTop + $section.outerHeight();
          var sectionId = $section.attr("id");

          if (scrollPos >= sectionTop && scrollPos < sectionBottom) {
            $(".toc-list a").removeClass("active");
            $('.toc-list a[href="#' + sectionId + '"]').addClass("active");
          }
        });
      });

      // Back to top button
      var $backToTop = $(
        '<button class="back-to-top" title="Back to top">↑</button>'
      );
      $("body").append($backToTop);

      $(window).on("scroll.back-to-top", function () {
        if ($(window).scrollTop() > 300) {
          $backToTop.fadeIn();
        } else {
          $backToTop.fadeOut();
        }
      });

      $backToTop.on("click", function () {
        $("html, body").animate({ scrollTop: 0 }, 500);
      });
    },

    detach: function (context, settings, trigger) {
      if (trigger === "unload") {
        $(window).off("resize.guide-toc");
        $(window).off("scroll.guide-highlight");
        $(window).off("scroll.back-to-top");
      }
    },
  };
})(jQuery, Drupal);
