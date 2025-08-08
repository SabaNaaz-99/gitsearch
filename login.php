<?php require 'config.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GitSearch - Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
</head>
<body class="login-page">
    <div class="container d-flex flex-column justify-content-center align-items-center min-vh-100">
        <h1 class="mb-4">GitSearch</h1>
        <p class="mb-4 text-center">Search GitHub repositories with natural language</p>
        
        <a href="https://github.com/login/oauth/authorize?client_id=<?= GITHUB_CLIENT_ID ?>&redirect_uri=<?= urlencode(GITHUB_REDIRECT_URL) ?>&scope=user" 
           class="btn btn-dark btn-lg">
            <i class="bi bi-github"></i> Login with GitHub
        </a>
    </div>
</body>
</html>