<?php
$uri = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/');

if (str_contains($uri, "\0") || preg_match('#(?:^|/)\.\.(?:/|$)#', $uri)) {
    http_response_code(400);
    exit('Bad request');
}

$isModule = str_starts_with($uri, '/frontend/client/')
    || str_starts_with($uri, '/freelancer/');

$base = $isModule ? __DIR__ : __DIR__ . '/public';
$baseReal = realpath($base);

$relative = ltrim($uri, '/');
if ($relative === '') {
    $relative = 'index.php';
}

$target = realpath($base . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative));

if ($target === false || !str_starts_with($target, $baseReal . DIRECTORY_SEPARATOR) || !is_file($target)) {
    http_response_code(404);
    exit('Page not found');
}

if (strtolower(pathinfo($target, PATHINFO_EXTENSION)) === 'php') {
    $_SERVER['SCRIPT_FILENAME'] = $target;
    $_SERVER['SCRIPT_NAME'] = $uri;
    $_SERVER['PHP_SELF'] = $uri;
    chdir(dirname($target));
    require $target;
    return true;
}

$mime = mime_content_type($target) ?: 'application/octet-stream';
header('Content-Type: ' . $mime);
readfile($target);
return true;
