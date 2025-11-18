/**
 * Dean Topics Management JavaScript
 * Handles modal popup, search, and filtering functionality
 */

(function (Drupal, once) {
  'use strict';

  Drupal.behaviors.deanTopics = {
    attach: function (context, settings) {
      
      // Initialize results count on page load
      var tables = once('topics-init', '.topics-table', context);
      tables.forEach(function(table) {
        var totalRows = table.querySelectorAll('tbody tr').length;
        updateResultsCount(totalRows);
      });
      
      // Initialize search and filter functionality
      var searchInputs = once('topics-search', '#topicsSearch', context);
      searchInputs.forEach(function(element) {
        element.addEventListener('input', function() {
          filterTopicsTable(this.value);
        });
      });

      // Department filter
      var deptFilters = once('department-filter', '#departmentFilter', context);
      deptFilters.forEach(function(element) {
        element.addEventListener('change', function() {
          filterTopicsByDepartment(this.value);
        });
      });

      // Status filter
      var statusFilters = once('status-filter', '#statusFilter', context);
      statusFilters.forEach(function(element) {
        element.addEventListener('change', function() {
          filterTopicsByStatus(this.value);
        });
      });

      // Academic year filter
      var yearFilters = once('year-filter', '#yearFilter', context);
      yearFilters.forEach(function(element) {
        element.addEventListener('change', function() {
          filterTopicsByYear(this.value);
        });
      });

      // Clear filters button
      var clearButtons = once('clear-filters', '#clearFilters', context);
      clearButtons.forEach(function(element) {
        element.addEventListener('click', function() {
          clearAllFilters();
        });
      });

      // Modal close with ESC key
      var escapeHandler = function(e) {
        if (e.key === 'Escape') {
          closeTopicModal();
        }
      };
      
      if (!document.deanTopicsEscapeAdded) {
        document.addEventListener('keydown', escapeHandler);
        document.deanTopicsEscapeAdded = true;
      }
    }
  };

  /**
   * Show topic details in modal popup
   */
  window.showTopicModal = function(data) {
    document.getElementById("modalTitle").textContent = data.title;
    document.getElementById("modalTopicCode").textContent = data.topic_code;
    document.getElementById("modalFaculty").textContent = data.faculty;
    document.getElementById("modalDepartment").textContent = data.department;
    document.getElementById("modalAcademicYear").textContent = data.academic_year;
    document.getElementById("modalEligibility").textContent = data.eligibility;
    document.getElementById("modalDescription").innerHTML = data.description;
    document.getElementById("modalCreated").textContent = data.created;
    
    var statusBadge = document.getElementById("modalStatus");
    statusBadge.textContent = data.status;
    statusBadge.className = "status-badge " + (data.status === "Published" ? "published" : "unpublished");
    
    var modal = document.getElementById("topicModal");
    modal.style.display = "block";
    document.body.style.overflow = "hidden";
    
    // Add animation class
    modal.querySelector('.topic-modal-content').classList.add('modal-open');
  };

  /**
   * Close topic modal
   */
  window.closeTopicModal = function() {
    var modal = document.getElementById("topicModal");
    var content = modal.querySelector('.topic-modal-content');
    
    content.classList.remove('modal-open');
    
    setTimeout(function() {
      modal.style.display = "none";
      document.body.style.overflow = "auto";
    }, 200);
  };

  /**
   * Filter topics table by search term
   */
  function filterTopicsTable(searchTerm) {
    var term = searchTerm.toLowerCase().trim();
    var rows = document.querySelectorAll('.topics-table tbody tr');
    var visibleCount = 0;
    
    rows.forEach(function(row) {
      var text = row.textContent.toLowerCase();
      
      if (term === '' || text.includes(term)) {
        row.style.display = '';
        visibleCount++;
      } else {
        row.style.display = 'none';
      }
    });
    
    updateResultsCount(visibleCount);
    applyAdditionalFilters();
  }

  /**
   * Filter topics by department
   */
  function filterTopicsByDepartment(department) {
    var rows = document.querySelectorAll('.topics-table tbody tr');
    
    rows.forEach(function(row) {
      var cells = row.querySelectorAll('td');
      if (cells.length > 3) {
        var deptCell = cells[3].textContent.trim();
        
        if (department === '' || deptCell === department) {
          row.setAttribute('data-dept-visible', 'true');
        } else {
          row.setAttribute('data-dept-visible', 'false');
        }
      }
    });
    
    applyAdditionalFilters();
  }

  /**
   * Filter topics by status
   */
  function filterTopicsByStatus(status) {
    var rows = document.querySelectorAll('.topics-table tbody tr');
    
    rows.forEach(function(row) {
      var statusBadge = row.querySelector('.status-badge');
      
      if (statusBadge) {
        var rowStatus = statusBadge.textContent.trim();
        
        if (status === '' || rowStatus === status) {
          row.setAttribute('data-status-visible', 'true');
        } else {
          row.setAttribute('data-status-visible', 'false');
        }
      }
    });
    
    applyAdditionalFilters();
  }

  /**
   * Filter topics by academic year
   */
  function filterTopicsByYear(year) {
    var rows = document.querySelectorAll('.topics-table tbody tr');
    
    rows.forEach(function(row) {
      var cells = row.querySelectorAll('td');
      if (cells.length > 4) {
        var yearCell = cells[4].textContent.trim();
        
        if (year === '' || yearCell === year) {
          row.setAttribute('data-year-visible', 'true');
        } else {
          row.setAttribute('data-year-visible', 'false');
        }
      }
    });
    
    applyAdditionalFilters();
  }

  /**
   * Apply all active filters
   */
  function applyAdditionalFilters() {
    var rows = document.querySelectorAll('.topics-table tbody tr');
    var visibleCount = 0;
    
    rows.forEach(function(row) {
      var deptVisible = row.getAttribute('data-dept-visible');
      var statusVisible = row.getAttribute('data-status-visible');
      var yearVisible = row.getAttribute('data-year-visible');
      
      // Show only if all filters pass (or are not set)
      var shouldShow = (deptVisible === null || deptVisible === 'true') &&
                       (statusVisible === null || statusVisible === 'true') &&
                       (yearVisible === null || yearVisible === 'true') &&
                       row.style.display !== 'none';
      
      if (shouldShow) {
        row.style.display = '';
        visibleCount++;
      } else {
        if (deptVisible === 'false' || statusVisible === 'false' || yearVisible === 'false') {
          row.style.display = 'none';
        }
      }
    });
    
    updateResultsCount(visibleCount);
  }

  /**
   * Clear all filters
   */
  function clearAllFilters() {
    // Clear search input
    var searchInput = document.getElementById('topicsSearch');
    if (searchInput) {
      searchInput.value = '';
    }
    
    // Clear filter selects
    var filters = ['departmentFilter', 'statusFilter', 'yearFilter'];
    filters.forEach(function(filterId) {
      var filterElement = document.getElementById(filterId);
      if (filterElement) {
        filterElement.value = '';
      }
    });
    
    // Reset all rows
    var rows = document.querySelectorAll('.topics-table tbody tr');
    rows.forEach(function(row) {
      row.style.display = '';
      row.removeAttribute('data-dept-visible');
      row.removeAttribute('data-status-visible');
      row.removeAttribute('data-year-visible');
    });
    
    updateResultsCount(rows.length);
  }

  /**
   * Update results count display
   */
  function updateResultsCount(count) {
    var countElement = document.getElementById('resultsCount');
    if (countElement) {
      countElement.textContent = count;
    }
  }

  /**
   * Click outside modal to close
   */
  window.onclick = function(event) {
    var modal = document.getElementById("topicModal");
    if (event.target === modal) {
      closeTopicModal();
    }
  };

  /**
   * Export topics to CSV
   */
  window.exportTopicsToCSV = function() {
    var rows = document.querySelectorAll('.topics-table tbody tr');
    var csvContent = "data:text/csv;charset=utf-8,";
    
    // Add header
    csvContent += "Topic Code,Topic Title,Faculty Supervisor,Department,Academic Year,Eligibility,Created,Status\n";
    
    // Add visible rows only
    rows.forEach(function(row) {
      if (row.style.display !== 'none') {
        var cells = row.querySelectorAll('td');
        var rowData = [];
        
        for (var i = 0; i < cells.length - 1; i++) { // Exclude last column (View button)
          var text = cells[i].textContent.trim().replace(/"/g, '""');
          rowData.push('"' + text + '"');
        }
        
        csvContent += rowData.join(',') + "\n";
      }
    });
    
    // Download file
    var encodedUri = encodeURI(csvContent);
    var link = document.createElement("a");
    link.setAttribute("href", encodedUri);
    link.setAttribute("download", "topics_" + new Date().toISOString().split('T')[0] + ".csv");
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
  };

})(Drupal, once);
