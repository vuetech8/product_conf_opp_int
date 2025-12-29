(function ($, Drupal) {
  "use strict";

  // Global copyToClipboard function for share links
  window.copyToClipboard = function(inputId, button) {
    var input = document.getElementById(inputId);
    if (!input) {
      console.error('Input element not found:', inputId);
      return;
    }
    
    var textToCopy = input.value;
    
    // Try modern clipboard API first
    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(textToCopy).then(function() {
        showCopySuccess(button);
      }).catch(function(err) {
        console.error('Clipboard API failed:', err);
        fallbackCopy(input, button);
      });
    } else {
      // Fallback for older browsers or non-secure contexts
      fallbackCopy(input, button);
    }
  };

  // Fallback copy method using execCommand
  function fallbackCopy(input, button) {
    try {
      input.select();
      input.setSelectionRange(0, 99999);
      var successful = document.execCommand('copy');
      if (successful) {
        showCopySuccess(button);
      } else {
        showCopyError(button);
      }
    } catch (err) {
      console.error('Fallback copy failed:', err);
      showCopyError(button);
    }
  }

  // Show success feedback on button
  function showCopySuccess(button) {
    var originalText = button.innerHTML;
    button.innerHTML = "✅ Copied!";
    button.classList.remove("btn-primary");
    button.classList.add("btn-success");
    setTimeout(function() {
      button.innerHTML = originalText;
      button.classList.remove("btn-success");
      button.classList.add("btn-primary");
    }, 2000);
  }

  // Show error feedback on button
  function showCopyError(button) {
    var originalText = button.innerHTML;
    button.innerHTML = "❌ Failed";
    button.classList.remove("btn-primary");
    button.classList.add("btn-danger");
    setTimeout(function() {
      button.innerHTML = originalText;
      button.classList.remove("btn-danger");
      button.classList.add("btn-primary");
    }, 2000);
  }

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
