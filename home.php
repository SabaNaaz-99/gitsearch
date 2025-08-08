<?php 
require 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$user = $_SESSION['user'];
$searchResults = $_SESSION['search_results'] ?? null;
unset($_SESSION['search_results']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GitSearch - Home</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="home.php">GitSearch</a>
            
            <form class="d-flex mx-auto" method="POST" action="search.php">
                <input class="form-control me-2" type="search" name="query" placeholder="Search GitHub..." required>
                <button class="btn btn-outline-light" type="submit">Search</button>
            </form>
            
            <div class="ms-auto d-flex align-items-center">
                <img src="<?= $user['avatar'] ?>" width="40" height="40" class="rounded-circle me-2">
                <span class="text-white me-3"><?= $user['name'] ?></span>
                <a href="logout.php" class="btn btn-outline-light">Logout</a>
            </div>
        </div>
    </nav>
    
    <div class="container mt-5">
        <?php if ($searchResults): ?>
            <div class="card">
                <div class="card-header">
                    <h5>Search Results</h5>
                </div>
                <div class="card-body">
                    <pre><?= json_encode($searchResults, JSON_PRETTY_PRINT) ?></pre>
                </div>
            </div>
        <?php else: ?>
            <div class="text-center">
                <h3>Welcome to GitSearch, <?= $user['name'] ?>!</h3>
                <p class="lead">Enter a natural language query to search GitHub</p>
                <p>Examples:</p>
                <ul class="list-unstyled">
                    <li>"Show me projects of username"</li>
                    <li>"organization:facebook members"</li>
                    <li>"repository:facebook/pyre-check languages"</li>
                </ul>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>