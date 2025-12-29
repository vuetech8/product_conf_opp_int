(function ($, Drupal, drupalSettings, once) {
  'use strict';

  Drupal.behaviors.participantsManagement = {
    attach: function (context, settings) {
      // Select all functionality
      once('select-all', '#select-all, .select-all-checkbox', context).forEach(function(el) {
        $(el).on('change', function() {
          var isChecked = $(this).is(':checked');
          $('.participant-checkbox').prop('checked', isChecked);
          $('#select-all, .select-all-checkbox').prop('checked', isChecked);
          updateBulkActions();
        });
      });

      // Individual checkbox change
      once('participant-checkbox', '.participant-checkbox', context).forEach(function(el) {
        $(el).on('change', function() {
          updateBulkActions();
          
          // Update select all checkbox
          var totalCheckboxes = $('.participant-checkbox').length;
          var checkedCheckboxes = $('.participant-checkbox:checked').length;
          
          if (checkedCheckboxes === 0) {
            $('#select-all, .select-all-checkbox').prop('checked', false).prop('indeterminate', false);
          } else if (checkedCheckboxes === totalCheckboxes) {
            $('#select-all, .select-all-checkbox').prop('checked', true).prop('indeterminate', false);
          } else {
            $('#select-all, .select-all-checkbox').prop('checked', false).prop('indeterminate', true);
          }
        });
      });

      // Bulk email button
      once('bulk-email', '#bulk-email-btn', context).forEach(function(el) {
        $(el).on('click', function() {
          var selectedUsers = getSelectedUsers();
          if (selectedUsers.length === 0) {
            alert('Please select at least one participant.');
            return;
          }
          
          var conferenceId = drupalSettings.avt_conference.conference_id;
          // Redirect with users as GET parameter
          window.location.href = '/conference-admin/conference/' + conferenceId + '/participants/bulk-email?users=' + selectedUsers.join(',');
        });
      });

      // Single email button
      once('single-email', '.single-email-btn', context).forEach(function(el) {
        $(el).on('click', function() {
          var uid = $(this).data('uid');
          var conferenceId = drupalSettings.avt_conference.conference_id;
          window.location.href = '/conference-admin/conference/' + conferenceId + '/participants/bulk-email?users=' + uid;
        });
      });

      // Upload certificate button
      once('upload-cert', '.upload-cert-btn', context).forEach(function(el) {
        $(el).on('click', function() {
          var uid = $(this).data('uid');
          var conferenceId = drupalSettings.avt_conference.conference_id;
          window.location.href = '/conference-admin/conference/' + conferenceId + '/participants/' + uid + '/certificate';
        });
      });

      // Update bulk actions state
      function updateBulkActions() {
        var selectedCount = $('.participant-checkbox:checked').length;
        var bulkBtn = $('#bulk-email-btn');
        
        if (selectedCount > 0) {
          bulkBtn.prop('disabled', false);
          bulkBtn.html('📧 Send Bulk Email (' + selectedCount + ')');
        } else {
          bulkBtn.prop('disabled', true);
          bulkBtn.html('📧 Send Bulk Email');
        }
      }

      // Get selected user IDs
      function getSelectedUsers() {
        var selected = [];
        $('.participant-checkbox:checked').each(function() {
          selected.push($(this).val());
        });
        return selected;
      }

      // Email template selection
      once('email-template', 'select[name="template"]', context).forEach(function(el) {
        $(el).on('change', function() {
          var template = $(this).val();
          var subjectField = $('input[name="subject"]');
          var messageField = $('textarea[name="message"]');
          
          switch (template) {
            case 'certificate_ready':
              subjectField.val('Your Certificate is Ready - [conference:title]');
              messageField.val('Dear [user:name],\n\nWe are pleased to inform you that your participation certificate for [conference:title] is now ready and available for download.\n\nPlease log in to your account to download your certificate.\n\nBest regards,\n[site:name]');
              break;
            case 'payment_reminder':
              subjectField.val('Payment Reminder - [conference:title]');
              messageField.val('Dear [user:name],\n\nThis is a friendly reminder that your payment for [conference:title] is still pending.\n\nPlease complete your payment at your earliest convenience to confirm your participation.\n\nBest regards,\n[site:name]');
              break;
            case 'abstract_reminder':
              subjectField.val('Abstract Submission Reminder - [conference:title]');
              messageField.val('Dear [user:name],\n\nThis is a reminder to submit your abstract for [conference:title].\n\nPlease ensure you submit your abstract before the deadline.\n\nBest regards,\n[site:name]');
              break;
            case 'event_reminder':
              subjectField.val('Event Reminder - [conference:title]');
              messageField.val('Dear [user:name],\n\nThis is a reminder that [conference:title] is approaching.\n\nWe look forward to seeing you at the event.\n\nBest regards,\n[site:name]');
              break;
            case 'custom':
              subjectField.val('');
              messageField.val('');
              break;
          }
        });
      });
    }
  };

})(jQuery, Drupal, drupalSettings, once);
