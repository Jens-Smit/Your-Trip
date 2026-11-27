<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController as SymfonyAbstractController;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

abstract class AbstractController extends SymfonyAbstractController
{
    protected function assertCsrfTokenValid(string $tokenId, ?string $providedToken): void
    {
        if ($providedToken === null || $providedToken === '' || !$this->isCsrfTokenValid($tokenId, $providedToken)) {
            throw new AccessDeniedHttpException('Ungueltiger CSRF-Token.');
        }
    }
}
