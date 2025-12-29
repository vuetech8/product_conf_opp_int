/**
 * Conference Landing Page JavaScript
 */
(function ($, Drupal, once) {
  'use strict';

  Drupal.behaviors.conferenceLanding = {
    attach: function (context, settings) {
      // Smooth scroll for anchor links
      once('smooth-scroll', 'a[href^="#"]', context).forEach(function(el) {
        $(el).on('click', function(e) {
          e.preventDefault();
          const target = $(this.getAttribute('href'));
          if (target.length) {
            $('html, body').animate({
              scrollTop: target.offset().top - 80
            }, 800);
          }
        });
      });

      // Animate elements on scroll
      const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -100px 0px'
      };

      const observer = new IntersectionObserver(function(entries) {
        entries.forEach(entry => {
          if (entry.isIntersecting) {
            entry.target.classList.add('animate-in');
          }
        });
      }, observerOptions);

      // Observe feature cards
      $('.feature-card, .process-step, .quick-link-card', context).each(function() {
        observer.observe(this);
      });
    }
  };

})(jQuery, Drupal, once);
