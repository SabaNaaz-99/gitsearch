<?php
require 'config.php';

if (isset($_GET['code'])) {
    $code = $_GET['code'];
    
    // Exchange code for access token
    $url = 'https://github.com/login/oauth/access_token';
    $data = [
        'client_id' => GITHUB_CLIENT_ID,
        'client_secret' => GITHUB_CLIENT_SECRET,
        'code' => $code,
        'redirect_uri' => GITHUB_REDIRECT_URL
    ];
    
    $options = [
        'http' => [
            'header' => "Accept: application/json\r\nContent-type: application/x-www-form-urlencoded\r\n",
            'method' => 'POST',
            'content' => http_build_query($data)
        ]
    ];
    
    $context = stream_context_create($options);
    $result = file_get_contents($url, false, $context);
    $response = json_decode($result, true);
    
    if (isset($response['access_token'])) {
        // Get user info
        $access_token = $response['access_token'];
        $user = getGitHubAPI('https://api.github.com/user', $access_token);
        
        // Store user in session
        $_SESSION['user'] = [
            'id' => $user['id'],
            'name' => $user['name'] ?? $user['login'],
            'username' => $user['login'],
            'avatar' => $user['avatar_url'],
            'token' => $access_token
        ];
        
        redirect('home.php');
    }
}

// If login fails
redirect('login.php');
?>