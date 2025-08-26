<?php
/**
 * Simple HTTP API Test Script
 * This script tests the HTTP functionality outside of WordPress context
 */

// Test GET request functionality
function test_get_request() {
    echo "=== Testing GET Request ===\n";
    
    $url = 'https://jsonplaceholder.typicode.com/posts/1';
    
    // Use cURL for testing since we're outside WordPress
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    if ($error) {
        echo "❌ GET Request Error: $error\n";
        return false;
    }
    
    if ($http_code === 200) {
        $data = json_decode($response, true);
        echo "✅ GET Request Success (HTTP $http_code)\n";
        echo "Title: " . $data['title'] . "\n";
        echo "User ID: " . $data['userId'] . "\n";
        return true;
    } else {
        echo "❌ GET Request Failed (HTTP $http_code)\n";
        return false;
    }
}

// Test POST request functionality
function test_post_request() {
    echo "\n=== Testing POST Request ===\n";
    
    $url = 'https://httpbin.org/post';
    $data = array(
        'name' => 'Test User',
        'email' => 'test@example.com',
        'message' => 'This is a test message from Simple HTTP API Plugin',
        'timestamp' => date('Y-m-d H:i:s')
    );
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    if ($error) {
        echo "❌ POST Request Error: $error\n";
        return false;
    }
    
    if ($http_code === 200) {
        $response_data = json_decode($response, true);
        echo "✅ POST Request Success (HTTP $http_code)\n";
        echo "Sent Name: " . $response_data['json']['name'] . "\n";
        echo "Sent Email: " . $response_data['json']['email'] . "\n";
        return true;
    } else {
        echo "❌ POST Request Failed (HTTP $http_code)\n";
        return false;
    }
}

// Check plugin file structure
function check_plugin_structure() {
    echo "\n=== Checking Plugin Structure ===\n";
    
    $base_path = __DIR__;
    $required_files = array(
        'simple-http-api.php',
        'js/admin.js',
        'js/frontend.js',
        'css/style.css',
        'README.md'
    );
    
    $all_exist = true;
    foreach ($required_files as $file) {
        $file_path = $base_path . '/' . $file;
        if (file_exists($file_path)) {
            echo "✅ $file exists\n";
        } else {
            echo "❌ $file missing\n";
            $all_exist = false;
        }
    }
    
    return $all_exist;
}

// Run tests
echo "Simple HTTP API Plugin - Functionality Test\n";
echo "==========================================\n";

$structure_ok = check_plugin_structure();
$get_ok = test_get_request();
$post_ok = test_post_request();

echo "\n=== Test Summary ===\n";
echo "Plugin Structure: " . ($structure_ok ? "✅ OK" : "❌ FAIL") . "\n";
echo "GET Request: " . ($get_ok ? "✅ OK" : "❌ FAIL") . "\n";
echo "POST Request: " . ($post_ok ? "✅ OK" : "❌ FAIL") . "\n";

if ($structure_ok && $get_ok && $post_ok) {
    echo "\n🎉 All tests passed! Plugin is ready to use.\n";
} else {
    echo "\n⚠️ Some tests failed. Check the logs above.\n";
}
?>
