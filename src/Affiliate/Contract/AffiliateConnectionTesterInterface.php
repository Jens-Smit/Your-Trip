<?php

declare(strict_types=1);

namespace App\Affiliate\Contract;

use App\Affiliate\PartnerCredentials;
use App\Affiliate\ValueObject\ConnectionTestResult;

/**
 * Tests whether the stored partner configuration works against the partner's
 * official API. Results must never contain secret values.
 */
interface AffiliateConnectionTesterInterface
{
    public function test(PartnerCredentials $credentials): ConnectionTestResult;
}
