<?php

declare(strict_types=1);

namespace App\Affiliate\Contract;

/**
 * Network adapter facade: exposes the link builder and connection tester of
 * a network integration. Adapters are only implemented for partners whose
 * current official integration method has been verified.
 */
interface AffiliateNetworkAdapterInterface extends AffiliateProviderInterface
{
    public function linkBuilder(): ?AffiliateLinkBuilderInterface;

    public function connectionTester(): ?AffiliateConnectionTesterInterface;
}
