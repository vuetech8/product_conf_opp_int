/**
 * @file
 * IIST AVT Custom Webform Reference Verification JavaScript
 *
 * Provides enhanced interactivity for the reference verification system
 * including form validation, AJAX operations, and user experience improvements.
 */

(function (Drupal, drupalSettings, $, once) {
  "use strict";

  /**
   * Global namespace for AVT Reference Verification functionality.
   */
  Drupal.avtReferenceVerification = Drupal.avtReferenceVerification || {};

  /**
   * Enhanced form validation and user experience for verification forms.
   */
  Drupal.behaviors.avtReferenceVerification = {
    attach: function (context, settings) {
      // Initialize form enhancements
      this.initFormValidation(context);
      this.initProgressIndicators(context);
      this.initTooltips(context);
      this.initConfirmations(context);
      this.initAutoSave(context);
      this.initFormDependencies(context);

      // Initialize admin dashboard features
      this.initAdminDashboard(context);
      this.initTableSorting(context);
      this.initBulkActions(context);
      this.initSearchFilters(context);
    },

    /**
     * Enhanced form validation with real-time feedback.
     */
    initFormValidation: function (context) {
      const forms = once("avt-form-validation", ".verification-form", context);

      forms.forEach(function (form) {
        const $form = $(form);

        // Email validation
        $form.find('input[type="email"]').on("blur", function () {
          const $input = $(this);
          const email = $input.val().trim();

          if (email && !Drupal.avtReferenceVerification.isValidEmail(email)) {
            Drupal.avtReferenceVerification.showFieldError(
              $input,
              Drupal.t("Please enter a valid email address.")
            );
          } else {
            Drupal.avtReferenceVerification.clearFieldError($input);
          }
        });

        // Required field validation
        $form.find("[required]").on("blur", function () {
          const $input = $(this);
          const value = $input.val().trim();

          if (!value) {
            Drupal.avtReferenceVerification.showFieldError(
              $input,
              Drupal.t("This field is required.")
            );
          } else {
            Drupal.avtReferenceVerification.clearFieldError($input);
          }
        });

        // Rating validation
        $form
          .find('input[type="radio"][name*="rating"]')
          .on("change", function () {
            const $input = $(this);
            const $group = $input.closest(".form-group");
            Drupal.avtReferenceVerification.clearFieldError(
              $group.find('input[type="radio"]:first')
            );
          });

        // Form submission validation
        $form.on("submit", function (e) {
          let isValid = true;
          const errors = [];

          // Validate required fields
          $form.find("[required]").each(function () {
            const $input = $(this);
            const value = $input.val().trim();

            if (!value) {
              Drupal.avtReferenceVerification.showFieldError(
                $input,
                Drupal.t("This field is required.")
              );
              errors.push($input.attr("name") || "unknown field");
              isValid = false;
            }
          });

          // Validate email fields
          $form.find('input[type="email"]').each(function () {
            const $input = $(this);
            const email = $input.val().trim();

            if (email && !Drupal.avtReferenceVerification.isValidEmail(email)) {
              Drupal.avtReferenceVerification.showFieldError(
                $input,
                Drupal.t("Please enter a valid email address.")
              );
              errors.push($input.attr("name") || "email field");
              isValid = false;
            }
          });

          // Validate rating groups
          $form.find('input[type="radio"][name*="rating"]').each(function () {
            const name = $(this).attr("name");
            if (!$form.find('input[name="' + name + '"]:checked').length) {
              const $group = $(this).closest(".form-group");
              Drupal.avtReferenceVerification.showFieldError(
                $(this),
                Drupal.t("Please select a rating.")
              );
              errors.push(name);
              isValid = false;
            }
          });

          if (!isValid) {
            e.preventDefault();
            Drupal.avtReferenceVerification.showFormErrors(errors);

            // Scroll to first error
            const $firstError = $form.find(".form-error:visible:first");
            if ($firstError.length) {
              $("html, body").animate(
                {
                  scrollTop: $firstError.offset().top - 100,
                },
                500
              );
            }
          }
        });
      });
    },

    /**
     * Progress indicators for multi-step processes.
     */
    initProgressIndicators: function (context) {
      const progressBars = once("avt-progress", ".progress-bar", context);

      progressBars.forEach(function (progressBar) {
        const $bar = $(progressBar);
        const $fill = $bar.find(".progress-fill");
        const targetWidth = $fill.data("width") || $fill.css("width");

        // Animate progress bar on load
        setTimeout(function () {
          $fill.css("width", targetWidth);
        }, 300);
      });
    },

    /**
     * Enhanced tooltips for form help text.
     */
    initTooltips: function (context) {
      const tooltips = once("avt-tooltip", "[data-tooltip]", context);

      tooltips.forEach(function (element) {
        const $element = $(element);
        const tooltipText = $element.data("tooltip");

        $element.on("mouseenter focus", function () {
          Drupal.avtReferenceVerification.showTooltip($element, tooltipText);
        });

        $element.on("mouseleave blur", function () {
          Drupal.avtReferenceVerification.hideTooltip($element);
        });
      });
    },

    /**
     * Confirmation dialogs for important actions.
     */
    initConfirmations: function (context) {
      const confirmButtons = once("avt-confirm", "[data-confirm]", context);

      confirmButtons.forEach(function (button) {
        const $button = $(button);
        const confirmMessage =
          $button.data("confirm") ||
          Drupal.t("Are you sure you want to perform this action?");

        $button.on("click", function (e) {
          if (!confirm(confirmMessage)) {
            e.preventDefault();
            return false;
          }
        });
      });
    },

    /**
     * Auto-save functionality for long forms.
     */
    initAutoSave: function (context) {
      const autoSaveForms = once(
        "avt-autosave",
        ".verification-form[data-autosave]",
        context
      );

      autoSaveForms.forEach(function (form) {
        const $form = $(form);
        const saveInterval = $form.data("autosave") || 30000; // 30 seconds default
        let saveTimeout;
        let isDirty = false;

        // Mark form as dirty when changed
        $form.on("input change", function () {
          isDirty = true;
          clearTimeout(saveTimeout);

          saveTimeout = setTimeout(function () {
            if (isDirty) {
              Drupal.avtReferenceVerification.autoSaveForm($form);
              isDirty = false;
            }
          }, saveInterval);
        });

        // Save on page unload
        $(window).on("beforeunload", function () {
          if (isDirty) {
            Drupal.avtReferenceVerification.autoSaveForm($form);
          }
        });
      });
    },

    /**
     * Form field dependencies and conditional display.
     */
    initFormDependencies: function (context) {
      const dependentFields = once(
        "avt-dependencies",
        "[data-depends-on]",
        context
      );

      dependentFields.forEach(function (field) {
        const $field = $(field);
        const dependsOn = $field.data("depends-on");
        const dependsValue = $field.data("depends-value");

        // Check initial state
        Drupal.avtReferenceVerification.updateFieldVisibility(
          $field,
          dependsOn,
          dependsValue
        );

        // Listen for changes
        $(context).on("change", '[name="' + dependsOn + '"]', function () {
          Drupal.avtReferenceVerification.updateFieldVisibility(
            $field,
            dependsOn,
            dependsValue
          );
        });
      });
    },

    /**
     * Admin dashboard specific functionality.
     */
    initAdminDashboard: function (context) {
      // Auto-refresh dashboard stats
      const dashboard = once("avt-dashboard", ".avt-admin-dashboard", context);

      dashboard.forEach(function (element) {
        const $dashboard = $(element);
        const refreshInterval = $dashboard.data("refresh") || 300000; // 5 minutes default

        if (refreshInterval > 0) {
          setInterval(function () {
            Drupal.avtReferenceVerification.refreshDashboardStats();
          }, refreshInterval);
        }
      });

      // AJAX resend functionality
      $(context).on("click", ".action-btn--resend", function (e) {
        e.preventDefault();

        const $button = $(this);
        const tokenId = $button.data("token-id");

        if (
          tokenId &&
          confirm(
            Drupal.t("Are you sure you want to resend the verification email?")
          )
        ) {
          Drupal.avtReferenceVerification.resendVerification(tokenId, $button);
        }
      });
    },

    /**
     * Table sorting functionality.
     */
    initTableSorting: function (context) {
      const sortableTables = once(
        "avt-table-sort",
        ".tokens-table, .submissions-table",
        context
      );

      sortableTables.forEach(function (table) {
        const $table = $(table);

        $table.find("th[data-sortable]").each(function () {
          const $th = $(this);
          $th.addClass("sortable-header");
          $th.append('<span class="sort-indicator"></span>');

          $th.on("click", function () {
            Drupal.avtReferenceVerification.sortTable($table, $th);
          });
        });
      });
    },

    /**
     * Bulk actions for admin tables.
     */
    initBulkActions: function (context) {
      const bulkForms = once("avt-bulk-actions", ".bulk-actions-form", context);

      bulkForms.forEach(function (form) {
        const $form = $(form);
        const $selectAll = $form.find(".select-all");
        const $checkboxes = $form.find(".bulk-checkbox");
        const $bulkActions = $form.find(".bulk-actions-select");

        // Select all functionality
        $selectAll.on("change", function () {
          $checkboxes.prop("checked", $(this).prop("checked"));
          Drupal.avtReferenceVerification.updateBulkActionsState($form);
        });

        // Individual checkbox handling
        $checkboxes.on("change", function () {
          const totalCheckboxes = $checkboxes.length;
          const checkedCheckboxes = $checkboxes.filter(":checked").length;

          $selectAll.prop(
            "indeterminate",
            checkedCheckboxes > 0 && checkedCheckboxes < totalCheckboxes
          );
          $selectAll.prop("checked", checkedCheckboxes === totalCheckboxes);

          Drupal.avtReferenceVerification.updateBulkActionsState($form);
        });

        // Bulk action execution
        $form.on("submit", function (e) {
          const selectedAction = $bulkActions.val();
          const selectedItems = $checkboxes.filter(":checked").length;

          if (!selectedAction) {
            e.preventDefault();
            alert(Drupal.t("Please select an action."));
            return false;
          }

          if (selectedItems === 0) {
            e.preventDefault();
            alert(Drupal.t("Please select items to perform the action on."));
            return false;
          }

          const confirmMessage = Drupal.t(
            "Are you sure you want to @action @count items?",
            {
              "@action": selectedAction,
              "@count": selectedItems,
            }
          );

          if (!confirm(confirmMessage)) {
            e.preventDefault();
            return false;
          }
        });
      });
    },

    /**
     * Search and filter functionality.
     */
    initSearchFilters: function (context) {
      const searchInputs = once("avt-search", ".search-filter", context);

      searchInputs.forEach(function (input) {
        const $input = $(input);
        const $table = $(
          $input.data("target") || ".tokens-table, .submissions-table"
        );
        let searchTimeout;

        $input.on("input", function () {
          clearTimeout(searchTimeout);

          searchTimeout = setTimeout(function () {
            const query = $input.val().toLowerCase().trim();
            Drupal.avtReferenceVerification.filterTable($table, query);
          }, 300);
        });
      });

      const statusFilters = once(
        "avt-status-filter",
        ".status-filter",
        context
      );

      statusFilters.forEach(function (select) {
        const $select = $(select);
        const $table = $($select.data("target") || ".tokens-table");

        $select.on("change", function () {
          const status = $select.val();
          Drupal.avtReferenceVerification.filterTableByStatus($table, status);
        });
      });
    },
  };

  /**
   * Utility functions for AVT Reference Verification.
   */

  /**
   * Validate email address format.
   */
  Drupal.avtReferenceVerification.isValidEmail = function (email) {
    const regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return regex.test(email);
  };

  /**
   * Show field error message.
   */
  Drupal.avtReferenceVerification.showFieldError = function ($field, message) {
    const $group = $field.closest(".form-group");
    let $error = $group.find(".form-error");

    if (!$error.length) {
      $error = $('<div class="form-error"></div>');
      $group.append($error);
    }

    $error.text(message).show();
    $field.addClass("form-control--error");
  };

  /**
   * Clear field error message.
   */
  Drupal.avtReferenceVerification.clearFieldError = function ($field) {
    const $group = $field.closest(".form-group");
    $group.find(".form-error").hide();
    $field.removeClass("form-control--error");
  };

  /**
   * Show form-level errors.
   */
  Drupal.avtReferenceVerification.showFormErrors = function (errors) {
    const message = Drupal.t("Please correct the following errors: @errors", {
      "@errors": errors.join(", "),
    });

    Drupal.avtReferenceVerification.showAlert(message, "error");
  };

  /**
   * Show tooltip.
   */
  Drupal.avtReferenceVerification.showTooltip = function ($element, text) {
    const $tooltip = $('<div class="avt-tooltip">' + text + "</div>");
    const offset = $element.offset();

    $tooltip.css({
      position: "absolute",
      top: offset.top - 35,
      left: offset.left,
      zIndex: 9999,
    });

    $("body").append($tooltip);
    $element.data("avt-tooltip", $tooltip);
  };

  /**
   * Hide tooltip.
   */
  Drupal.avtReferenceVerification.hideTooltip = function ($element) {
    const $tooltip = $element.data("avt-tooltip");
    if ($tooltip) {
      $tooltip.remove();
      $element.removeData("avt-tooltip");
    }
  };

  /**
   * Auto-save form data.
   */
  Drupal.avtReferenceVerification.autoSaveForm = function ($form) {
    const formData = $form.serialize();
    const saveUrl = $form.data("autosave-url") || "/avt-reference/autosave";

    $.ajax({
      url: saveUrl,
      method: "POST",
      data: formData,
      headers: {
        "X-Requested-With": "XMLHttpRequest",
      },
      success: function (response) {
        if (response.success) {
          Drupal.avtReferenceVerification.showAlert(
            Drupal.t("Form automatically saved."),
            "success",
            2000
          );
        }
      },
      error: function () {
        console.warn("Auto-save failed");
      },
    });
  };

  /**
   * Update field visibility based on dependencies.
   */
  Drupal.avtReferenceVerification.updateFieldVisibility = function (
    $field,
    dependsOn,
    dependsValue
  ) {
    const $trigger = $('[name="' + dependsOn + '"]');
    let currentValue;

    if ($trigger.is(":radio, :checkbox")) {
      currentValue = $trigger.filter(":checked").val();
    } else {
      currentValue = $trigger.val();
    }

    if (currentValue === dependsValue) {
      $field.show().find("[required]").prop("disabled", false);
    } else {
      $field.hide().find("[required]").prop("disabled", true);
    }
  };

  /**
   * Refresh dashboard statistics.
   */
  Drupal.avtReferenceVerification.refreshDashboardStats = function () {
    $.ajax({
      url: "/admin/avt-reference/dashboard/stats",
      method: "GET",
      headers: {
        "X-Requested-With": "XMLHttpRequest",
      },
      success: function (response) {
        if (response.stats) {
          Object.keys(response.stats).forEach(function (key) {
            $('.stat-card[data-stat="' + key + '"] .stat-number').text(
              response.stats[key]
            );
          });
        }
      },
      error: function () {
        console.warn("Failed to refresh dashboard stats");
      },
    });
  };

  /**
   * Resend verification email.
   */
  Drupal.avtReferenceVerification.resendVerification = function (
    tokenId,
    $button
  ) {
    const originalHtml = $button.html();

    // Show loading state
    $button
      .prop("disabled", true)
      .html('<i class="icon-spinner" aria-hidden="true"></i>');

    $.ajax({
      url: "/admin/avt-reference/resend/" + tokenId,
      method: "POST",
      headers: {
        "X-Requested-With": "XMLHttpRequest",
      },
      success: function (response) {
        if (response.success) {
          Drupal.avtReferenceVerification.showAlert(
            Drupal.t("Verification email resent successfully."),
            "success"
          );
        } else {
          Drupal.avtReferenceVerification.showAlert(
            response.error || Drupal.t("Failed to resend email."),
            "error"
          );
        }
      },
      error: function () {
        Drupal.avtReferenceVerification.showAlert(
          Drupal.t("An error occurred while resending the email."),
          "error"
        );
      },
      complete: function () {
        // Restore button
        $button.prop("disabled", false).html(originalHtml);
      },
    });
  };

  /**
   * Sort table by column.
   */
  Drupal.avtReferenceVerification.sortTable = function ($table, $header) {
    const columnIndex = $header.index();
    const isAscending = !$header.hasClass("sort-asc");

    // Clear other sort indicators
    $table.find(".sortable-header").removeClass("sort-asc sort-desc");

    // Set current sort indicator
    $header.addClass(isAscending ? "sort-asc" : "sort-desc");

    // Sort rows
    const $tbody = $table.find("tbody");
    const rows = $tbody.find("tr").get();

    rows.sort(function (a, b) {
      const aText = $(a).find("td").eq(columnIndex).text().trim();
      const bText = $(b).find("td").eq(columnIndex).text().trim();

      let comparison = 0;

      // Try numeric comparison first
      const aNum = parseFloat(aText);
      const bNum = parseFloat(bText);

      if (!isNaN(aNum) && !isNaN(bNum)) {
        comparison = aNum - bNum;
      } else {
        // Date comparison
        const aDate = new Date(aText);
        const bDate = new Date(bText);

        if (!isNaN(aDate.getTime()) && !isNaN(bDate.getTime())) {
          comparison = aDate.getTime() - bDate.getTime();
        } else {
          // Text comparison
          comparison = aText.localeCompare(bText);
        }
      }

      return isAscending ? comparison : -comparison;
    });

    $tbody.html(rows);
  };

  /**
   * Filter table by search query.
   */
  Drupal.avtReferenceVerification.filterTable = function ($table, query) {
    $table.find("tbody tr").each(function () {
      const $row = $(this);
      const rowText = $row.text().toLowerCase();

      if (!query || rowText.indexOf(query) !== -1) {
        $row.show();
      } else {
        $row.hide();
      }
    });
  };

  /**
   * Filter table by status.
   */
  Drupal.avtReferenceVerification.filterTableByStatus = function (
    $table,
    status
  ) {
    $table.find("tbody tr").each(function () {
      const $row = $(this);

      if (!status || $row.hasClass("token-row--" + status)) {
        $row.show();
      } else {
        $row.hide();
      }
    });
  };

  /**
   * Update bulk actions state.
   */
  Drupal.avtReferenceVerification.updateBulkActionsState = function ($form) {
    const selectedCount = $form.find(".bulk-checkbox:checked").length;
    const $bulkActions = $form.find(".bulk-actions-container");

    if (selectedCount > 0) {
      $bulkActions.show();
      $form.find(".selected-count").text(selectedCount);
    } else {
      $bulkActions.hide();
    }
  };

  /**
   * Show alert message.
   */
  Drupal.avtReferenceVerification.showAlert = function (
    message,
    type,
    duration
  ) {
    type = type || "info";
    duration = duration || 5000;

    const $alert = $(
      '<div class="alert alert--' + type + '">' + message + "</div>"
    );

    // Find container or create one
    let $container = $(".avt-alerts-container");
    if (!$container.length) {
      $container = $('<div class="avt-alerts-container"></div>');
      $("body").prepend($container);
    }

    $container.append($alert);

    // Auto-remove after duration
    if (duration > 0) {
      setTimeout(function () {
        $alert.fadeOut(function () {
          $(this).remove();
        });
      }, duration);
    }
  };
})(Drupal, drupalSettings, jQuery, once);
