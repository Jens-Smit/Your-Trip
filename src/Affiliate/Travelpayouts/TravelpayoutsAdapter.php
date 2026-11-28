<?php

declare(strict_types=1);

namespace App\Affiliate\Travelpayouts;

use App\Affiliate\Contract\AffiliateConnectionTesterInterface;
use App\Affiliate\Contract\AffiliateLinkBuilderInterface;
use App\Affiliate\Contract\AffiliateNetworkAdapterInterface;
final class TravelpayoutsAdapter implements AffiliateNetworkAdapterInterface
{
    public function __construct(
        private readonly TravelpayoutsLinkBuilder $linkBuilder,
        private readonly TravelpayoutsConnectionTester $connectionTester,
    ) {
    }

    public function key(): string
    {
        return 'travelpayouts';
    }

    public function label(): string
    {
        return 'Travelpayouts';
    }

    public function linkBuilder(): AffiliateLinkBuilderInterface
    {
        return $this->linkBuilder;
    }

    public function connectionTester(): AffiliateConnectionTesterInterface
    {
        return $this->connectionTester;
    }
}
