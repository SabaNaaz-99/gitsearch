<?php
require 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['query'])) {
    $query = trim($_POST['query']);
    $result = processGitHubQuery($query);
    $_SESSION['search_results'] = $result;
    redirect('home.php');
}

function processGitHubQuery($query) {
    // Try formatted syntax first
    if (preg_match('/^(username|organization|repository|search):([^\s]+)(?:\s+(.+))?/i', $query, $matches)) {
        $result = handleFormattedQuery($matches);
        if ($result) return $result;
    }
    
    // Fallback to natural language
    return handleNaturalLanguage($query);
}

function handleFormattedQuery($matches) {
    $type = strtolower($matches[1]);
    $target = $matches[2];
    $subtype = $matches[3] ?? '';

    $endpoints = [
        'username' => [
            'repos' => "/users/$target/repos",
            'followers' => "/users/$target/followers",
            'following' => "/users/$target/following"
        ],
        'organization' => [
            'repos' => "/orgs/$target/repos",
            'members' => "/orgs/$target/members"
        ],
        'repository' => [
            '' => "/repos/$target",
            'languages' => "/repos/$target/languages",
            'issues' => "/repos/$target/issues",
            'stars' => "/repos/$target/stargazers",
            'forks' => "/repos/$target/forks",
            'contributors' => "/repos/$target/contributors"
        ],
        'search' => [
            'repos' => "/search/repositories?q=" . urlencode($target),
            'users' => "/search/users?q=" . urlencode($target)
        ]
    ];

    if (!isset($endpoints[$type])) {
        return formatError('Invalid query type', $query, array_keys($endpoints));
    }

    $subtype = $subtype ?: '';
    $endpoint = $endpoints[$type][$subtype] ?? $endpoints[$type][''] ?? null;

    if (!$endpoint) {
        return formatError('Invalid subtype', $query, array_keys($endpoints[$type]));
    }

    return makeApiCall($endpoint, $query);
}

function handleNaturalLanguage($query) {
    $cleanQuery = preg_replace('/[^\w\s\/-]/', '', strtolower($query));

    // 1. Followers
    if (preg_match('/(?:followers?|who follows)\s+([\w-]+)/', $cleanQuery, $matches)) {
        return makeApiCall("/users/{$matches[1]}/followers", $query);
    }

    // 2. User Repos
    if (preg_match('/(?:repos?|projects)\s+(?:of|for|by)\s+([\w-]+)/', $cleanQuery, $matches)) {
        return makeApiCall("/users/{$matches[1]}/repos", $query);
    }

    // 3. Org Members
    if (preg_match('/(?:members|team|who works at)\s+([\w-]+)/', $cleanQuery, $matches)) {
        return makeApiCall("/orgs/{$matches[1]}/members", $query);
    }

    // 4. Repo Issues
    if (preg_match('/(?:issues|bugs)\s+(?:for|in)\s+([\w-]+\/[\w-]+)/', $cleanQuery, $matches)) {
        return makeApiCall("/repos/{$matches[1]}/issues", $query);
    }

    // 5. Repo Stars
    if (preg_match('/(?:stars?|stargazers)\s+(?:for|of)\s+([\w-]+\/[\w-]+)/', $cleanQuery, $matches)) {
        return makeApiCall("/repos/{$matches[1]}/stargazers", $query);
    }

    // 6. Repo Forks
    if (preg_match('/(?:forks?|forked by)\s+(?:of|for)\s+([\w-]+\/[\w-]+)/', $cleanQuery, $matches)) {
        return makeApiCall("/repos/{$matches[1]}/forks", $query);
    }

    // 7. Search
    if (preg_match('/(?:find|search)\s+(?:repos? about )?(.+)/', $cleanQuery, $matches)) {
        return makeApiCall("/search/repositories?q=".urlencode($matches[1]), $query);
    }

    // 8. Languages (must come last)
    if (preg_match('/([\w-]+\/[\w-]+)\s+(?:languages?|tech|stack)/', $cleanQuery, $matches)) {
        return makeApiCall("/repos/{$matches[1]}/languages", $query);
    }

    return formatError('Could not understand query', $query, [
        "username:torvalds followers",
        "repository:vuejs/core languages",
        "search:machine learning"
    ]);
}

function makeApiCall($endpoint, $query) {
    $token = $_SESSION['user']['token'] ?? null;
    $url = "https://api.github.com$endpoint";
    
    $options = [
        'http' => [
            'method' => 'GET',
            'header' => [
                'User-Agent: GitSearchApp',
                $token ? "Authorization: token $token" : '',
                'Accept: application/vnd.github.v3+json'
            ],
            'ignore_errors' => true
        ]
    ];
    
    $context = stream_context_create($options);
    $response = @file_get_contents($url, false, $context);
    
    if ($response === false) {
        return formatError('Connection failed', $query, [], error_get_last()['message']);
    }

    $status = preg_match('{HTTP\/\S*\s(\d{3})}', $http_response_header[0] ?? '', $match) ? $match[1] : 500;
    
    if ($status !== '200') {
        $details = json_decode($response, true)['message'] ?? 'Unknown error';
        return formatError('API request failed', $query, [], "Status $status: $details");
    }
    
    return [
        'data' => json_decode($response, true),
        'meta' => [
            'query' => $query,
            'endpoint' => $url,
            'timestamp' => time()
        ]
    ];
}

function formatError($error, $query, $suggestions = [], $details = '') {
    return [
        'error' => $error,
        'details' => $details,
        'query' => $query,
        'suggestions' => $suggestions ?: [
            "username:example followers",
            "repository:owner/repo languages",
            "search:query"
        ]
    ];
}
?>