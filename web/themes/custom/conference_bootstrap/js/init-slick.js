(function ($, Drupal, once) {
  Drupal.behaviors.initSlick = {
    attach: function (context, settings) {
      once("initSlick", ".slick-slider", context).forEach(function (element) {
        $(element).slick({
          dots: true,
          arrows: false,
          autoplay: true,
          autoplaySpeed: 3000,
        });
      });
    },
  };
})(jQuery, Drupal, once);
