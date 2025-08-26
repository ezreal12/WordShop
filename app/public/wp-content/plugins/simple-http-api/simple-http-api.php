<?php
/**
 * Plugin Name: Simple HTTP API
 * Plugin URI: https://example.com/simple-http-api
 * Description: A simple WordPress plugin that demonstrates HTTP API communication with external services.
 * Version: 1.0.0
 * Author: WordShop2 Developer
 * License: GPL v2 or later
 * Text Domain: simple-http-api
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('SIMPLE_HTTP_API_VERSION', '1.0.0');
define('SIMPLE_HTTP_API_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('SIMPLE_HTTP_API_PLUGIN_URL', plugin_dir_url(__FILE__));

// Include required files
require_once SIMPLE_HTTP_API_PLUGIN_DIR . 'includes/class-llm-api-handler.php';

class SimpleHttpApiPlugin {
    
    private $llm_handler;
    
    public function __construct() {
        $this->llm_handler = new SimpleHttpApiLLMHandler();
        
        add_action('init', array($this, 'init'));
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('wp_ajax_fetch_api_data', array($this, 'fetch_api_data'));
        add_action('wp_ajax_send_api_data', array($this, 'send_api_data'));
        add_action('wp_ajax_llm_health_check', array($this->llm_handler, 'llm_health_check'));
        add_action('wp_ajax_llm_register', array($this->llm_handler, 'llm_register'));
        add_action('wp_ajax_llm_login', array($this->llm_handler, 'llm_login'));
        add_action('wp_ajax_llm_chat', array($this->llm_handler, 'llm_chat'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('admin_enqueue_scripts', array($this, 'admin_enqueue_scripts'));
        add_shortcode('simple_http_api', array($this, 'shortcode_display'));
    }
    
    public function init() {
        // Plugin initialization
        load_plugin_textdomain('simple-http-api', false, dirname(plugin_basename(__FILE__)) . '/languages');
    }
    
    public function add_admin_menu() {
        add_options_page(
            'Simple HTTP API Settings',
            'HTTP API',
            'manage_options',
            'simple-http-api',
            array($this, 'admin_page')
        );
    }
    
    public function enqueue_scripts() {
        wp_enqueue_script('jquery');
        wp_enqueue_script(
            'simple-http-api-frontend',
            SIMPLE_HTTP_API_PLUGIN_URL . 'js/frontend.js',
            array('jquery'),
            SIMPLE_HTTP_API_VERSION,
            true
        );
        wp_enqueue_style(
            'simple-http-api-style',
            SIMPLE_HTTP_API_PLUGIN_URL . 'css/style.css',
            array(),
            SIMPLE_HTTP_API_VERSION
        );
        wp_localize_script('simple-http-api-frontend', 'simple_http_api', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('simple_http_api_nonce')
        ));
    }
    
    public function admin_enqueue_scripts($hook) {
        if ($hook !== 'settings_page_simple-http-api') {
            return;
        }
        
        wp_enqueue_script('jquery');
        wp_enqueue_script(
            'simple-http-api-admin',
            SIMPLE_HTTP_API_PLUGIN_URL . 'js/admin.js',
            array('jquery'),
            SIMPLE_HTTP_API_VERSION,
            true
        );
        wp_localize_script('simple-http-api-admin', 'simple_http_api', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('simple_http_api_nonce')
        ));
    }
    
    public function admin_page() {
        ?>
        <div class="wrap">
            <h1>Simple HTTP API Settings</h1>
            <div class="card">
                <h2>Fetch Data from External API</h2>
                <p>This demonstrates GET requests to external APIs.</p>
                <button id="fetch-data" class="button button-primary">Fetch Sample Data</button>
                <div id="api-response" style="margin-top: 20px;"></div>
            </div>
            
            <div class="card" style="margin-top: 20px;">
                <h2>LLM Router API Integration Test</h2>
                <p>Test integration with LLM Router Server (localhost:8080)</p>
                <div id="llm-test-container">
                    
                    <!-- Step 1: Health Check -->
                    <div class="llm-step">
                        <h3>Step 1: Health Check</h3>
                        <button id="llm-health-check" class="button button-secondary">Check Server Health</button>
                    </div>
                    
                    <!-- Step 2: Registration -->
                    <div class="llm-step" style="margin-top: 20px;">
                        <h3>Step 2: User Registration</h3>
                        <table class="form-table">
                            <tr>
                                <th scope="row"><label for="reg-email">Email</label></th>
                                <td><input type="email" id="reg-email" class="regular-text" placeholder="user@example.com" /></td>
                            </tr>
                            <tr>
                                <th scope="row"><label for="reg-username">Username</label></th>
                                <td><input type="text" id="reg-username" class="regular-text" placeholder="testuser" /></td>
                            </tr>
                            <tr>
                                <th scope="row"><label for="reg-password">Password</label></th>
                                <td><input type="password" id="reg-password" class="regular-text" placeholder="password123" /></td>
                            </tr>
                        </table>
                        <button id="llm-register" class="button button-secondary" disabled>Register User</button>
                    </div>
                    
                    <!-- Step 3: Login -->
                    <div class="llm-step" style="margin-top: 20px;">
                        <h3>Step 3: User Login</h3>
                        <table class="form-table">
                            <tr>
                                <th scope="row"><label for="login-username">Username</label></th>
                                <td><input type="text" id="login-username" class="regular-text" placeholder="testuser" /></td>
                            </tr>
                            <tr>
                                <th scope="row"><label for="login-password">Password</label></th>
                                <td><input type="password" id="login-password" class="regular-text" placeholder="password123" /></td>
                            </tr>
                        </table>
                        <button id="llm-login-test" class="button button-secondary" disabled>Login</button>
                    </div>
                    
                    <!-- Step 4: Chat -->
                    <div class="llm-step" style="margin-top: 20px;">
                        <h3>Step 4: Chat Test</h3>
                        <table class="form-table">
                            <tr>
                                <th scope="row"><label for="chat-message">Message</label></th>
                                <td>
                                    <textarea id="chat-message" rows="3" cols="50" placeholder="Hello, how are you?"></textarea>
                                    <p class="description">Enter your message to send to the AI assistant</p>
                                </td>
                            </tr>
                        </table>
                        <button id="llm-chat-test" class="button button-primary" disabled>Send Chat Message</button>
                    </div>
                    
                    <div id="llm-progress" style="margin: 20px 0;"></div>
                    <div id="llm-results" style="margin-top: 20px;"></div>
                </div>
            </div>
            
            <div class="card" style="margin-top: 20px;">
                <h2>Send Data to External API</h2>
                <p>This demonstrates POST requests to external APIs.</p>
                <form id="send-data-form">
                    <table class="form-table">
                        <tr>
                            <th scope="row"><label for="test-name">Name</label></th>
                            <td><input type="text" id="test-name" name="test-name" class="regular-text" /></td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="test-email">Email</label></th>
                            <td><input type="email" id="test-email" name="test-email" class="regular-text" /></td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="test-message">Message</label></th>
                            <td><textarea id="test-message" name="test-message" rows="4" cols="50"></textarea></td>
                        </tr>
                    </table>
                    <button type="submit" class="button button-primary">Send Test Data</button>
                </form>
                <div id="post-response" style="margin-top: 20px;"></div>
            </div>
        </div>
        <?php
    }
    
    public function fetch_api_data() {
        // Verify nonce for security
        if (!wp_verify_nonce($_POST['nonce'], 'simple_http_api_nonce')) {
            wp_die('Security check failed');
        }
        
        // Make GET request to a public API (JSONPlaceholder for testing)
        $response = wp_remote_get('https://jsonplaceholder.typicode.com/posts/1', array(
            'timeout' => 15,
            'headers' => array(
                'Content-Type' => 'application/json'
            )
        ));
        
        if (is_wp_error($response)) {
            $error_message = $response->get_error_message();
            error_log('Simple HTTP API Error: ' . $error_message);
            wp_send_json_error('API request failed: ' . $error_message);
        }
        
        $response_code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        
        if ($response_code === 200) {
            $data = json_decode($body, true);
            error_log('Simple HTTP API Success: Fetched data from external API');
            wp_send_json_success(array(
                'data' => $data,
                'response_code' => $response_code,
                'timestamp' => current_time('mysql')
            ));
        } else {
            error_log('Simple HTTP API Error: HTTP ' . $response_code);
            wp_send_json_error('API returned error code: ' . $response_code);
        }
    }
    
    public function send_api_data() {
        // Verify nonce for security
        if (!wp_verify_nonce($_POST['nonce'], 'simple_http_api_nonce')) {
            wp_die('Security check failed');
        }
        
        // Sanitize input data
        $name = sanitize_text_field($_POST['name']);
        $email = sanitize_email($_POST['email']);
        $message = sanitize_textarea_field($_POST['message']);
        
        // Prepare data for POST request
        $post_data = array(
            'name' => $name,
            'email' => $email,
            'message' => $message,
            'timestamp' => current_time('mysql')
        );
        
        // Make POST request to a test API endpoint
        $response = wp_remote_post('https://httpbin.org/post', array(
            'timeout' => 15,
            'headers' => array(
                'Content-Type' => 'application/json'
            ),
            'body' => json_encode($post_data)
        ));
        
        if (is_wp_error($response)) {
            $error_message = $response->get_error_message();
            error_log('Simple HTTP API Post Error: ' . $error_message);
            wp_send_json_error('API request failed: ' . $error_message);
        }
        
        $response_code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        
        if ($response_code === 200) {
            $response_data = json_decode($body, true);
            error_log('Simple HTTP API Post Success: Data sent to external API');
            wp_send_json_success(array(
                'message' => 'Data sent successfully',
                'response_code' => $response_code,
                'sent_data' => $post_data,
                'api_response' => $response_data,
                'timestamp' => current_time('mysql')
            ));
        } else {
            error_log('Simple HTTP API Post Error: HTTP ' . $response_code);
            wp_send_json_error('API returned error code: ' . $response_code);
        }
    }
    
    
    public function shortcode_display($atts) {
        $atts = shortcode_atts(array(
            'show_form' => 'true'
        ), $atts);
        
        ob_start();
        ?>
        <div class="simple-http-api-widget">
            <h3>HTTP API Demo</h3>
            <button id="frontend-fetch-data" class="button">Fetch Sample Data</button>
            <div id="frontend-response" style="margin-top: 10px; padding: 10px; border: 1px solid #ddd; display: none;"></div>
            
            <?php if ($atts['show_form'] === 'true'): ?>
            <div style="margin-top: 20px;">
                <h4>Send Data</h4>
                <form id="frontend-send-form">
                    <p>
                        <label>Name: <input type="text" name="name" required /></label>
                    </p>
                    <p>
                        <label>Email: <input type="email" name="email" required /></label>
                    </p>
                    <p>
                        <label>Message: <textarea name="message" required></textarea></label>
                    </p>
                    <p>
                        <button type="submit" class="button">Send Data</button>
                    </p>
                </form>
            </div>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }
}

// Initialize the plugin
new SimpleHttpApiPlugin();

// Plugin activation hook
register_activation_hook(__FILE__, 'simple_http_api_activate');
function simple_http_api_activate() {
    // Add plugin activation logic here if needed
    error_log('Simple HTTP API Plugin activated');
}

// Plugin deactivation hook
register_deactivation_hook(__FILE__, 'simple_http_api_deactivate');
function simple_http_api_deactivate() {
    // Add plugin deactivation logic here if needed
    error_log('Simple HTTP API Plugin deactivated');
}
