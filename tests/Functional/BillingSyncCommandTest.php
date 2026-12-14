<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Billing\MollieClientMock;
use App\Entity\Plan;
use App\Entity\Subscription;
use App\Entity\User;
use App\Repository\SubscriptionRepository;
use Symfony\Bundle\FrameworkBundle\Console\Application;

/**
 * PB-8: app:billing:sync als taegliches Sicherheitsnetz - gleicht den
 * Subscription-Status mit Mollie ab (hier: Mock) und uebernimmt Kuendigungen.
 */
final class BillingSyncCommandTest extends FunctionalTestCase
{
    public function testSyncReportsCheckedSubscriptionsAndKeepsActive(): void
    {
        MollieClientMock::reset();
        $user = $this->createUser('sync-active@example.com');
        $subscription = $this->persistSubscription($user, 'ignored');

        $output = $this->runSync();

        self::assertStringContainsString('1 Abos geprueft', $output);
        self::assertStringContainsString('0 Kuendigungen', $output);
        self::assertSame(Subscription::STATUS_ACTIVE, $this->repository()->find($subscription->getId())?->getStatus());
    }

    public function testSyncTakesOverCancellationFromMollie(): void
    {
        MollieClientMock::reset();
        $user = $this->createUser('sync-canceled@example.com');
        $subscription = $this->persistSubscription($user, 'ignored');

        $client = self::getContainer()->get(MollieClientMock::class);
        \assert($client instanceof MollieClientMock);
        \assert($subscription->getMollieSubscriptionId() !== null);
        $client->cancelSubscription((string) $subscription->getMollieCustomerId(), $subscription->getMollieSubscriptionId());

        $output = $this->runSync();

        self::assertStringContainsString('1 Kuendigungen', $output);
        self::assertSame(Subscription::STATUS_CANCELED, $this->repository()->find($subscription->getId())?->getStatus());
    }

    private function persistSubscription(User $user, string $mollieSubscriptionId): Subscription
    {
        $entityManager = $this->entityManager();
        $plan = new Plan(Plan::KEY_MONTHLY, 'Premium monatlich', 399, 1, 1);
        $entityManager->persist($plan);

        $client = self::getContainer()->get(\App\Billing\MollieClientMock::class);
        \assert($client instanceof \App\Billing\MollieClientMock);
        $subscriptionId = $client->createSubscription(
            'cst_mock_sync',
            'mdt_mock_sync',
            399,
            1,
            'YourTrip Premium',
            'https://example.org/hook',
        );

        $subscription = new Subscription($user, $plan);
        $subscription->markActive();
        $subscription->setMollieCustomerId('cst_mock_sync');
        $subscription->setMollieSubscriptionId($subscriptionId);
        $subscription->setNextBillingDate(new \DateTimeImmutable('+1 month', new \DateTimeZone('UTC')));
        $entityManager->persist($subscription);
        $entityManager->flush();

        return $subscription;
    }

    private function runSync(): string
    {
        $kernel = static::createKernel();
        $kernel->boot();
        $application = new Application($kernel);
        $command = $application->find('app:billing:sync');
        $tester = new \Symfony\Component\Console\Tester\CommandTester($command);
        $tester->execute([]);

        $this->entityManager()->clear();

        return $tester->getDisplay();
    }

    private function repository(): SubscriptionRepository
    {
        $repository = self::getContainer()->get(SubscriptionRepository::class);
        \assert($repository instanceof SubscriptionRepository);

        return $repository;
    }
}
