jQuery(document).ready(function($) {
    'use strict';
    
    // Fetch data button click handler
    $('#fetch-data').on('click', function(e) {
        e.preventDefault();
        
        var button = $(this);
        var responseDiv = $('#api-response');
        
        // Disable button and show loading state
        button.prop('disabled', true).text('Fetching...');
        responseDiv.html('<p>Loading...</p>');
        
        // Make AJAX request
        $.ajax({
            url: simple_http_api.ajax_url,
            type: 'POST',
            dataType: 'json',
            data: {
                action: 'fetch_api_data',
                nonce: simple_http_api.nonce
            },
            success: function(response) {
                if (response.success) {
                    var html = '<div class="notice notice-success">';
                    html += '<h4>API Response (HTTP ' + response.data.response_code + '):</h4>';
                    html += '<p><strong>Title:</strong> ' + response.data.data.title + '</p>';
                    html += '<p><strong>Body:</strong> ' + response.data.data.body + '</p>';
                    html += '<p><strong>User ID:</strong> ' + response.data.data.userId + '</p>';
                    html += '<p><strong>Fetched at:</strong> ' + response.data.timestamp + '</p>';
                    html += '<details><summary>Full JSON Response</summary>';
                    html += '<pre>' + JSON.stringify(response.data.data, null, 2) + '</pre>';
                    html += '</details>';
                    html += '</div>';
                    responseDiv.html(html);
                } else {
                    responseDiv.html('<div class="notice notice-error"><p>Error: ' + response.data + '</p></div>');
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', error);
                responseDiv.html('<div class="notice notice-error"><p>AJAX Error: ' + error + '</p></div>');
            },
            complete: function() {
                // Re-enable button
                button.prop('disabled', false).text('Fetch Sample Data');
            }
        });
    });
    
    // Send data form submit handler
    $('#send-data-form').on('submit', function(e) {
        e.preventDefault();
        
        var form = $(this);
        var responseDiv = $('#post-response');
        var submitBtn = form.find('button[type="submit"]');
        
        // Get form data
        var formData = {
            action: 'send_api_data',
            nonce: simple_http_api.nonce,
            name: $('#test-name').val(),
            email: $('#test-email').val(),
            message: $('#test-message').val()
        };
        
        // Basic validation
        if (!formData.name || !formData.email || !formData.message) {
            responseDiv.html('<div class="notice notice-error"><p>Please fill in all fields.</p></div>');
            return;
        }
        
        // Disable submit button and show loading state
        submitBtn.prop('disabled', true).text('Sending...');
        responseDiv.html('<p>Sending data...</p>');
        
        // Make AJAX request
        $.ajax({
            url: simple_http_api.ajax_url,
            type: 'POST',
            dataType: 'json',
            data: formData,
            success: function(response) {
                if (response.success) {
                    var html = '<div class="notice notice-success">';
                    html += '<h4>Data Sent Successfully (HTTP ' + response.data.response_code + '):</h4>';
                    html += '<p><strong>Name:</strong> ' + response.data.sent_data.name + '</p>';
                    html += '<p><strong>Email:</strong> ' + response.data.sent_data.email + '</p>';
                    html += '<p><strong>Message:</strong> ' + response.data.sent_data.message + '</p>';
                    html += '<p><strong>Sent at:</strong> ' + response.data.timestamp + '</p>';
                    html += '<details><summary>API Response Details</summary>';
                    html += '<pre>' + JSON.stringify(response.data.api_response.json, null, 2) + '</pre>';
                    html += '</details>';
                    html += '</div>';
                    responseDiv.html(html);
                    
                    // Clear form
                    form[0].reset();
                } else {
                    responseDiv.html('<div class="notice notice-error"><p>Error: ' + response.data + '</p></div>');
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', error);
                responseDiv.html('<div class="notice notice-error"><p>AJAX Error: ' + error + '</p></div>');
            },
            complete: function() {
                // Re-enable submit button
                submitBtn.prop('disabled', false).text('Send Test Data');
            }
        });
    });
});
