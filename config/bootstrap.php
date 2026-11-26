<?php

use Symfony\Component\Dotenv\Dotenv;

if (isset($_SERVER['APP_ENV'])) {
    return;
}

if (!class_exists(Dotenv::class)) {
    return;
}

(new Dotenv())->bootEnv(dirname(__DIR__).'/.env');
