<?php
session_start();

// GitHub OAuth Configuration
define('GITHUB_CLIENT_ID', 'Ov23li3fB1AXRaha371e');
define('GITHUB_CLIENT_SECRET', '5b18dc2d1bc463b7469d803b1db4e15b52386d54');
define('GITHUB_REDIRECT_URL', 'http://localhost/gitsearch/login-callback.php');
define('GITHUB_API_URL', 'https://api.github.com');
define('MAX_RESULTS', 30); // For pagination

// Helper functions
function redirect($url) {
    header("Location: $url");
    exit();
}

function isLoggedIn() {
    return isset($_SESSION['user']);
}

function getGitHubAPI($url, $token = null) {
    $options = [
        'http' => [
            'header' => [
                'User-Agent: GitSearchApp',
                $token ? "Authorization: token $token" : ''
            ],
            'method' => 'GET'
        ]
    ];
    
    $context = stream_context_create($options);
    $response = file_get_contents($url, false, $context);
    
    return json_decode($response, true);
}
?>