<?php
/**
 * LLM API Handler Class
 * Handles all LLM Router API communication
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class SimpleHttpApiLLMHandler {
    
    public function llm_register() {
        // Verify nonce for security
        if (!wp_verify_nonce($_POST['nonce'], 'simple_http_api_nonce')) {
            wp_send_json_error(array(
                'message' => 'Invalid nonce',
                'timestamp' => current_time('mysql')
            ));
        }

        $email = sanitize_email($_POST['email']);
        $username = sanitize_text_field($_POST['username']);
        $password = sanitize_text_field($_POST['password']);

        if (empty($email) || empty($username) || empty($password)) {
            wp_send_json_error(array(
                'message' => 'All fields are required',
                'timestamp' => current_time('mysql')
            ));
        }

        $registration_data = array(
            'email' => $email,
            'username' => $username,
            'password' => $password
        );

        error_log('LLM Registration Request: ' . json_encode($registration_data));

        $response = wp_remote_post('http://localhost:8080/api/v1/register', array(
            'timeout' => 15,
            'headers' => array(
                'Content-Type' => 'application/json'
            ),
            'body' => json_encode($registration_data)
        ));

        if (is_wp_error($response)) {
            error_log('LLM Registration Error: ' . $response->get_error_message());
            wp_send_json_error(array(
                'message' => 'Registration request failed: ' . $response->get_error_message(),
                'timestamp' => current_time('mysql')
            ));
        }

        $response_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);
        $response_data = json_decode($response_body, true);

        error_log('LLM Registration Response Code: ' . $response_code);
        error_log('LLM Registration Response Body: ' . $response_body);

        if ($response_code === 201) {
            // Registration successful, store the token if provided
            if (isset($response_data['token'])) {
                set_transient('simple_http_api_llm_token', $response_data['token'], 5 * MINUTE_IN_SECONDS);
            }
            
            wp_send_json_success(array(
                'message' => 'User registered successfully',
                'response_code' => $response_code,
                'data' => $response_data,
                'timestamp' => current_time('mysql')
            ));
        } else {
            wp_send_json_error(array(
                'message' => 'Registration failed',
                'response_code' => $response_code,
                'error' => isset($response_data['error']) ? $response_data['error'] : 'Unknown error',
                'timestamp' => current_time('mysql')
            ));
        }
    }

    public function llm_health_check() {
        // Verify nonce for security
        if (!wp_verify_nonce($_POST['nonce'], 'simple_http_api_nonce')) {
            wp_die('Security check failed');
        }
        
        error_log('Simple HTTP API: LLM Health Check requested');
        
        // Make GET request to LLM Router health endpoint
        $response = wp_remote_get('http://localhost:8080/health', array(
            'timeout' => 10,
            'headers' => array(
                'Content-Type' => 'application/json'
            )
        ));
        
        if (is_wp_error($response)) {
            $error_message = $response->get_error_message();
            error_log('Simple HTTP API LLM Health Error: ' . $error_message);
            wp_send_json_error(array(
                'message' => 'Health check failed: ' . $error_message,
                'timestamp' => current_time('mysql')
            ));
        }
        
        $response_code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        
        if ($response_code === 200) {
            $health_data = json_decode($body, true);
            error_log('Simple HTTP API LLM Health Success: Server is healthy');
            wp_send_json_success(array(
                'message' => 'LLM Router Server is healthy',
                'response_code' => $response_code,
                'health_data' => $health_data,
                'timestamp' => current_time('mysql')
            ));
        } else {
            error_log('Simple HTTP API LLM Health Error: HTTP ' . $response_code);
            wp_send_json_error(array(
                'message' => 'Health check returned error code: ' . $response_code,
                'response_code' => $response_code,
                'timestamp' => current_time('mysql')
            ));
        }
    }
    
    public function llm_login() {
        // Verify nonce for security
        if (!wp_verify_nonce($_POST['nonce'], 'simple_http_api_nonce')) {
            wp_die('Security check failed');
        }
        
        $username = sanitize_text_field($_POST['username']);
        $password = sanitize_text_field($_POST['password']);
        
        if (empty($username) || empty($password)) {
            wp_send_json_error(array(
                'message' => 'Username and password are required',
                'timestamp' => current_time('mysql')
            ));
        }
        
        error_log('Simple HTTP API: LLM Login requested for user: ' . $username);
        
        // Prepare login data from user inputs
        $login_data = array(
            'username' => $username,
            'password' => $password
        );
        
        // Make POST request to LLM Router login endpoint
        $response = wp_remote_post('http://localhost:8080/api/v1/login', array(
            'timeout' => 15,
            'headers' => array(
                'Content-Type' => 'application/json'
            ),
            'body' => json_encode($login_data)
        ));
        
        if (is_wp_error($response)) {
            $error_message = $response->get_error_message();
            error_log('Simple HTTP API LLM Login Error: ' . $error_message);
            wp_send_json_error(array(
                'message' => 'Login failed: ' . $error_message,
                'timestamp' => current_time('mysql')
            ));
        }
        
        $response_code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        
        if ($response_code === 200) {
            $login_response = json_decode($body, true);
            error_log('Simple HTTP API LLM Login Success: User logged in');
            
            // Store token in transient for later use (5 minutes)
            set_transient('simple_http_api_llm_token', $login_response['token'], 300);
            
            wp_send_json_success(array(
                'message' => 'Login successful',
                'response_code' => $response_code,
                'user_data' => $login_response['user'],
                'token_stored' => true,
                'timestamp' => current_time('mysql')
            ));
        } else {
            $error_response = json_decode($body, true);
            error_log('Simple HTTP API LLM Login Error: HTTP ' . $response_code . ' - ' . ($error_response['message'] ?? 'Unknown error'));
            wp_send_json_error(array(
                'message' => 'Login failed: ' . ($error_response['message'] ?? 'HTTP ' . $response_code),
                'response_code' => $response_code,
                'error_details' => $error_response,
                'timestamp' => current_time('mysql')
            ));
        }
    }
    
    public function llm_chat() {
        // Verify nonce for security
        if (!wp_verify_nonce($_POST['nonce'], 'simple_http_api_nonce')) {
            wp_die('Security check failed');
        }
        
        // Get stored token
        $token = get_transient('simple_http_api_llm_token');
        if (!$token) {
            wp_send_json_error(array(
                'message' => 'No valid token found. Please login first.',
                'timestamp' => current_time('mysql')
            ));
        }
        
        $message = sanitize_textarea_field($_POST['message']);
        
        if (empty($message)) {
            wp_send_json_error(array(
                'message' => 'Message is required',
                'timestamp' => current_time('mysql')
            ));
        }
        
        error_log('Simple HTTP API: LLM Chat requested with message: ' . $message);
        
        // Prepare chat data with user message
        $chat_data = array(
            'model' => 'google/gemma-3-12b-it:free',
            'messages' => array(
                array(
                    'role' => 'user',
                    'content' => $message
                )
            ),
            'max_tokens' => 150,
            'temperature' => 0.7
        );
        
        // Make POST request to LLM Router chat endpoint
        $response = wp_remote_post('http://localhost:8080/api/v1/chat', array(
            'timeout' => 30,
            'headers' => array(
                'Content-Type' => 'application/json',
                'Authorization' => 'Bearer ' . $token
            ),
            'body' => json_encode($chat_data)
        ));
        
        if (is_wp_error($response)) {
            $error_message = $response->get_error_message();
            error_log('Simple HTTP API LLM Chat Error: ' . $error_message);
            wp_send_json_error(array(
                'message' => 'Chat request failed: ' . $error_message,
                'timestamp' => current_time('mysql')
            ));
        }
        
        $response_code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        
        if ($response_code === 200) {
            $chat_response = json_decode($body, true);
            error_log('Simple HTTP API LLM Chat Success: Response received');
            
            wp_send_json_success(array(
                'message' => 'Chat completed successfully',
                'response_code' => $response_code,
                'user_message' => $user_message,
                'assistant_response' => $chat_response['choices'][0]['message']['content'],
                'usage' => $chat_response['usage'],
                'model' => $chat_response['model'],
                'timestamp' => current_time('mysql')
            ));
        } else {
            $error_response = json_decode($body, true);
            error_log('Simple HTTP API LLM Chat Error: HTTP ' . $response_code . ' - ' . ($error_response['message'] ?? 'Unknown error'));
            
            // If token expired, clear it
            if ($response_code === 401) {
                delete_transient('simple_http_api_llm_token');
            }
            
            wp_send_json_error(array(
                'message' => 'Chat failed: ' . ($error_response['message'] ?? 'HTTP ' . $response_code),
                'response_code' => $response_code,
                'error_details' => $error_response,
                'timestamp' => current_time('mysql')
            ));
        }
    }
}
?>
