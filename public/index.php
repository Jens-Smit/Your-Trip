<?php

use App\Kernel;

require_once dirname(__DIR__).'/vendor/autoload_runtime.php';

return function (array $context): void {
    $kernel = new Kernel($context['APP_ENV'] ?? 'dev', (bool) ($context['APP_DEBUG'] ?? true));
    $kernel->boot();
    $request = $kernel->getContainer()->get('request_stack')->getCurrentRequest();
    if ($request === null) {
        throw new RuntimeException('Request not available.');
    }
    $response = $kernel->handle($request);
    $response->send();
    $kernel->terminate($request, $response);
};
