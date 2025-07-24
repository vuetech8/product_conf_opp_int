(function ($, Drupal) {
  Drupal.behaviors.videoSliderColorbox = {
    attach: function (context, settings) {
      once(
        "video-slider-init",
        ".video-slider-wrapper a.colorbox",
        context
      ).forEach(function (el) {
        $(el).colorbox({
          iframe: true,
          innerWidth: 640,
          innerHeight: 390,
        });
      });
    },
  };
})(jQuery, Drupal);
