(function ($, Drupal) {
  'use strict';

  Drupal.behaviors.eventRegistrationAdmin = {
    attach: function (context, settings) {
      // Event date change handler
      $('#admin-event-date-filter', context).once('admin-event-date').on('change', function () {
        var eventDate = $(this).val();
        
        if (eventDate) {
          // Fetch event names for the selected date
          $.ajax({
            url: '/admin/event-registration/ajax/events',
            data: { event_date: eventDate },
            dataType: 'json',
            success: function (data) {
              var $eventNameSelect = $('#admin-event-name-filter');
              $eventNameSelect.empty();
              $eventNameSelect.append('<option value="">- Select Event Name -</option>');
              
              $.each(data, function (id, name) {
                $eventNameSelect.append('<option value="' + id + '">' + name + '</option>');
              });
            },
            error: function () {
              console.error('Error fetching event names');
            }
          });
          
          // Update export link
          updateExportLink(eventDate, '');
        } else {
          // Reset event name dropdown
          $('#admin-event-name-filter').empty().append('<option value="">- Select Event Name -</option>');
          $('#participant-count').empty();
          $('#registrations-table').empty();
          updateExportLink('', '');
        }
      });

      // Event name change handler
      $('#admin-event-name-filter', context).once('admin-event-name').on('change', function () {
        var eventDate = $('#admin-event-date-filter').val();
        var eventName = $(this).val();
        
        if (eventDate) {
          // Fetch registrations
          fetchRegistrations(eventDate, eventName);
          updateExportLink(eventDate, eventName);
        }
      });

      function fetchRegistrations(eventDate, eventName) {
        var params = { event_date: eventDate };
        if (eventName) {
          params.event_name = eventName;
        }
        
        $.ajax({
          url: '/admin/event-registration/ajax/registrations',
          data: params,
          dataType: 'json',
          success: function (data) {
            // Update participant count
            $('#participant-count').html('<h3>Total Participants: ' + data.count + '</h3>');
            
            // Build table
            if (data.registrations.length > 0) {
              var table = '<table class="admin-registrations-table">';
              table += '<thead><tr>';
              table += '<th>Name</th>';
              table += '<th>Email</th>';
              table += '<th>Event Date</th>';
              table += '<th>Event Name</th>';
              table += '<th>College Name</th>';
              table += '<th>Department</th>';
              table += '<th>Submission Date</th>';
              table += '</tr></thead><tbody>';
              
              $.each(data.registrations, function (index, reg) {
                table += '<tr>';
                table += '<td>' + reg.name + '</td>';
                table += '<td>' + reg.email + '</td>';
                table += '<td>' + reg.event_date + '</td>';
                table += '<td>' + reg.event_name + '</td>';
                table += '<td>' + reg.college_name + '</td>';
                table += '<td>' + reg.department + '</td>';
                table += '<td>' + reg.submission_date + '</td>';
                table += '</tr>';
              });
              
              table += '</tbody></table>';
              $('#registrations-table').html(table);
            } else {
              $('#registrations-table').html('<p>No registrations found.</p>');
            }
          },
          error: function () {
            console.error('Error fetching registrations');
            $('#participant-count').empty();
            $('#registrations-table').html('<p>Error loading registrations.</p>');
          }
        });
      }

      function updateExportLink(eventDate, eventName) {
        var $link = $('#export-csv-link');
        var baseUrl = '/admin/event-registration/export-csv';
        var params = [];
        
        if (eventDate) {
          params.push('event_date=' + encodeURIComponent(eventDate));
        }
        if (eventName) {
          params.push('event_name=' + encodeURIComponent(eventName));
        }
        
        if (params.length > 0) {
          $link.attr('href', baseUrl + '?' + params.join('&'));
        } else {
          $link.attr('href', baseUrl);
        }
      }
    }
  };

})(jQuery, Drupal);
