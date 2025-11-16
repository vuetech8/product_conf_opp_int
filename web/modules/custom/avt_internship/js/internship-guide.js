(function ($, Drupal, once) {
  "use strict";

  /**
   * JavaScript behaviors for AVT Internship User Guide.
   */
  Drupal.behaviors.avtInternshipGuide = {
    attach: function (context, settings) {
      this.initTableOfContents(context);
      this.initSectionNavigation(context);
      this.initSearchFunctionality(context);
      this.initPrintSupport(context);
    },

    /**
     * Initialize table of contents functionality
     */
    initTableOfContents: function (context) {
      var $toc = $(".guide-toc", context);
      if ($toc.length === 0) return;

      // Add collapse/expand functionality
      once("toc-toggle", $toc.find("h2")).forEach(function(element) {
        element.addEventListener('click', function(e) {
          e.preventDefault();
          $toc.toggleClass("collapsed");

          // Save state in localStorage
          var isCollapsed = $toc.hasClass("collapsed");
          localStorage.setItem("internship-guide-toc-collapsed", isCollapsed);
        });
      });

      // Restore collapsed state from localStorage
      var isCollapsed =
        localStorage.getItem("internship-guide-toc-collapsed") === "true";
      if (isCollapsed) {
        $toc.addClass("collapsed");
      }

      // Remove sticky behavior since it was causing layout issues
      // TOC now flows naturally with the content

      // Smooth scrolling for TOC links
      once("toc-scroll", $toc.find('a[href^="#"]')).forEach(function(element) {
        element.addEventListener('click', function(e) {
          e.preventDefault();
          var target = document.querySelector(this.getAttribute("href"));
          if (target) {
            window.scrollTo({
              top: target.offsetTop - 100,
              behavior: 'smooth'
            });

            // Update active TOC item
            $toc.find("li").removeClass("active");
            $(this).closest("li").addClass("active");
          }
        });
      });

      // Highlight current section in TOC
      this.updateTocHighlight();
      $(window).scroll($.throttle(100, this.updateTocHighlight));
    },

    /**
     * Update TOC highlight based on scroll position
     */
    updateTocHighlight: function () {
      var scrollTop = $(window).scrollTop();
      var $sections = $(".guide-section[id]");
      var current = "";

      $sections.each(function () {
        var top = $(this).offset().top - 120;
        if (scrollTop >= top) {
          current = $(this).attr("id");
        }
      });

      if (current) {
        $(".guide-toc li").removeClass("active");
        $('.guide-toc a[href="#' + current + '"]')
          .closest("li")
          .addClass("active");
      }
    },

    /**
     * Initialize section navigation
     */
    initSectionNavigation: function (context) {
      // Add expand/collapse functionality to sections
      once("section-toggle", ".section-header", context).forEach(function(element) {
        element.addEventListener('click', function() {
          var $section = $(this).closest(".guide-section");
          var $content = $section.find(".section-content");

          $content.slideToggle(300);
          $section.toggleClass("collapsed");

          // Update icon
          var $icon = $(this).find(".toggle-icon");
          $icon.text($section.hasClass("collapsed") ? "+" : "−");
        });
      });

      // Add navigation buttons between sections
      this.addSectionNavigation(context);
    },

    /**
     * Add previous/next navigation between sections
     */
    addSectionNavigation: function (context) {
      var $sections = $(".guide-section", context);

      $sections.each(function (index) {
        var $nav = $('<div class="section-nav"></div>');

        if (index > 0) {
          var prevTitle = $sections
            .eq(index - 1)
            .find(".section-header h3")
            .text();
          var prevId = $sections.eq(index - 1).attr("id");
          $nav.append(
            '<a href="#' + prevId + '" class="nav-prev">← ' + prevTitle + "</a>"
          );
        }

        if (index < $sections.length - 1) {
          var nextTitle = $sections
            .eq(index + 1)
            .find(".section-header h3")
            .text();
          var nextId = $sections.eq(index + 1).attr("id");
          $nav.append(
            '<a href="#' + nextId + '" class="nav-next">' + nextTitle + " →</a>"
          );
        }

        if ($nav.children().length > 0) {
          $(this).append($nav);
        }
      });
    },

    /**
     * Initialize search functionality
     */
    initSearchFunctionality: function (context) {
      // Add search box to guide
      var $searchBox = $(
        '<div class="guide-search">' +
          '<input type="text" placeholder="Search guide..." id="guide-search-input">' +
          '<button type="button" id="guide-search-clear">×</button>' +
          "</div>"
      );

      $(".user-guide", context).prepend($searchBox);

      var $input = $("#guide-search-input", context);
      var $clear = $("#guide-search-clear", context);

      // Search functionality
      once("guide-search", $input).forEach(function(element) {
        var searchTimeout;
        element.addEventListener('input', function() {
          clearTimeout(searchTimeout);
          var query = this.value.toLowerCase();
          searchTimeout = setTimeout(function() {
            Drupal.behaviors.avtInternshipGuide.performSearch(query, context);
          }, 300);
        });
      });

      // Clear search
      once("guide-clear", $clear).forEach(function(element) {
        element.addEventListener('click', function() {
          $input.val("");
          Drupal.behaviors.avtInternshipGuide.clearSearch(context);
        });
      });
    },

    /**
     * Perform search in guide content
     */
    performSearch: function (query, context) {
      var $sections = $(".guide-section", context);

      if (!query) {
        this.clearSearch(context);
        return;
      }

      var hasResults = false;

      $sections.each(function () {
        var $section = $(this);
        var text = $section.text().toLowerCase();

        if (text.indexOf(query) !== -1) {
          $section.removeClass("search-hidden").addClass("search-match");
          hasResults = true;

          // Highlight matching text
          Drupal.behaviors.avtInternshipGuide.highlightText($section, query);
        } else {
          $section.addClass("search-hidden").removeClass("search-match");
        }
      });

      // Show/hide no results message
      $(".search-no-results").remove();
      if (!hasResults) {
        $(".user-guide", context).append(
          '<div class="search-no-results">No results found for "' +
            query +
            '"</div>'
        );
      }
    },

    /**
     * Clear search results
     */
    clearSearch: function (context) {
      $(".guide-section", context).removeClass("search-hidden search-match");
      $(".search-highlight").contents().unwrap();
      $(".search-no-results").remove();
    },

    /**
     * Highlight text in search results
     */
    highlightText: function ($element, query) {
      // Remove existing highlights
      $element.find(".search-highlight").contents().unwrap();

      // Add new highlights
      var regex = new RegExp(
        "(" + query.replace(/[.*+?^${}()|[\]\\]/g, "\\$&") + ")",
        "gi"
      );

      $element.find("p, li, td, th, h1, h2, h3, h4, h5, h6").each(function () {
        var $this = $(this);
        if ($this.children().length === 0) {
          var html = $this.html();
          var newHtml = html.replace(
            regex,
            '<span class="search-highlight">$1</span>'
          );
          $this.html(newHtml);
        }
      });
    },

    /**
     * Initialize print support
     */
    initPrintSupport: function (context) {
      // Add print button
      var $printBtn = $(
        '<button type="button" class="btn-print">Print Guide</button>'
      );
      $(".guide-header", context).append($printBtn);

      once("guide-print", $printBtn).forEach(function(element) {
        element.addEventListener('click', function() {
          // Expand all sections before printing
          $(".guide-section.collapsed .section-content").show();
          $(".guide-section").removeClass("collapsed");

          // Clear search highlighting
          Drupal.behaviors.avtInternshipGuide.clearSearch(context);

          // Print
          window.print();
        });
      });
    },
  };

  /**
   * Utility functions for guide
   */
  Drupal.avtInternshipGuide = {
    /**
     * Scroll to section by ID
     */
    scrollToSection: function (sectionId) {
      var $target = $("#" + sectionId);
      if ($target.length) {
        $("html, body").animate(
          {
            scrollTop: $target.offset().top - 100,
          },
          500
        );
      }
    },

    /**
     * Toggle all sections
     */
    toggleAllSections: function (expand) {
      var $sections = $(".guide-section");
      if (expand) {
        $sections.removeClass("collapsed");
        $sections.find(".section-content").show();
        $(".toggle-icon").text("−");
      } else {
        $sections.addClass("collapsed");
        $sections.find(".section-content").hide();
        $(".toggle-icon").text("+");
      }
    },
  };

  // jQuery debounce function
  $.debounce = function (delay, fn) {
    var timer = null;
    return function () {
      var context = this,
        args = arguments;
      clearTimeout(timer);
      timer = setTimeout(function () {
        fn.apply(context, args);
      }, delay);
    };
  };

  // jQuery throttle function
  $.throttle = function (delay, fn) {
    var timer = null;
    return function () {
      var context = this,
        args = arguments;
      if (timer === null) {
        timer = setTimeout(function () {
          fn.apply(context, args);
          timer = null;
        }, delay);
      }
    };
  };
})(jQuery, Drupal, once);
