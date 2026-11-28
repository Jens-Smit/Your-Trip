<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RateLimiter\AbstractRequestRateLimiter;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\RateLimiter\LimiterInterface;

/**
 * AP-5: login throttling per username and client IP. Wired into the main
 * firewall via security.yaml (login_throttling.limiter).
 */
final class LoginRateLimiter extends AbstractRequestRateLimiter
{
    public function __construct(
        #[\Symfony\Component\DependencyInjection\Attribute\Autowire(service: 'limiter.login_limiter')]
        private readonly RateLimiterFactory $loginLimiter,
    ) {
    }

    /** @return list<LimiterInterface> */
    protected function getLimiters(Request $request): array
    {
        $username = trim((string) ($request->request->get('_username') ?? ''));

        $limiters = [
            $this->loginLimiter->create('login.ip.' . ($request->getClientIp() ?? 'unknown')),
        ];

        if ($username !== '') {
            $limiters[] = $this->loginLimiter->create('login.username.' . mb_strtolower($username));
        }

        return $limiters;
    }
}
