<?php

declare(strict_types=1);

namespace App\Affiliate\Travelpayouts;

use App\Affiliate\Contract\AffiliateConnectionTesterInterface;
use App\Affiliate\PartnerCredentials;
use App\Affiliate\ValueObject\ConnectionTestResult;
use App\Exception\AffiliateApiException;

/**
 * Connection test against the official Travelpayouts links API. It converts
 * the root URL of the first allowed target host once; this only uses the
 * documented endpoint and never sends secrets anywhere else.
 */
final class TravelpayoutsConnectionTester implements AffiliateConnectionTesterInterface
{
    public function __construct(
        private readonly TravelpayoutsApiClient $apiClient,
    ) {
    }

    public function test(PartnerCredentials $credentials): ConnectionTestResult
    {
        $probeUrl = $credentials->setting('test_url');

        if ($probeUrl === null) {
            return ConnectionTestResult::unavailable();
        }

        try {
            $this->apiClient->createLink($credentials, $probeUrl, null);
        } catch (AffiliateApiException $e) {
            return ConnectionTestResult::fromThrowable($e);
        }

        return new ConnectionTestResult(true, 'Travelpayouts-Verbindung erfolgreich getestet.');
    }
}
