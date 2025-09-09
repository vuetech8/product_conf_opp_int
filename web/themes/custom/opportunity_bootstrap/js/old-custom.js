not working this is the full code 
/**
 * @file
 * Global utilities.
 *
 */
(function ($, Drupal) {
  "use strict";

  ///Deaprtment scroll to stiky header
  $(window).scroll(function () {
    if ($(this).scrollTop() > 50) {
      $(".department-hero-slider").hide();
      $(".title-block").show();
    } else {
      $(".department-hero-slider").show();
      $(".title-block").hide();
    }
  });

  /////Facilities popup slider

  $(document).ready(function () {
    var $items = $(".facilities-popup .col-lg-4 .list-group-item");
    var currentIndex = 0;
    var totalItems = $items.length;

    // Initial setup
    $items.removeClass("active").hide();
    $items.eq(currentIndex).addClass("active").show();
    console.log("Initial active:", currentIndex);

    setInterval(function () {
      // Remove active from current item
      //console.log("Hiding item", currentIndex);
      $items.eq(currentIndex).removeClass("active").hide();

      // Increment index
      currentIndex = (currentIndex + 1) % totalItems;

      // Add active to next item
      //console.log("Showing item", currentIndex);
      $items.eq(currentIndex).addClass("active").show();
    }, 4000);
  });

  Drupal.behaviors.iist_bootstrap = {
    attach: function (context, settings) {
      //AOS.init(); //// AOS animation script
      if (typeof AOS !== "undefined") {
        AOS.init(); // AOS animation script
      }

      //////Sticky navigation
      (function ($) {
        $(document).ready(function () {
          //console.log("fff");

          const $navbar = $(".navigation-section");

          $(window).on("scroll", function () {
            //console.log("ScrollY:", $(window).scrollTop());

            if ($(window).scrollTop() > 50) {
              $navbar.addClass("sticky-nav");
              //console.log("Sticky class added");
            } else {
              $navbar.removeClass("sticky-nav");
              //console.log("Sticky class removed");
            }
          });
        });
      })(jQuery);

      //  $(".counter").countUp(); // counter
      /*   $(".accomplishments-sider").owlCarousel({
        loop: true,
        margin: 40,
        nav: false,
        autoplay: true,
        dots: false,
        responsive: {
          0: {
            items: 1,
          },
          600: {
            items: 2,
          },
          1000: {
            items: 2,
          },
        },
      }); */

      /////govment-logo-sider=================
      // $(".govment-logo-sider").owlCarousel({
      //   loop: true,
      //   margin: 40,
      //   nav: false,
      //   autoplay: true,
      //   dots: false,
      //   responsive: {
      //     0: {
      //       items: 1,
      //     },
      //     600: {
      //       items: 2,
      //     },
      //     1000: {
      //       items: 7,
      //     },
      //   },
      // });

      ////About Video play

      $(function () {
        const $video = $("#heroVideo");

        // Only run if video exists
        if ($video.length > 0) {
          const video = $video.get(0);
          const $playPauseBtn = $("#playPauseBtn");
          const $icon = $playPauseBtn.find("i");

          // Handle initial icon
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
              video
                .play()
                .then(() => {
                  updateIcon();
                })
                .catch((error) => {
                  console.error("Play error:", error);
                });
            } else {
              video.pause();
              updateIcon();
            }
          });
        }
      });

      //////About IIST campus life

      jQuery(document).ready(function ($) {
        const $items = $(
          ".campus-life-grid .item, .outreach-alumini-grid .item, .student-clubs-grid .item, .ponmudi-magudagiri-grid .item"
        );

        $items.each(function () {
          const $item = $(this);
          const $images = $item.find("img");
          let currentIndex = 0;
          let interval;

          function startSlideShow() {
            $images.eq(currentIndex).removeClass("active");
            currentIndex = (currentIndex + 1) % $images.length;
            $images.eq(currentIndex).addClass("active");

            interval = setInterval(() => {
              $images.eq(currentIndex).removeClass("active");
              currentIndex = (currentIndex + 1) % $images.length;
              $images.eq(currentIndex).addClass("active");
            }, 1000);
          }

          function stopSlideShow() {
            clearInterval(interval);
          }

          $item.on("mouseenter", startSlideShow);
          $item.on("mouseleave", stopSlideShow);
        });
      });

      ///Secondary mobile script========
      $(function () {
        $(".secondary-mobile-meun-icon").on("click", function () {
          $(this).parents(".secondary-menu").find(".secondary-menu-box").show();
        });
        $(".secondar-mobile-menu-close").on("click", function () {
          $(this).parents(".secondary-menu-box").hide();
        });
      });

      ////back to top script=====

      /*      document.addEventListener("DOMContentLoaded", function () {
        const backToTopButton = document.getElementById("backToTop");

        window.addEventListener("scroll", function () {
          if (window.scrollY > 300) {
            backToTopButton.classList.add("visible");
          } else {
            backToTopButton.classList.remove("visible");
          }
        });

        backToTopButton.addEventListener("click", function () {
          window.scrollTo({
            top: 0,
            behavior: "smooth",
          });
        });
      }); */

      /////////////////////// Color reverse Script===================================================
      const reverseButton = document.getElementById("reverseButton");
      let isDarkMode = false; // To track the current mode

      reverseButton.addEventListener("click", () => {
        // Target specific sections
        const sectionsToToggle = document.querySelectorAll(".reverse-color"); // Change this to your desired selector

        if (!isDarkMode) {
          // Apply Dark Mode to Specific Sections
          sectionsToToggle.forEach((section) => {
            section.style.backgroundColor = "black";
            section.style.color = "white";

            // Handle links specifically inside the section
            const links = section.querySelectorAll("a");
            links.forEach((link) => {
              link.style.color = "white";
            });
          });

          isDarkMode = true; // Update the mode
        } else {
          // Revert Specific Sections to Original Style
          sectionsToToggle.forEach((section) => {
            section.style.backgroundColor = "";
            section.style.color = "";

            // Revert links inside the section
            const links = section.querySelectorAll("a");
            links.forEach((link) => {
              link.style.color = "";
            });
          });

          isDarkMode = false; // Update the mode
        }
      });

      ////////////////=========Font size control function ======================
      const $content = $("#content");
      let fontSize = 16; // Default font size (in pixels)

      // Decrease font size
      $("#decrease-font").on("click", function (e) {
        e.preventDefault();
        fontSize = Math.max(fontSize - 2, 8); // Minimum font size is 8px
        $content.css("font-size", fontSize + "px");
      });

      // Reset font size
      $("#reset-font").on("click", function (e) {
        e.preventDefault();
        fontSize = 17.6; // Reset to default font size
        $content.css("font-size", fontSize + "px");
      });

      // Increase font size
      $("#increase-font").on("click", function (e) {
        e.preventDefault();
        fontSize = Math.min(fontSize + 2, 40); // Maximum font size is 40px
        $content.css("font-size", fontSize + "px");
      });
    },
  };

  /////accordion==========================

  $(document).ready(function () {
    $(".field--name-field-accordion-heading").on("click", function () {
      const $heading = $(this);
      const $content = $heading
        .parents(".field__item")
        .find(".field--name-field-accordion-body");
      const isVisible = $content.is(":visible");

      // Close all
      $(".field--name-field-accordion-body").slideUp();
      $(".field--name-field-accordion-heading").removeClass("open");

      // Toggle current
      if (!isVisible) {
        $content.slideDown();
        $heading.addClass("open");
      }
    });
  });
})(jQuery, Drupal);

