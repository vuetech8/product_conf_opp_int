(function (Drupal, drupalSettings) {
  'use strict';

  /**
   * Tab functionality for webform views.
   */
  Drupal.behaviors.webformTabs = {
    attach: function (context, settings) {
      // Find all tab links that haven't been processed yet
      var tabs = context.querySelectorAll('.nav-tabs .nav-link:not(.processed)');
      
      // Process each tab
      for (var i = 0; i < tabs.length; i++) {
        var tab = tabs[i];
        tab.classList.add('processed');
        
        // Add click handler
        tab.addEventListener('click', function(e) {
          e.preventDefault();
          e.stopPropagation();
          
          var clickedTab = this;
          var targetId = clickedTab.getAttribute('data-bs-target');
          
          if (!targetId) {
            return;
          }
          
          // Find the tab container
          var tabContainer = clickedTab.closest('.view-options-tabs');
          if (!tabContainer) {
            return;
          }
          
          // Find all tabs in this container
          var allTabs = tabContainer.querySelectorAll('.nav-link');
          var contentContainer = tabContainer.nextElementSibling;
          
          if (!contentContainer || !contentContainer.classList.contains('tab-content')) {
            contentContainer = document.querySelector('.tab-content');
          }
          
          if (!contentContainer) {
            return;
          }
          
          var allPanes = contentContainer.querySelectorAll('.tab-pane');
          var targetPane = contentContainer.querySelector(targetId);
          
          if (!targetPane) {
            return;
          }
          
          // Remove active classes from all tabs
          for (var j = 0; j < allTabs.length; j++) {
            allTabs[j].classList.remove('active');
          }
          
          // Remove active classes from all panes
          for (var k = 0; k < allPanes.length; k++) {
            allPanes[k].classList.remove('show', 'active');
          }
          
          // Activate clicked tab
          clickedTab.classList.add('active');
          
          // Activate target pane
          targetPane.classList.add('show', 'active');
        });
      }
    }
  };

})(Drupal, drupalSettings);