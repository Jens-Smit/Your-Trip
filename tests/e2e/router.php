<?php

/**
 * Router for PHP's built-in web server (E2E runs): static files are served
 * directly, everything else is handled by the Symfony front controller.
 */

declare(strict_types=1);

$uri = $_SERVER['REQUEST_URI'] ?? '/';
$rawPath = is_string($uri) ? parse_url($uri, PHP_URL_PATH) : null;
$path = is_string($rawPath) ? $rawPath : '/';
$file = __DIR__ . '/../../public' . $path;

if ($path !== '/' && is_file($file)) {
    return false;
}

require __DIR__ . '/../../public/index.php';
