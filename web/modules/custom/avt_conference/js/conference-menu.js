/**
 * @file
 * Conference Dynamic Menu JavaScript.
 */

(function ($, Drupal, once) {
  'use strict';

  /**
   * Conference Dynamic Menu behavior.
   */
  Drupal.behaviors.conferenceDynamicMenu = {
    attach: function (context, settings) {
      // Initialize dropdowns
      once('conference-menu-dropdown', '.conference-dynamic-menu .dropdown', context).forEach(function (dropdown) {
        var $dropdown = $(dropdown);
        var $toggle = $dropdown.find('> .dropdown-toggle');
        var $menu = $dropdown.find('> .dropdown-menu');
        
        // Desktop: hover behavior
        if (window.innerWidth > 991) {
          $dropdown.on('mouseenter', function () {
            $menu.addClass('show');
          }).on('mouseleave', function () {
            $menu.removeClass('show');
          });
        }
        
        // Mobile/tablet: click behavior
        $toggle.on('click', function (e) {
          if (window.innerWidth <= 991) {
            e.preventDefault();
            e.stopPropagation();
            $menu.toggleClass('show');
            
            // Close other open menus
            $('.conference-dynamic-menu .dropdown-menu.show').not($menu).removeClass('show');
          }
        });
      });
      
      // Handle nested submenus
      once('conference-menu-submenu', '.conference-dynamic-menu .dropdown-submenu', context).forEach(function (submenu) {
        var $submenu = $(submenu);
        var $toggle = $submenu.find('> .dropdown-toggle');
        var $menu = $submenu.find('> .dropdown-menu');
        
        // Desktop: hover behavior
        if (window.innerWidth > 991) {
          $submenu.on('mouseenter', function () {
            $menu.addClass('show');
          }).on('mouseleave', function () {
            $menu.removeClass('show');
          });
        }
        
        // Mobile/tablet: click behavior
        $toggle.on('click', function (e) {
          if (window.innerWidth <= 991) {
            e.preventDefault();
            e.stopPropagation();
            $menu.toggleClass('show');
          }
        });
      });
      
      // Close menus when clicking outside
      $(document).on('click', function (e) {
        if (!$(e.target).closest('.conference-dynamic-menu').length) {
          $('.conference-dynamic-menu .dropdown-menu.show').removeClass('show');
        }
      });
      
      // Handle window resize
      $(window).on('resize', function () {
        // Close all menus on resize
        $('.conference-dynamic-menu .dropdown-menu.show').removeClass('show');
      });
      
      // Keyboard accessibility
      once('conference-menu-keyboard', '.conference-dynamic-menu .nav-link, .conference-dynamic-menu .dropdown-item', context).forEach(function (link) {
        $(link).on('keydown', function (e) {
          var $this = $(this);
          var $parent = $this.closest('.nav-item, .dropdown-submenu');
          var $menu = $parent.find('> .dropdown-menu');
          
          // Enter or Space - toggle dropdown
          if ((e.keyCode === 13 || e.keyCode === 32) && $this.hasClass('dropdown-toggle')) {
            e.preventDefault();
            $menu.toggleClass('show');
          }
          
          // Escape - close dropdown
          if (e.keyCode === 27) {
            $menu.removeClass('show');
            $this.focus();
          }
          
          // Arrow down - move to first item
          if (e.keyCode === 40 && $this.hasClass('dropdown-toggle')) {
            e.preventDefault();
            $menu.addClass('show');
            $menu.find('.dropdown-item:first').focus();
          }
        });
      });
    }
  };

})(jQuery, Drupal, once);
