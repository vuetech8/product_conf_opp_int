(function ($, Drupal, once, drupalSettings) {
  Drupal.behaviors.dynamicMemberDisplaySlick = {
    attach: function (context, settings) {
      var sliderSettings = drupalSettings.dynamicMemberDisplay
        ?.sliderSettings || {
        slidesToShow: 4,
        slidesToScroll: 1,
        dots: true,
        arrows: true,
        autoplay: true,
        autoplaySpeed: 3000,
      };
      once("dynamicMemberDisplaySlick", ".member-slider", context).forEach(
        function (el) {
          $(el).slick(sliderSettings);
        }
      );
    },
  };
})(jQuery, Drupal, once, drupalSettings);
