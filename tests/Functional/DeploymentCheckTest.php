<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Command\DeploymentCheckCommand;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * AP-1: deployment readiness check fails with a controlled exit code on
 * misconfiguration and never prints secret values.
 */
final class DeploymentCheckTest extends FunctionalTestCase
{
    public function testCheckFailsControlledOnTestEnvironment(): void
    {
        $command = self::getContainer()->get(DeploymentCheckCommand::class);
        \assert($command instanceof DeploymentCheckCommand);

        $tester = new CommandTester($command);
        $tester->execute(['--skip-database' => true]);

        self::assertSame(1, $tester->getStatusCode());
        $output = $tester->getDisplay();
        self::assertStringContainsString('Deployment-Check fehlgeschlagen', $output);
        self::assertStringContainsString('APP_ENV', $output);
        self::assertStringContainsString('APP_DEBUG', $output);
        self::assertStringContainsString('APP_SECRET', $output);
        self::assertStringContainsString('MESSENGER_TRANSPORT_DSN', $output);
        self::assertStringContainsString('SENTRY_DSN', $output);
        self::assertStringContainsString('MISTRAL_API_KEY', $output, 'KI-Pflicht: ohne Key ist kein Release-GO.');
        self::assertStringNotContainsStringIgnoringCase('superSicheresPasswort', $output);
    }
}
