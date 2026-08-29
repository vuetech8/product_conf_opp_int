/**
 * @file
 * Global utilities — final safe version for Drupal 11 plain JS.
 */

(function ($, Drupal, once) {
  "use strict";
  //// scaling funtion

  // function normalizeZoom() {
  //   let scale = 1 / (window.devicePixelRatio || 1);

  //   document.body.style.transform = `scale(${scale})`;
  //   document.body.style.transformOrigin = "0 0";

  //   // Fix width after scaling
  //   document.body.style.width = 100 * window.devicePixelRatio + "%";
  //   document.body.style.height = 100 * window.devicePixelRatio + "%";
  // }

  // normalizeZoom();
  // window.addEventListener("resize", normalizeZoom);
  //// scaling funtion end

  $(function () {
    $(".secondary-mobile-menu").on("click", function () {
      $(".secondary-menu-box").show();
    });
    $(".secondary-mobile-menu-close").on("click", function () {
      $(".secondary-menu-box").hide();
    });
  });

  // Fix for jQuery.type deprecation in newer jQuery versions
  if (typeof $.type !== "function") {
    $.type = function (obj) {
      if (obj == null) {
        return obj + "";
      }
      return typeof obj === "object" || typeof obj === "function"
        ? Object.prototype.toString.call(obj).slice(8, -1).toLowerCase()
        : typeof obj;
    };
  }

  /// Department scroll to sticky header
  $(window).scroll(function () {
    if ($(this).scrollTop() > 450) {
      //alert();
      //   $(".department-hero-slider").hide();
      //$(".title-block").show();
      $(".title-block-new").addClass("d-block");
    } else {
      //   $(".department-hero-slider").show();
      //$(".title-block").hide();
      $(".title-block-new").addClass("d-none");
      $(".title-block-new").removeClass("d-block");
    }
  });
  document.addEventListener("scroll", function () {
    const bannerTitle = document.querySelector(".inside-banner-title");
    if (!bannerTitle) return;
    const scrollY = window.scrollY;

    if (scrollY > 200) {
      bannerTitle.classList.add("scrolled");
    } else {
      bannerTitle.classList.remove("scrolled");
    }
  });
  /// Facilities popup slider
  $(document).ready(function () {
    var $items = $(".facilities-popup .col-lg-4 .list-group-item");
    var currentIndex = 0;
    var totalItems = $items.length;

    $items.removeClass("active").hide();
    $items.eq(currentIndex).addClass("active").show();

    setInterval(function () {
      $items.eq(currentIndex).removeClass("active").hide();
      currentIndex = (currentIndex + 1) % totalItems;
      $items.eq(currentIndex).addClass("active").show();
    }, 4000);
  });

  Drupal.behaviors.iist_bootstrap = {
    attach: function (context, settings) {
      if (typeof AOS !== "undefined") {
        AOS.init();
      }

      // Sticky navigation
      $(document).ready(function () {
        const $navbar = $(".navigation-section");
        $(window).on("scroll", function () {
          // if ($(window).scrollTop() > 50) {
          //   $navbar.addClass("sticky-nav");
          // } else {
          //   $navbar.removeClass("sticky-nav");
          // }
        });
      });

      // About video play - moved into Drupal behaviors for proper dependency handling
      once("videoPlayPause", "#heroVideo", context).forEach(function (
        videoElement
      ) {
        const $video = $(videoElement);
        const video = $video.get(0);
        const $playPauseBtn = $("#playPauseBtn");
        const $icon = $playPauseBtn.find("i");

        if (video && $playPauseBtn.length > 0) {
          video.addEventListener("loadeddata", function () {
            updateIcon();
          });

          function updateIcon() {
            if (video.paused) {
              $icon.removeClass("bi-pause").addClass("bi-play");
            } else {
              $icon.removeClass("bi-play").addClass("bi-pause");
            }
          }

          $playPauseBtn.on("click", function () {
            if (video.paused) {
              video.muted = false; // Unmute the video when play is clicked
              video.play().then(updateIcon).catch(console.error);
            } else {
              video.pause();
              updateIcon();
            }
          });
        }
      });

      // Campus life auto slideshow
      $(document).ready(function () {
        const $items = $(
          ".campus-life-grid .item, .outreach-alumini-grid .item, .student-clubs-grid .item, .ponmudi-magudagiri-grid .item, .home-research-slider .item"
        );

        $items.each(function () {
          const $item = $(this);
          const $images = $item.find("img");
          let currentIndex = 0;
          let interval;

          function startSlideShow() {
            interval = setInterval(() => {
              $images.eq(currentIndex).removeClass("active");
              currentIndex = (currentIndex + 1) % $images.length;
              $images.eq(currentIndex).addClass("active");
            }, 2500);
          }

          function stopSlideShow() {
            clearInterval(interval);
          }

          // Start slideshow automatically when page loads
          startSlideShow();

          // Pause on mouse enter, resume on mouse leave
          $item.on("mouseenter", stopSlideShow);
          $item.on("mouseleave", startSlideShow);
        });
      });

      // Secondary mobile menu
      $(function () {
        $(".secondary-mobile-meun-icon").on("click", function () {
          $(this).parents(".secondary-menu").find(".secondary-menu-box").show();
        });
        $(".secondar-mobile-menu-close").on("click", function () {
          $(this).parents(".secondary-menu-box").hide();
        });
      });

      /////========= Color reverse script
      const reverseButton = document.getElementById("reverseButton");
      let isDarkMode = false;

      reverseButton.addEventListener("click", () => {
        const allElements = document.querySelectorAll("*");

        if (!isDarkMode) {
          // Enable Dark Mode: apply inline styles
          allElements.forEach((el) => {
            // Skip images, videos, and other media elements
            if (
              el.tagName === "IMG" ||
              el.tagName === "VIDEO" ||
              el.tagName === "IFRAME" ||
              el.tagName === "CANVAS" ||
              el.tagName === "SVG"
            ) {
              // For images, add a filter to make them more visible in dark mode
              if (el.tagName === "IMG") {
                el.style.filter = "brightness(0.9) contrast(1.1)";
                // Add a subtle border or background to help with visibility
                el.style.border = "1px solid #333";
                el.style.borderRadius = "4px";
              }
              return; // Skip applying background/color changes to media elements
            }

            const bg = window.getComputedStyle(el).backgroundColor;

            // Apply only if element has visible background or text color
            if (bg !== "rgba(0, 0, 0, 0)" && bg !== "transparent") {
              el.style.backgroundColor = "black";
              el.style.color = "white";

              // Handle links inside the element
              el.querySelectorAll("a").forEach((link) => {
                link.style.color = "white";
              });
            }
          });

          // Apply additional styles for better image visibility
          const images = document.querySelectorAll("img");
          images.forEach((img) => {
            img.style.backgroundColor = "white";
            img.style.padding = "2px";
          });

          isDarkMode = true;
        } else {
          // Disable Dark Mode: remove inline styles
          allElements.forEach((el) => {
            el.style.backgroundColor = "";
            el.style.color = "";
            el.style.filter = "";
            el.style.border = "";
            el.style.borderRadius = "";
            el.style.padding = "";

            el.querySelectorAll("a").forEach((link) => {
              link.style.color = "";
            });
          });

          isDarkMode = false;
        }
      });

      ////////////////=========Font size control function ======================
      const $html = $("html"); // Apply to the root element
      let fontSize = 16; // Default font size (in pixels)

      // Decrease font size
      $("#decrease-font").on("click", function (e) {
        e.preventDefault();
        fontSize = Math.max(fontSize - 2, 8); // Minimum font size is 8px
        $html.css("font-size", fontSize + "px");
      });

      // Reset font size
      $("#reset-font").on("click", function (e) {
        e.preventDefault();
        fontSize = 16; // Reset to base font size (can adjust as needed)
        $html.css("font-size", fontSize + "px");
      });

      // Increase font size
      $("#increase-font").on("click", function (e) {
        e.preventDefault();
        fontSize = Math.min(fontSize + 2, 40); // Maximum font size is 40px
        $html.css("font-size", fontSize + "px");
      });
    },
  };

  // Accordion
  $(document).ready(function () {
    $(".field--name-field-accordion-heading").on("click", function () {
      const $heading = $(this);
      const $content = $heading
        .parents(".field__item")
        .find(".field--name-field-accordion-body");
      const isVisible = $content.is(":visible");

      $(".field--name-field-accordion-body").slideUp();
      $(".field--name-field-accordion-heading").removeClass("open");

      if (!isVisible) {
        $content.slideDown();
        $heading.addClass("open");
      }
    });
  });
  // General-purpose accordion functionality
  $(document).ready(function () {
    $(".custom-accordion").each(function () {
      console.log("Accordion active");
      const $accordion = $(this);

      $accordion.find(".custom-accordion-body").hide();

      $accordion.find(".custom-accordion-header").on("click", function () {
        const $header = $(this);
        const $body = $header.next(".custom-accordion-body");

        const isOpen = $body.is(":visible");

        // Close all in this accordion group
        $accordion.find(".custom-accordion-body").slideUp();
        $accordion.find(".custom-accordion-header").removeClass("open");

        // Toggle current
        if (!isOpen) {
          $body.slideDown();
          $header.addClass("open");
        }
      });
    });
  });

  // Slick slider for government logos and research section
  Drupal.behaviors.initSlickGovtLogos = {
    attach: function (context, settings) {
      once("initSlick", ".footer-govt-logo", context).forEach(function (el) {
        $(el).slick({
          slidesToShow: 5,
          slidesToScroll: 1,
          autoplay: true,
          autoplaySpeed: 2000,
          arrows: false,
          dots: false,
          responsive: [
            {
              breakpoint: 768,
              settings: { slidesToShow: 3, slidesToScroll: 1 },
            },
            {
              breakpoint: 480,
              settings: { slidesToShow: 2, slidesToScroll: 1 },
            },
          ],
        });
      });

      // once("initResearchSlick", ".research-slider", context).forEach(function (
      //   el
      // ) {
      //   $(el).slick({
      //     slidesToShow: 1,
      //     slidesToScroll: 1,
      //     arrows: false,
      //     dots: false,
      //     autoplay: true,
      //     autoplaySpeed: 3000,
      //     adaptiveHeight: true,
      //   });
      // });
    },
  };
  //Global modal script a
  Drupal.behaviors.itemPopupModal = {
    attach(context, settings) {
      once("itemPopupModal", ".item-popup", context).forEach(function (el) {
        $(el).on("click", function (e) {
          e.preventDefault();

          // Get the nid from data attribute.
          const nid = $(this).data("index");
          const title = $(this).data("title") || "Details";

          // Find the corresponding item-details div.
          const detailsSelector = `.item-details[data-index="${nid}"]`;
          const $details = $(detailsSelector);

          if ($details.length === 0) {
            console.error("No details found for NID:", nid);
            return;
          }

          // Clone the inner HTML of item-details and insert into modal body.
          const detailsHtml = $details.html();

          // Set modal title and body.
          $("#contentModalLabel").text(title);
          $("#contentModalBody").html(detailsHtml);

          // Show modal using Bootstrap 5 API.
          const modal = new bootstrap.Modal(
            document.getElementById("contentModal")
          );
          modal.show();
        });
      });
    },
  };

  ///// Child menu like department menu

  $(function () {
    $(".mobile-menu-toggle").on("click", function () {
      //alert('hhh');
      $(this).parents(".mobile-menu-wrapper").find(".mobile-menu-nav").show();
    });
  });
  $(".mobile-menu-close").on("click", function () {
    $(this).parents(".mobile-menu-nav").hide();
  });

  ///// Space Research mobile menu
  $(function () {
    $(".menu-icon i, .menu-icon span").on("click", function () {
      $(this)
        .parents(".left-navigation")
        .find(".mobile-menu-toggle-block")
        .toggle();
    });
  });

  // Responsive primary navigation for the opportunity portal.
  Drupal.behaviors.opportunityPortalNavigation = {
    attach: function (context) {
      once("opportunityPortalNavigation", ".op-portal-nav", context).forEach(
        function (navigation) {
          const toggle = navigation.querySelector(".op-nav-toggle");
          const links = navigation.querySelectorAll(".op-portal-menu a");

          if (!toggle) {
            return;
          }

          const closeMenu = function () {
            navigation.classList.remove("is-open");
            toggle.setAttribute("aria-expanded", "false");
          };

          toggle.addEventListener("click", function () {
            const isOpen = navigation.classList.toggle("is-open");
            toggle.setAttribute("aria-expanded", isOpen ? "true" : "false");
          });

          links.forEach(function (link) {
            link.addEventListener("click", closeMenu);
          });

          document.addEventListener("click", function (event) {
            if (!navigation.contains(event.target)) {
              closeMenu();
            }
          });

          document.addEventListener("keydown", function (event) {
            if (event.key === "Escape") {
              closeMenu();
              toggle.focus();
            }
          });
        }
      );
    },
  };

  // Lightweight keyword filter for the recruitment directory. The source
  // cards remain managed by the existing Drupal View.
  Drupal.behaviors.opportunityPortalFilter = {
    attach: function (context) {
      once("opportunityPortalFilter", "#op-opening-search", context).forEach(
        function (input) {
          const directory = input.closest(".op-openings--directory");
          if (!directory) {
            return;
          }

          const cards = Array.from(directory.querySelectorAll(".op-listing-panel .card"));
          const empty = directory.querySelector(".op-filter-empty");
          const clearButton = directory.querySelector(".op-filter-clear");

          const updateResults = function () {
            const query = input.value.trim().toLocaleLowerCase();
            let visibleCount = 0;

            cards.forEach(function (card) {
              const isMatch = !query || card.textContent.toLocaleLowerCase().includes(query);
              const row = card.closest(".views-view-responsive-grid__item") || card;
              row.hidden = !isMatch;
              visibleCount += isMatch ? 1 : 0;
            });

            if (empty) {
              empty.hidden = visibleCount !== 0 || cards.length === 0;
            }
            if (clearButton) {
              clearButton.hidden = query.length === 0;
            }
          };

          input.addEventListener("input", updateResults);
          if (clearButton) {
            clearButton.addEventListener("click", function () {
              input.value = "";
              updateResults();
              input.focus();
            });
          }
        }
      );
    },
  };
})(jQuery, Drupal, once);
