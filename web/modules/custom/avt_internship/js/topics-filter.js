/**
 * @file
 * Faculty Topics Filter functionality.
 */

(function (Drupal) {
  'use strict';

  /**
   * Filter topics table based on selected criteria.
   */
  window.filterTopics = function() {
    const year = document.getElementById('filter-year').value;
    const status = document.getElementById('filter-status').value;
    const search = document.getElementById('filter-search').value.toLowerCase();
    const rows = document.querySelectorAll('.topic-row');
    
    let visibleCount = 0;
    
    rows.forEach(function(row) {
      let show = true;
      
      // Filter by year
      if (year && row.dataset.year !== year) {
        show = false;
      }
      
      // Filter by status
      if (status && row.dataset.status !== status) {
        show = false;
      }
      
      // Filter by search text
      if (search && !row.dataset.searchtext.toLowerCase().includes(search)) {
        show = false;
      }
      
      // Show or hide row
      row.style.display = show ? '' : 'none';
      
      if (show) {
        visibleCount++;
      }
    });
    
    // Update results count
    updateResultsCount(visibleCount, rows.length);
  };

  /**
   * Reset all filters.
   */
  window.resetFilters = function() {
    document.getElementById('filter-year').value = '';
    document.getElementById('filter-status').value = '';
    document.getElementById('filter-search').value = '';
    filterTopics();
  };

  /**
   * Update the results count display.
   */
  function updateResultsCount(visible, total) {
    let countElement = document.getElementById('results-count');
    
    if (!countElement) {
      // Create count element if it doesn't exist
      const tableContainer = document.querySelector('.table-responsive');
      if (tableContainer) {
        countElement = document.createElement('div');
        countElement.id = 'results-count';
        countElement.className = 'alert alert-info mb-2';
        tableContainer.insertBefore(countElement, tableContainer.firstChild);
      }
    }
    
    if (countElement) {
      if (visible === total) {
        countElement.style.display = 'none';
      } else {
        countElement.style.display = 'block';
        countElement.textContent = 'Showing ' + visible + ' of ' + total + ' topics';
      }
    }
  }

})(Drupal);