// Slick slider for government logos and research section
(function ($, Drupal, drupalSettings) {
  Drupal.behaviors.initSlickGovtLogos = {
    attach: function (context, settings) {
      Drupal.once("initSlick", ".footer-govt-logo", context).forEach(function (
        el
      ) {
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

      // Research section sliders
      Drupal.once("initResearchSlick", ".research-slider", context).forEach(
        function (el) {
          $(el).slick({
            slidesToShow: 1,
            slidesToScroll: 1,
            arrows: false,
            dots: false,
            autoplay: true,
            autoplaySpeed: 3000,
            adaptiveHeight: true,
          });
        }
      );
    },
  };
})(jQuery, Drupal, drupalSettings);

//END slick slider for government logos and research section

// FullCalendar AJAX event loading and custom rendering
// This script handles loading event details via AJAX and rendering them in a modal or panel.
// It also overrides the default event rendering to show event counts in date cells.
// It uses Drupal behaviors to ensure it works with AJAX-loaded content.
(function ($, Drupal, drupalSettings) {
  // Helper: AJAX load event details into panel
  function loadEventDetailsAjax(
    nid,
    panelId = "calendarEventModalContent",
    useModal = false
  ) {
    const panel = document.getElementById(panelId);
    if (panel) panel.innerHTML = `<p>Loading event details...</p>`;

    fetch(`/ajax/content-by-date/events?nid=${nid}`)
      .then((res) => res.json())
      .then((events) => {
        if (!panel) return;
        if (!events.length) {
          panel.innerHTML = `<p>No event found.</p>`;
          return;
        }

        const ev = events[0];
        const content =
          ev.rendered || `<strong>${ev.title}</strong><br>${ev.start}`;

        if (useModal) {
          // Show your custom side panel modal
          document.getElementById("calendarEventModalContent").innerHTML =
            content;
          const modalPanel = document.getElementById("eventDetailsModalPanel");
          if (modalPanel) {
            modalPanel.classList.remove("closed");
            modalPanel.classList.add("open");
            document.body.classList.add("no-scroll");
          }
        } else {
          panel.innerHTML = content;
        }
      })
      .catch((err) => {
        console.error("Fetch error:", err);
        if (panel) {
          panel.innerHTML = `<p style="color:red;">Unable to load event details.</p>`;
        }
      });
  }

  // Optional: Close button handler for your side panel
  document.addEventListener("DOMContentLoaded", function () {
    const closeBtn = document.getElementById("eventDetailsCloseBtn");
    const modalPanel = document.getElementById("eventDetailsModalPanel");
    if (closeBtn && modalPanel) {
      closeBtn.addEventListener("click", function () {
        modalPanel.classList.add("closed");
        modalPanel.classList.remove("open");
        document.body.classList.remove("no-scroll");
      });
    }
  });

  Drupal.behaviors.dynamicDateContentLoader = {
    attach: function (context, settings) {
      const calendarEls = document.querySelectorAll(".js-drupal-fullcalendar");

      calendarEls.forEach(function (calendarEl) {
        const viewIndex = parseInt(
          calendarEl.getAttribute("data-calendar-view-index")
        );
        const calendarObj = drupalSettings.calendar?.[viewIndex];
        const contentType = calendarEl.dataset.contentType || "events";
        const panel = document.getElementById("eventDetailsContent");

        if (!calendarObj) return;

        // Date cell click handler (unchanged)
        calendarObj.setOption("dateClick", function (info) {
          if (
            info.jsEvent &&
            (info.jsEvent.target.closest("a.fc-event") ||
              info.jsEvent.target.closest(".fc-event"))
          ) {
            return;
          }
          const date = info.dateStr;
          if (panel) panel.innerHTML = `<p>Loading ${contentType}...</p>`;
          fetch(`/ajax/content-by-date/${contentType}?date=${date}`)
            .then((res) => {
              if (!res.ok) throw new Error(`HTTP error! Status: ${res.status}`);
              return res.json();
            })
            .then((events) => {
              if (!panel) return;
              if (!events.length) {
                panel.innerHTML = `<p>No ${contentType} found on ${date}.</p>`;
                return;
              }
              let html = '<ul class="event-list">';

              events.forEach((ev) => {
                html += `<li class="event-list-item">
                          <div class="event-title">
                            <span class="event-icon event-icon-calendar">📅</span>
                            <a href="#" class="event-title-link" data-slug="${
                              ev.url
                            }" data-nid="${ev.nid}">
                              ${ev.title}
                            </a>
                          </div>
                          <div class="event-date">
                            <span class="event-icon event-icon-time">⏰</span>
                            ${ev.start} - ${ev.end}
                          </div>
                          ${
                            ev.description
                              ? `<div class="event-description">${ev.description}</div>`
                              : ""
                          }
                        </li>`;
              });

              html += "</ul>";

              panel.innerHTML = html;
              // Attach click to event titles
              panel.querySelectorAll(".event-title-link").forEach((link) => {
                link.addEventListener("click", (e) => {
                  e.preventDefault();
                  const href = link.getAttribute("href");
                  const nid = link.getAttribute("data-nid");
                  loadEventDetailsAjax(nid, "calendarEventModalContent", true);
                });
              });
            })
            .catch((err) => {
              console.error("Fetch error:", err);
              if (panel) {
                panel.innerHTML = `<p style="color:red;">Error loading ${contentType}.</p>`;
              }
            });
        });

        // Override eventClick handler
        calendarObj.setOption("eventClick", function (info) {
          const anchor = info.el.closest("a");

          if (anchor?.classList.contains("use-ajax")) {
            info.jsEvent.preventDefault();
            loadEventDetailsAjax(
              anchor.href,
              "calendarEventModalContent",
              true
            );
            return false;
          }

          if (anchor?.hasAttribute("data-dialog-type")) {
            return true;
          }

          if (info.event.url) {
            window.open(info.event.url, "_blank");
            info.jsEvent.preventDefault();
            return false;
          }

          return false;
        });

        // NEW: Click listener on day cells that have events
        document.querySelectorAll(".fc-day-top").forEach((dayCell) => {
          dayCell.addEventListener("click", function () {
            const hasEvent = dayCell.querySelector(".event-count");
            if (hasEvent) {
              const date = dayCell.getAttribute("data-date");
              alert(`Clicked day with event on ${date}`);

              if (panel) panel.innerHTML = `<p>Loading ${contentType}...</p>`;
              fetch(`/ajax/content-by-date/${contentType}?date=${date}`)
                .then((res) => {
                  if (!res.ok)
                    throw new Error(`HTTP error! Status: ${res.status}`);
                  return res.json();
                })
                .then((events) => {
                  if (!panel) return;
                  if (!events.length) {
                    panel.innerHTML = `<p>No ${contentType} found on ${date}.</p>`;
                    return;
                  }
                  let html = "";
                  events.forEach((ev) => {
                    html += `<div>
      <a href="#" class="event-title-link" data-slug="${ev.url}" data-nid="${
                      ev.nid
                    }">${ev.title}</a><br>
      ${ev.start} - ${ev.end}<br>
      ${ev.description || ""}
    </div><hr>`;
                  });
                  panel.innerHTML = html;
                  panel
                    .querySelectorAll(".event-title-link")
                    .forEach((link) => {
                      link.addEventListener("click", (e) => {
                        e.preventDefault();
                        const href = link.getAttribute("href");
                        const nid = link.getAttribute("data-nid");
                        loadEventDetailsAjax(
                          nid,
                          "calendarEventModalContent",
                          true
                        );
                      });
                    });
                })
                .catch((err) => {
                  console.error("Fetch error:", err);
                  if (panel) {
                    panel.innerHTML = `<p style="color:red;">Error loading ${contentType}.</p>`;
                  }
                });
            }
          });
        });
      });
    },
  };
})(jQuery, Drupal, drupalSettings);

(function ($, Drupal, drupalSettings) {
  Drupal.behaviors.customFullCalendarOverride = {
    attach: function (context, settings) {
      if (
        typeof FullCalendar === "undefined" ||
        !drupalSettings.fullCalendarView
      ) {
        return;
      }

      // Wait for calendars to be initialized
      for (const [index, calendar] of Object.entries(
        drupalSettings.calendar || []
      )) {
        const calendarObj = calendar;

        // Override eventRender only once
        if (!calendarObj.hasCustomEventRender) {
          calendarObj.setOption("eventRender", function (info) {
            const dateStr = info.event.start.toISOString().split("T")[0];
            const dateCellTop = document.querySelector(
              `.fc-day-top[data-date="${dateStr}"]`
            );

            if (dateCellTop) {
              let countSpan = dateCellTop.querySelector(".event-count");

              if (!countSpan) {
                countSpan = document.createElement("span");
                countSpan.className = "event-count";
                countSpan.style.cssText =
                  "display: block; font-size: 11px; color: red;";
                countSpan.dataset.count = "1";
                countSpan.innerText = "1 Event";
                dateCellTop.appendChild(countSpan);
              } else {
                let count = parseInt(countSpan.dataset.count, 10) + 1;
                countSpan.dataset.count = count;
                countSpan.innerText = count + " Events";
              }
            }

            return false; // Suppress default rendering
          });

          calendarObj.hasCustomEventRender = true;
          // ❌ REMOVE this → calendarObj.render();
        }
      }
    },
  };
})(jQuery, Drupal, drupalSettings);

// END FullCalendar AJAX event loading and custom rendering

//Global modal script a
// (function ($, Drupal, once) {
//   Drupal.behaviors.itemPopupModal = {
//     attach(context, settings) {
//       once("itemPopupModal", ".item-popup", context).forEach(function (el) {
//         $(el).on("click", function (e) {
//           e.preventDefault();

//           // Get the nid from data attribute.
//           const nid = $(this).data("index");
//           const title = $(this).data("title") || "Details";

//           // Find the corresponding item-details div.
//           const detailsSelector = `.item-details[data-index="${nid}"]`;
//           const $details = $(detailsSelector);

//           if ($details.length === 0) {
//             console.error("No details found for NID:", nid);
//             return;
//           }

//           // Clone the inner HTML of item-details and insert into modal body.
//           const detailsHtml = $details.html();

//           // Set modal title and body.
//           $("#contentModalLabel").text(title);
//           $("#contentModalBody").html(detailsHtml);

//           // Show modal using Bootstrap 5 API.
//           const modal = new bootstrap.Modal(
//             document.getElementById("contentModal")
//           );
//           modal.show();
//         });
//       });
//     },
//   };
// })(jQuery, Drupal, once);

//Global modal end