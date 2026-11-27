<?php

declare(strict_types=1);

namespace App\Tests\Functional;

final class HealthEndpointTest extends FunctionalTestCase
{
    public function testHealthReturnsOk(): void
    {
        $this->client->request('GET', '/health');

        self::assertResponseIsSuccessful();
        self::assertJson((string) $this->client->getResponse()->getContent());
        self::assertSame('{"status":"ok"}', (string) $this->client->getResponse()->getContent());
    }

    public function testReadinessChecksTheDatabase(): void
    {
        $this->client->request('GET', '/health/ready');

        self::assertResponseIsSuccessful();
        $payload = json_decode((string) $this->client->getResponse()->getContent(), true);
        self::assertIsArray($payload);
        self::assertSame('ok', $payload['status'] ?? null);
        $checks = $payload['checks'] ?? [];
        self::assertIsArray($checks);
        self::assertTrue($checks['database'] ?? false);
    }
}
