<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\AiGenerationUsage;
use App\Repository\AiGenerationUsageRepository;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * AP-7: retention job for AI usage accounting (repeatable and verifiable).
 */
final class PurgeAiUsageTest extends FunctionalTestCase
{
    public function testPurgeDeletesOnlyRowsBeyondRetention(): void
    {
        $repository = self::getContainer()->get(AiGenerationUsageRepository::class);
        \assert($repository instanceof AiGenerationUsageRepository);

        $old = new AiGenerationUsage(AiGenerationUsage::PURPOSE_TRIP_PLANNER, true, 'mistral', AiGenerationUsage::STATUS_SUCCESS);
        $oldReflection = new \ReflectionProperty(AiGenerationUsage::class, 'createdAt');
        $oldReflection->setValue($old, new \DateTimeImmutable('-400 days', new \DateTimeZone('UTC')));
        $repository->save($old);

        $recent = new AiGenerationUsage(AiGenerationUsage::PURPOSE_TRIP_PLANNER, true, 'mistral', AiGenerationUsage::STATUS_SUCCESS);
        $repository->save($recent);

        $kernel = static::createKernel();
        $kernel->boot();
        $application = new Application($kernel);
        $command = $application->find('app:ai-usage:purge');
        $tester = new CommandTester($command);
        $tester->execute([]);

        $this->entityManager()->clear();

        self::assertSame(0, $tester->getStatusCode());
        self::assertNull($repository->find($old->getId()));
        self::assertNotNull($repository->find($recent->getId()));
    }

    public function testInvalidRetentionArgumentFails(): void
    {
        $kernel = static::createKernel();
        $kernel->boot();
        $application = new Application($kernel);
        $command = $application->find('app:ai-usage:purge');
        $tester = new CommandTester($command);
        $tester->execute(['--days' => '0']);

        self::assertNotSame(0, $tester->getStatusCode());
    }
}
