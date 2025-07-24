(function ($, Drupal, once) {
  Drupal.behaviors.customSliderInit = {
    attach(context) {
      once("customSliderInit", ".image-slider", context).forEach(function (el) {
        const $el = $(el);
        const sliderId = $el.attr("id");
        const config = drupalSettings.imageSlider?.[sliderId] || {};

        $el.slick({
          slidesToShow: 1,
          slidesToScroll: 1,
          dots: config.dots ?? true,
          arrows: config.arrows ?? true,
          autoplay: config.autoplay ?? true,
          autoplaySpeed: config.autoplaySpeed ?? 3000,
        });
      });
    },
  };
})(jQuery, Drupal, once);
