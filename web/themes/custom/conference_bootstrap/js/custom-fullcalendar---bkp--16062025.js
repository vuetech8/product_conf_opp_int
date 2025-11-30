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
