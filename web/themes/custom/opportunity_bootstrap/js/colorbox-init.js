/**
 * @file
 * Colorbox gallery initialization for reusable image galleries.
 */

(function ($, Drupal, once) {
  "use strict";

  Drupal.behaviors.colorboxGallery = {
    attach: function (context, settings) {
      // Initialize colorbox for gallery items
      once("colorbox-gallery", ".colorbox-gallery", context).forEach(function (
        gallery
      ) {
        const $gallery = $(gallery);
        const galleryId = "gallery-" + Math.random().toString(36).substr(2, 9);

        // Add colorbox links to each image
        $gallery.find(".gallery-item img").each(function () {
          const $img = $(this);
          const $wrapper = $img.closest(".gallery-item");

          // Get the original image URL
          let originalSrc = $img.attr("src");
          let debugOriginal = originalSrc;

          // If it's a thumbnail, try to get the original image URL
          if (originalSrc.includes("/styles/")) {
            // Extract the original filename with extension from the thumbnail URL
            // Pattern: /sites/default/files/styles/large/public/2025-07/DSC_0081.JPG.webp
            const match = originalSrc.match(/\/styles\/[^\/]+\/public\/(.+)$/);
            if (match) {
              const filePath = match[1];
              originalSrc = "/sites/default/files/" + filePath;

              // Remove the ?itok= parameter as original files don't have it
              if (originalSrc.includes("?itok=")) {
                originalSrc = originalSrc.split("?itok=")[0];
              }

              // Don't automatically remove .webp - the original file might actually be .webp
              // Only process if we need to handle special cases
            } else {
              // Fallback to original method
              if (originalSrc.includes("/public/")) {
                const pathAfterPublic = originalSrc.split("/public/")[1];
                originalSrc = "/sites/default/files/" + pathAfterPublic;
              } else {
                originalSrc = originalSrc.replace(/\/styles\/[^\/]+\//, "/");
              }

              if (originalSrc.includes("?itok=")) {
                originalSrc = originalSrc.split("?itok=")[0];
              }

              // Don't automatically remove .webp - keep the original file extension
              // The fallback method should preserve the actual file format
            }
          }

          // Debug log
          console.log("Original thumb URL:", debugOriginal);
          console.log("Transformed URL:", originalSrc);

          // Get alt text for title
          const altText = $img.attr("alt") || "";

          // Wrap the image with colorbox link if not already wrapped
          if (!$wrapper.find("a.colorbox").length) {
            $img.wrap(
              '<a href="' +
                originalSrc +
                '" class="colorbox" rel="' +
                galleryId +
                '" title="' +
                altText +
                '"></a>'
            );
          }
        });

        // Initialize colorbox for this gallery
        $gallery.find("a.colorbox").colorbox({
          rel: galleryId,
          maxWidth: "95%",
          maxHeight: "95%",
          opacity: 0.8,
          transition: "elastic",
          speed: 300,
          current: "Image {current} of {total}",
          previous: "← Previous",
          next: "Next →",
          close: "Close",
          title: function () {
            return $(this).attr("title") || "";
          },
          onOpen: function () {
            $("body").addClass("colorbox-open");
          },
          onClosed: function () {
            $("body").removeClass("colorbox-open");
          },
        });
      });

      // Also handle direct colorbox-item class for single images
      once("colorbox-item", ".colorbox-item", context).forEach(function (item) {
        const $item = $(item);
        const $img = $item.find("img");

        if ($img.length) {
          let originalSrc = $img.attr("src");
          let debugOriginal = originalSrc;

          if (originalSrc.includes("/styles/")) {
            // Extract the original filename with extension from the thumbnail URL
            const match = originalSrc.match(/\/styles\/[^\/]+\/public\/(.+)$/);
            if (match) {
              const filePath = match[1];
              originalSrc = "/sites/default/files/" + filePath;

              // Remove the ?itok= parameter as original files don't have it
              if (originalSrc.includes("?itok=")) {
                originalSrc = originalSrc.split("?itok=")[0];
              }

              // Don't automatically remove .webp - the original file might actually be .webp
              // Only process if we need to handle special cases
            } else {
              // Fallback to original method
              if (originalSrc.includes("/public/")) {
                const pathAfterPublic = originalSrc.split("/public/")[1];
                originalSrc = "/sites/default/files/" + pathAfterPublic;
              } else {
                originalSrc = originalSrc.replace(/\/styles\/[^\/]+\//, "/");
              }

              if (originalSrc.includes("?itok=")) {
                originalSrc = originalSrc.split("?itok=")[0];
              }

              // Don't automatically remove .webp - keep the original file extension
              // The fallback method should preserve the actual file format
            }
          }

          // Debug log
          console.log("Single image - Original thumb URL:", debugOriginal);
          console.log("Single image - Transformed URL:", originalSrc);

          const altText = $img.attr("alt") || "";

          if (!$item.find("a.colorbox").length) {
            $img.wrap(
              '<a href="' +
                originalSrc +
                '" class="colorbox" title="' +
                altText +
                '"></a>'
            );
          }

          $item.find("a.colorbox").colorbox({
            maxWidth: "95%",
            maxHeight: "95%",
            opacity: 0.8,
            transition: "elastic",
            speed: 300,
            title: function () {
              return $(this).attr("title") || "";
            },
            onOpen: function () {
              $("body").addClass("colorbox-open");
            },
            onClosed: function () {
              $("body").removeClass("colorbox-open");
            },
          });
        }
      });
    },
  };

  // Add some additional CSS when colorbox is open
  $(document).ready(function () {
    if (typeof $.colorbox === "undefined") {
      console.warn(
        "Colorbox library not found. Please ensure colorbox is properly loaded."
      );
    }
  });
})(jQuery, Drupal, once);
