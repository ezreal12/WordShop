jQuery(document).ready(function($) {
    'use strict';
    
    // Email validation helper
    function isValidEmail(email) {
        var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }
    
    // LLM Progress and Results helpers
    function updateLLMProgress(message, status) {
        var progressDiv = $('#llm-progress');
        var statusClass = '';
        
        if (status === 'running') {
            statusClass = 'notice-info';
        } else if (status === 'success') {
            statusClass = 'notice-success';
        } else if (status === 'error') {
            statusClass = 'notice-error';
        }
        
        var html = '<div class="notice ' + statusClass + '" style="padding: 10px; margin: 5px 0;">';
        html += '<strong>' + message + '</strong>';
        html += '</div>';
        
        progressDiv.html(html);
    }
    
    function displayLLMResults(data, title) {
        var resultsDiv = $('#llm-results');
        var html = '<div class="notice notice-success" style="padding: 15px; margin: 10px 0;">';
        html += '<h4>' + title + '</h4>';
        
        if (data.assistant_response) {
            html += '<div style="margin: 10px 0;"><strong>User Message:</strong><div style="background: #f9f9f9; padding: 10px; margin: 5px 0;">' + data.user_message + '</div></div>';
            html += '<div style="margin: 10px 0;"><strong>AI Response:</strong><div style="background: #f0f8ff; padding: 10px; margin: 5px 0;">' + data.assistant_response + '</div></div>';
            html += '<div style="margin: 10px 0;"><small><strong>Model:</strong> ' + data.model + '</small><br>';
            if (data.usage) {
                html += '<small><strong>Tokens:</strong> ' + data.usage.total_tokens + '</small><br>';
            }
            html += '<small><strong>Time:</strong> ' + data.timestamp + '</small></div>';
        }
        
        html += '<details><summary>View Full JSON Response</summary>';
        html += '<pre style="background: #f1f1f1; padding: 10px; border-radius: 4px; max-height: 300px; overflow-y: auto;">';
        html += JSON.stringify(data, null, 2);
        html += '</pre></details>';
        html += '</div>';
        
        resultsDiv.html(html);
    }
    
    // Fetch data button click handler
    $('#fetch-data').on('click', function(e) {
        e.preventDefault();
        
        var button = $(this);
        var responseDiv = $('#api-response');
        
        button.prop('disabled', true).text('Fetching...');
        responseDiv.html('<p>Loading...</p>');
        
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
                responseDiv.html('<div class="notice notice-error"><p>AJAX Error: ' + error + '</p></div>');
            },
            complete: function() {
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
        
        var formData = {
            action: 'send_api_data',
            nonce: simple_http_api.nonce,
            name: $('#test-name').val(),
            email: $('#test-email').val(),
            message: $('#test-message').val()
        };
        
        if (!formData.name || !formData.email || !formData.message) {
            responseDiv.html('<div class="notice notice-error"><p>Please fill in all fields.</p></div>');
            return;
        }
        
        submitBtn.prop('disabled', true).text('Sending...');
        responseDiv.html('<p>Sending data...</p>');
        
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
                    form[0].reset();
                } else {
                    responseDiv.html('<div class="notice notice-error"><p>Error: ' + response.data + '</p></div>');
                }
            },
            error: function(xhr, status, error) {
                responseDiv.html('<div class="notice notice-error"><p>AJAX Error: ' + error + '</p></div>');
            },
            complete: function() {
                submitBtn.prop('disabled', false).text('Send Test Data');
            }
        });
    });
    
    // LLM API Test Handlers
    $('#llm-health-check').on('click', function() {
        updateLLMProgress('Starting health check...', 'running');
        
        $.post(ajaxurl, {
            action: 'llm_health_check',
            nonce: simple_http_api.nonce
        })
        .done(function(response) {
            if (response.success) {
                updateLLMProgress('✅ Health check passed', 'success');
                displayLLMResults(response.data, 'Health Check Results');
                $('#llm-register').prop('disabled', false);
            } else {
                updateLLMProgress('❌ Health check failed', 'error');
                displayLLMResults(response.data, 'Health Check Error');
            }
        })
        .fail(function(xhr, status, error) {
            updateLLMProgress('❌ Health check failed: ' + error, 'error');
            displayLLMResults({error: error, status: status}, 'Health Check Error');
        });
    });

    $('#llm-register').on('click', function() {
        var email = $('#reg-email').val().trim();
        var username = $('#reg-username').val().trim();
        var password = $('#reg-password').val().trim();
        
        if (!email || !username || !password) {
            updateLLMProgress('❌ Please fill in all registration fields', 'error');
            return;
        }
        
        if (!isValidEmail(email)) {
            updateLLMProgress('❌ Please enter a valid email address', 'error');
            return;
        }
        
        updateLLMProgress('Registering user...', 'running');
        
        $.post(ajaxurl, {
            action: 'llm_register',
            nonce: simple_http_api.nonce,
            email: email,
            username: username,
            password: password
        })
        .done(function(response) {
            if (response.success) {
                updateLLMProgress('✅ Registration successful', 'success');
                displayLLMResults(response.data, 'Registration Results');
                $('#llm-login-test').prop('disabled', false);
                // Pre-fill login form
                $('#login-username').val(username);
                $('#login-password').val(password);
            } else {
                updateLLMProgress('❌ Registration failed', 'error');
                displayLLMResults(response.data, 'Registration Error');
            }
        })
        .fail(function(xhr, status, error) {
            updateLLMProgress('❌ Registration failed: ' + error, 'error');
            displayLLMResults({error: error, status: status}, 'Registration Error');
        });
    });

    $('#llm-login-test').on('click', function() {
        var username = $('#login-username').val().trim();
        var password = $('#login-password').val().trim();
        
        if (!username || !password) {
            updateLLMProgress('❌ Please enter username and password', 'error');
            return;
        }
        
        updateLLMProgress('Testing login...', 'running');
        
        $.post(ajaxurl, {
            action: 'llm_login',
            nonce: simple_http_api.nonce,
            username: username,
            password: password
        })
        .done(function(response) {
            if (response.success) {
                updateLLMProgress('✅ Login successful', 'success');
                displayLLMResults(response.data, 'Login Results');
                $('#llm-chat-test').prop('disabled', false);
            } else {
                updateLLMProgress('❌ Login failed', 'error');
                displayLLMResults(response.data, 'Login Error');
            }
        })
        .fail(function(xhr, status, error) {
            updateLLMProgress('❌ Login failed: ' + error, 'error');
            displayLLMResults({error: error, status: status}, 'Login Error');
        });
    });

    $('#llm-chat-test').on('click', function() {
        var message = $('#chat-message').val().trim();
        
        if (!message) {
            updateLLMProgress('❌ Please enter a message', 'error');
            return;
        }
        
        updateLLMProgress('Sending chat message...', 'running');
        
        $.post(ajaxurl, {
            action: 'llm_chat',
            nonce: simple_http_api.nonce,
            message: message
        })
        .done(function(response) {
            if (response.success) {
                updateLLMProgress('✅ Chat completed', 'success');
                displayLLMResults(response.data, 'Chat Results');
            } else {
                updateLLMProgress('❌ Chat failed', 'error');
                displayLLMResults(response.data, 'Chat Error');
            }
        })
        .fail(function(xhr, status, error) {
            updateLLMProgress('❌ Chat failed: ' + error, 'error');
            displayLLMResults({error: error, status: status}, 'Chat Error');
        });
    });
});
