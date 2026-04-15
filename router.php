<?php
/**
 * PHP Built-in Server Router for E Record System
 */

define('BASEPATH', __DIR__);

$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$root = BASEPATH;

// Serve static files directly
if ($uri !== '/' && file_exists($root . $uri) && !is_dir($root . $uri)) {
    return false; // Let built-in server handle static files
}

// Route to PHP files
$file = $root . $uri;

// Map directory requests to index.php
if (is_dir($file)) {
    $file = rtrim($file, '/') . '/index.php';
}

// Try adding .php extension
if (!file_exists($file)) {
    $file_php = $root . rtrim($uri, '/') . '.php';
    if (file_exists($file_php)) {
        $file = $file_php;
    }
}

// Default to index.php for root
if ($uri === '/' || !file_exists($file)) {
    if (!file_exists($file)) {
        $file = $root . '/index.php';
    }
}

if (file_exists($file) && substr($file, -4) === '.php') {
    require $file;
    return true;
}

return false;
