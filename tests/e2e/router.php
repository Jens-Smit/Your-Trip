<?php

/**
 * Router for PHP's built-in web server (E2E runs): static files are served
 * directly, everything else is handled by the Symfony front controller.
 */

declare(strict_types=1);

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$file = __DIR__ . '/../../public' . $path;

if (is_string($path) && $path !== '/' && is_file($file)) {
    return false;
}

require __DIR__ . '/../../public/index.php';
