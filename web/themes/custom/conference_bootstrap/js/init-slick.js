(function ($, Drupal) {
  Drupal.behaviors.initSlick = {
    attach: function (context, settings) {
      $(".slick-slider", context)
        .once("initSlick")
        .each(function () {
          $(this).slick({
            dots: true,
            arrows: false,
            autoplay: true,
            autoplaySpeed: 3000,
          });
        });
    },
  };
})(jQuery, Drupal);
