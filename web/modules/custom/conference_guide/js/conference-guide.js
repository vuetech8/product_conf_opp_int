(function ($, Drupal) {
  "use strict";

  Drupal.behaviors.conferenceGuide = {
    attach: function (context, settings) {
      
      // Collapsible Table of Contents
      $('.guide-toc h2', context).once('toc-toggle').on('click', function() {
        var $toc = $(this).parent('.guide-toc');
        $toc.toggleClass('collapsed');
        
        if ($toc.hasClass('collapsed')) {
          $toc.find('.toc-list').slideUp(300);
        } else {
          $toc.find('.toc-list').slideDown(300);
        }
      });

      // Smooth scrolling for internal links
      $('.toc-list a[href^="#"]', context).once('smooth-scroll').on('click', function(e) {
        e.preventDefault();
        var target = $($(this).attr('href'));
        if (target.length) {
          $('html, body').animate({
            scrollTop: target.offset().top - 80
          }, 500);
        }
      });

      // Auto-expand/collapse TOC based on screen size
      function adjustTOC() {
        var $toc = $('.guide-toc');
        if ($(window).width() < 768) {
          $toc.addClass('collapsed');
          $toc.find('.toc-list').hide();
        } else {
          $toc.removeClass('collapsed');
          $toc.find('.toc-list').show();
        }
      }

      // Adjust on load and resize
      adjustTOC();
      $(window).on('resize.guide-toc', adjustTOC);
    },

    detach: function (context, settings, trigger) {
      if (trigger === 'unload') {
        $(window).off('resize.guide-toc');
      }
    }
  };

})(jQuery, Drupal);
