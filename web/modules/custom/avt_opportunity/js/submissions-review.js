/**
 * @file
 * Submissions Review Dashboard JavaScript.
 */

(function (Drupal, drupalSettings) {
  'use strict';

  /**
   * Submissions review behavior.
   */
  Drupal.behaviors.submissionsReview = {
    attach: function (context, settings) {
      // Only run once on the document
      if (context !== document) {
        return;
      }
      
      const postFilter = document.getElementById('post-filter');
      const batchSection = document.getElementById('batch-section');
      const advancedSection = document.getElementById('advanced-section');
      const selectPostPrompt = document.getElementById('select-post-prompt');
      const batchFilter = document.getElementById('batch-filter');
      const dateFrom = document.querySelector('input[name="date_from"]');
      const dateTo = document.querySelector('input[name="date_to"]');
      
      // Show/hide sections based on post selection
      function updateSectionsVisibility(postId) {
        const sections = document.querySelectorAll('.row.g-3.mt-2');
        
        if (postId) {
          if (batchSection) batchSection.classList.remove('d-none');
          if (advancedSection) advancedSection.classList.remove('d-none');
          if (selectPostPrompt) selectPostPrompt.classList.add('d-none');
          sections.forEach(function(section) {
            section.classList.remove('d-none');
          });
        } else {
          if (batchSection) batchSection.classList.add('d-none');
          if (advancedSection) advancedSection.classList.add('d-none');
          if (selectPostPrompt) selectPostPrompt.classList.remove('d-none');
          sections.forEach(function(section) {
            if (section.id !== 'batch-section') {
              section.classList.add('d-none');
            }
          });
        }
      }
      
      function updateFiltersForPost(postId) {
        const postsData = drupalSettings.avtOpportunity && drupalSettings.avtOpportunity.posts;
        
        if (!postId || !postsData) {
          // Reset filters if no post selected
          if (batchFilter) {
            batchFilter.innerHTML = '<option value="">All Batches</option>';
          }
          return;
        }
        
        const post = postsData[postId];
        if (!post) return;
        
        // Handle batch-wise posts - populate quarterly batch options
        if (post.mode === 'batch') {
          // Clear date filters for batch mode
          if (dateFrom) dateFrom.value = '';
          if (dateTo) dateTo.value = '';
          
          // Populate batch options with counts
          if (batchFilter) {
            batchFilter.innerHTML = '<option value="">All Batches</option>';
            if (post.batches && post.batches.length > 0) {
              const batchCounts = post.batch_counts || {};
              post.batches.forEach(function(batch) {
                const option = document.createElement('option');
                option.value = batch;
                const count = batchCounts[batch] || 0;
                option.textContent = batch + ' (' + count + ')';
                batchFilter.appendChild(option);
              });
            }
          }
        }
        
        // Handle period-wise posts - auto-fill dates
        if (post.mode === 'period') {
          if (post.start_date && dateFrom) {
            dateFrom.value = post.start_date;
          }
          if (post.end_date && dateTo) {
            dateTo.value = post.end_date;
          }
          
          if (batchFilter) {
            batchFilter.innerHTML = '<option value="">N/A (Period Mode)</option>';
            if (post.batch_name) {
              const option = document.createElement('option');
              option.value = post.batch_name;
              option.textContent = post.batch_name + ' (Period)';
              option.selected = true;
              batchFilter.appendChild(option);
            }
          }
        }
      }
      
      // Post filter change handler
      if (postFilter && !postFilter.dataset.initialized) {
        postFilter.dataset.initialized = 'true';
        
        postFilter.addEventListener('change', function() {
          updateFiltersForPost(this.value);
          updateSectionsVisibility(this.value);
        });
        
        // Trigger on page load if a post is already selected
        if (postFilter.value) {
          updateFiltersForPost(postFilter.value);
          updateSectionsVisibility(postFilter.value);
        }
      }
      
      // Batch filter change handler - auto-fill dates for quarters
      if (batchFilter && !batchFilter.dataset.initialized) {
        batchFilter.dataset.initialized = 'true';
        
        batchFilter.addEventListener('change', function() {
          const selectedBatch = this.value;
          const postsData = drupalSettings.avtOpportunity && drupalSettings.avtOpportunity.posts;
          const selectedPostId = postFilter ? postFilter.value : '';
          
          if (!selectedBatch || !postsData || !selectedPostId) return;
          
          const post = postsData[selectedPostId];
          if (!post || post.mode !== 'batch') return;
          
          // Parse quarter and calculate date range
          const match = selectedBatch.match(/Q(\d)-(\d{4})/);
          if (!match) return;
          
          const quarter = parseInt(match[1]);
          const year = parseInt(match[2]);
          
          const quarterRanges = {
            1: { start: '-01-01', end: '-03-31' },
            2: { start: '-04-01', end: '-06-30' },
            3: { start: '-07-01', end: '-09-30' },
            4: { start: '-10-01', end: '-12-31' }
          };
          
          const range = quarterRanges[quarter];
          if (range && dateFrom && dateTo) {
            dateFrom.value = year + range.start;
            dateTo.value = year + range.end;
          }
        });
      }
      
      // Select all functionality
      const selectAll = document.getElementById('select-all');
      const bulkActions = document.getElementById('bulk-actions');
      const checkboxes = document.querySelectorAll('.submission-checkbox');
      
      if (selectAll && !selectAll.dataset.initialized) {
        selectAll.dataset.initialized = 'true';
        
        function updateBulkActions() {
          const checked = document.querySelectorAll('.submission-checkbox:checked');
          if (bulkActions) {
            bulkActions.classList.toggle('d-none', checked.length === 0);
          }
          
          if (selectAll) {
            if (checked.length === 0) {
              selectAll.checked = false;
              selectAll.indeterminate = false;
            } else if (checked.length === checkboxes.length) {
              selectAll.checked = true;
              selectAll.indeterminate = false;
            } else {
              selectAll.checked = false;
              selectAll.indeterminate = true;
            }
          }
        }
        
        selectAll.addEventListener('change', function() {
          checkboxes.forEach(function(cb) {
            cb.checked = selectAll.checked;
          });
          updateBulkActions();
        });
        
        checkboxes.forEach(function(cb) {
          cb.addEventListener('change', updateBulkActions);
        });
      }
      
      // Status action handlers
      const statusActions = document.querySelectorAll('.status-action');
      statusActions.forEach(function(action) {
        if (action.dataset.initialized) return;
        action.dataset.initialized = 'true';
        
        action.addEventListener('click', function(e) {
          e.preventDefault();
          const appId = this.dataset.appId;
          const status = this.dataset.status;
          
          const statusLabels = {
            'submitted': 'Submitted',
            'accepted': 'Accepted',
            'rejected': 'Rejected'
          };
          
          if (confirm('Change status to "' + statusLabels[status] + '"?')) {
            fetch('/opportunity-admin/applications/update-status', {
              method: 'POST',
              headers: {
                'Content-Type': 'application/json',
              },
              body: JSON.stringify({
                app_id: appId,
                status: status
              })
            })
            .then(function(response) { return response.json(); })
            .then(function(data) {
              if (data.success) {
                location.reload();
              } else {
                alert('Error: ' + data.message);
              }
            })
            .catch(function(error) {
              alert('Network error. Please try again.');
            });
          }
        });
      });
      
      // Reapply action handlers
      const reapplyActions = document.querySelectorAll('.reapply-action');
      reapplyActions.forEach(function(action) {
        if (action.dataset.initialized) return;
        action.dataset.initialized = 'true';
        
        action.addEventListener('click', function(e) {
          e.preventDefault();
          const appId = this.dataset.appId;
          
          if (confirm('Allow this candidate to reapply for this post?')) {
            fetch('/opportunity-admin/applications/allow-reapply', {
              method: 'POST',
              headers: {
                'Content-Type': 'application/json',
              },
              body: JSON.stringify({
                app_id: appId
              })
            })
            .then(function(response) { return response.json(); })
            .then(function(data) {
              if (data.success) {
                alert('Candidate can now reapply');
                location.reload();
              } else {
                alert('Error: ' + data.message);
              }
            })
            .catch(function(error) {
              alert('Network error. Please try again.');
            });
          }
        });
      });
      
      // Bulk update functionality
      const applyBulk = document.getElementById('apply-bulk');
      if (applyBulk && !applyBulk.dataset.initialized) {
        applyBulk.dataset.initialized = 'true';
        
        applyBulk.addEventListener('click', function() {
          const statusSelect = document.getElementById('bulk-status');
          const status = statusSelect ? statusSelect.value : '';
          const selected = Array.from(document.querySelectorAll('.submission-checkbox:checked')).map(function(cb) {
            return cb.value;
          });
          
          if (!status) {
            alert('Please select a status');
            return;
          }
          
          if (selected.length === 0) {
            alert('Please select at least one application');
            return;
          }
          
          var statusLabels = {
            'accepted': 'Accepted',
            'rejected': 'Rejected'
          };
          
          if (confirm('Update ' + selected.length + ' application(s) to "' + (statusLabels[status] || status) + '"?')) {
            applyBulk.disabled = true;
            applyBulk.innerHTML = '<i class="bi bi-hourglass-split"></i> Updating...';
            
            fetch('/opportunity-admin/submissions/bulk-update', {
              method: 'POST',
              headers: {
                'Content-Type': 'application/json',
              },
              body: JSON.stringify({
                ids: selected,
                status: status
              })
            })
            .then(function(response) { return response.json(); })
            .then(function(data) {
              if (data.success) {
                alert(data.message);
                location.reload();
              } else {
                alert('Error: ' + data.message);
                applyBulk.disabled = false;
                applyBulk.innerHTML = 'Apply';
              }
            })
            .catch(function(error) {
              alert('Network error. Please try again.');
              applyBulk.disabled = false;
              applyBulk.innerHTML = 'Apply';
            });
          }
        });
      }
    }
  };

})(Drupal, drupalSettings);
