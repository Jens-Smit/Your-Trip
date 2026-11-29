<?php

declare(strict_types=1);

namespace App\Service\Planning;

use Psr\Cache\CacheItemPoolInterface;

/**
 * AP-3: bounds the cost of AI usage. Guards a daily global token budget
 * (cache-based counter); once the budget is exhausted, generation falls
 * back to the deterministic generator instead of calling the provider.
 * The budget resets with the cache window; no personal data is stored.
 */
final class AiUsageGuard
{
    private const string BUDGET_KEY = 'ai_daily_token_budget';

    public function __construct(
        private readonly CacheItemPoolInterface $pool,
        private readonly int $dailyTokenBudget,
    ) {
    }

    public function allowsAiCall(): bool
    {
        if ($this->dailyTokenBudget <= 0) {
            return true;
        }

        return $this->currentTokens() < $this->dailyTokenBudget;
    }

    public function consume(int $totalTokens): void
    {
        if ($this->dailyTokenBudget <= 0 || $totalTokens <= 0) {
            return;
        }

        $item = $this->pool->getItem(self::BUDGET_KEY);
        $item->set($this->currentTokens() + $totalTokens);
        $item->expiresAfter(86400);
        $this->pool->save($item);
    }

    private function currentTokens(): int
    {
        $item = $this->pool->getItem(self::BUDGET_KEY);
        $value = $item->get();

        return is_int($value) ? $value : 0;
    }
}
