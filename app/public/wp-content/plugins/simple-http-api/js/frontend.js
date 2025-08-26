jQuery(document).ready(function($) {
    'use strict';
    
    // Frontend fetch data button handler
    $('#frontend-fetch-data').on('click', function(e) {
        e.preventDefault();
        
        var button = $(this);
        var responseDiv = $('#frontend-response');
        
        // Show loading state
        button.prop('disabled', true).text('Fetching...');
        responseDiv.show().html('<p>Loading data from API...</p>');
        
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
                    var html = '<div style="background: #d4edda; border: 1px solid #c3e6cb; padding: 10px; border-radius: 4px;">';
                    html += '<h4 style="margin-top: 0; color: #155724;">✅ Data Retrieved Successfully</h4>';
                    html += '<p><strong>Title:</strong> ' + response.data.data.title + '</p>';
                    html += '<p><strong>Content:</strong> ' + response.data.data.body.substring(0, 100) + '...</p>';
                    html += '<p><strong>Retrieved at:</strong> ' + response.data.timestamp + '</p>';
                    html += '</div>';
                    responseDiv.html(html);
                } else {
                    responseDiv.html('<div style="background: #f8d7da; border: 1px solid #f5c6cb; padding: 10px; border-radius: 4px; color: #721c24;">❌ Error: ' + response.data + '</div>');
                }
            },
            error: function(xhr, status, error) {
                console.error('Frontend AJAX Error:', error);
                responseDiv.html('<div style="background: #f8d7da; border: 1px solid #f5c6cb; padding: 10px; border-radius: 4px; color: #721c24;">❌ Network Error: ' + error + '</div>');
            },
            complete: function() {
                button.prop('disabled', false).text('Fetch Sample Data');
            }
        });
    });
    
    // Frontend form submit handler
    $('#frontend-send-form').on('submit', function(e) {
        e.preventDefault();
        
        var form = $(this);
        var submitBtn = form.find('button[type="submit"]');
        var responseDiv = $('#frontend-response');
        
        // Get form data
        var formData = {
            action: 'send_api_data',
            nonce: simple_http_api.nonce,
            name: form.find('input[name="name"]').val(),
            email: form.find('input[name="email"]').val(),
            message: form.find('textarea[name="message"]').val()
        };
        
        // Basic validation
        if (!formData.name || !formData.email || !formData.message) {
            responseDiv.show().html('<div style="background: #fff3cd; border: 1px solid #ffeaa7; padding: 10px; border-radius: 4px; color: #856404;">⚠️ Please fill in all fields.</div>');
            return;
        }
        
        // Show loading state
        submitBtn.prop('disabled', true).text('Sending...');
        responseDiv.show().html('<p>Sending your data...</p>');
        
        // Make AJAX request
        $.ajax({
            url: simple_http_api.ajax_url,
            type: 'POST',
            dataType: 'json',
            data: formData,
            success: function(response) {
                if (response.success) {
                    var html = '<div style="background: #d4edda; border: 1px solid #c3e6cb; padding: 10px; border-radius: 4px;">';
                    html += '<h4 style="margin-top: 0; color: #155724;">✅ Data Sent Successfully</h4>';
                    html += '<p><strong>Name:</strong> ' + response.data.sent_data.name + '</p>';
                    html += '<p><strong>Email:</strong> ' + response.data.sent_data.email + '</p>';
                    html += '<p><strong>Sent at:</strong> ' + response.data.timestamp + '</p>';
                    html += '</div>';
                    responseDiv.html(html);
                    
                    // Clear form
                    form[0].reset();
                } else {
                    responseDiv.html('<div style="background: #f8d7da; border: 1px solid #f5c6cb; padding: 10px; border-radius: 4px; color: #721c24;">❌ Error: ' + response.data + '</div>');
                }
            },
            error: function(xhr, status, error) {
                console.error('Frontend AJAX Error:', error);
                responseDiv.html('<div style="background: #f8d7da; border: 1px solid #f5c6cb; padding: 10px; border-radius: 4px; color: #721c24;">❌ Network Error: ' + error + '</div>');
            },
            complete: function() {
                submitBtn.prop('disabled', false).text('Send Data');
            }
        });
    });
});
