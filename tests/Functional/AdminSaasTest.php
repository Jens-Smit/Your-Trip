<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Invoice;
use App\Entity\Plan;
use App\Entity\Subscription;
use App\Entity\User;
use App\Repository\PlanRepository;

final class AdminSaasTest extends FunctionalTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->ensurePlans();
    }

    public function testAnonymousUserIsRedirectedToLogin(): void
    {
        $this->client->request('GET', '/admin/saas/users');

        self::assertResponseRedirects('/login');
    }

    public function testNonAdminUserIsDeniedOnAllSaasPages(): void
    {
        $this->loginUser($this->createUser('user@example.com'));

        foreach (['/admin/saas/users', '/admin/saas/subscriptions', '/admin/saas/invoices', '/admin/saas/plans'] as $path) {
            $this->client->request('GET', $path);
            self::assertResponseStatusCodeSame(403, $path);
        }
    }

    public function testAdminSeesUsersWithSubscriptionState(): void
    {
        $this->createActiveSubscriber('premium@example.com');
        $this->loginUser($this->createAdmin('admin@example.com'));

        $crawler = $this->client->request('GET', '/admin/saas/users');

        self::assertResponseIsSuccessful();
        $html = $crawler->html();
        self::assertStringContainsString('premium@example.com', $html);
        self::assertStringContainsString('Premium monatlich', $html);
        self::assertStringContainsString('active', $html);
    }

    public function testAdminCanSearchUsers(): void
    {
        $this->createActiveSubscriber('findme@example.com');
        $this->createUser('other@example.com');
        $this->loginUser($this->createAdmin('admin@example.com'));

        $crawler = $this->client->request('GET', '/admin/saas/users', ['q' => 'findme']);

        self::assertResponseIsSuccessful();
        $html = $crawler->html();
        self::assertStringContainsString('findme@example.com', $html);
        self::assertStringNotContainsString('other@example.com', $html);
    }

    public function testAdminSeesSubscriptionRunTimes(): void
    {
        $this->createActiveSubscriber('abo@example.com');
        $this->loginUser($this->createAdmin('admin@example.com'));

        $crawler = $this->client->request('GET', '/admin/saas/subscriptions');

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Nächste Abrechnung', $crawler->html());
        self::assertStringContainsString('abo@example.com', $crawler->html());
    }

    public function testAdminCanFilterSubscriptionsByStatus(): void
    {
        $this->createActiveSubscriber('active-abo@example.com');
        $this->loginUser($this->createAdmin('admin@example.com'));

        $crawler = $this->client->request('GET', '/admin/saas/subscriptions', ['status' => Subscription::STATUS_ACTIVE]);

        self::assertResponseIsSuccessful();
        $html = $crawler->html();
        self::assertStringContainsString('active-abo@example.com', $html);
    }

    public function testInvalidSubscriptionStatusIsRejected(): void
    {
        $this->loginUser($this->createAdmin('admin@example.com'));

        $this->client->request('GET', '/admin/saas/subscriptions', ['status' => 'nope']);

        self::assertResponseStatusCodeSame(400);
    }

    public function testAdminSeesInvoicesWithPeriod(): void
    {
        $subscriber = $this->createActiveSubscriber('invoice@example.com');
        $this->createInvoice($subscriber['subscription']);
        $this->loginUser($this->createAdmin('admin@example.com'));

        $crawler = $this->client->request('GET', '/admin/saas/invoices');

        self::assertResponseIsSuccessful();
        $html = $crawler->html();
        self::assertStringContainsString('YT-', $html);
        self::assertStringContainsString('Leistungszeitraum', $html);
    }

    public function testAdminSeesPlans(): void
    {
        $this->loginUser($this->createAdmin('admin@example.com'));

        $crawler = $this->client->request('GET', '/admin/saas/plans');

        self::assertResponseIsSuccessful();
        $html = $crawler->html();
        self::assertStringContainsString('monthly', $html);
        self::assertStringContainsString('annual', $html);
        self::assertStringContainsString('PREMIUM_PRICE_*_CENTS', $html);
    }

    /**
     * @return array{user: User, subscription: Subscription}
     */
    private function createActiveSubscriber(string $email): array
    {
        $user = $this->createUser($email);
        $planRepository = self::getContainer()->get(PlanRepository::class);
        \assert($planRepository instanceof PlanRepository);
        $plan = $planRepository->findByKey(Plan::KEY_MONTHLY);
        \assert($plan !== null);

        $subscription = new Subscription($user, $plan);
        $subscription->markActive();
        $subscription->setCurrentPeriodStart(new \DateTimeImmutable('now', new \DateTimeZone('UTC')));
        $subscription->setNextBillingDate(new \DateTimeImmutable('+1 month', new \DateTimeZone('UTC')));

        $entityManager = $this->entityManager();
        $entityManager->persist($subscription);
        $entityManager->flush();

        return ['user' => $user, 'subscription' => $subscription];
    }

    private function createInvoice(Subscription $subscription): void
    {
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $invoice = new Invoice(
            $subscription,
            'YT-' . $now->format('Y') . '-0001',
            399,
            'tr_test_payment',
            $now,
            $now,
            $now->modify('+1 month'),
        );

        $entityManager = $this->entityManager();
        $entityManager->persist($invoice);
        $entityManager->flush();
    }

    private function ensurePlans(): void
    {
        $repository = self::getContainer()->get(PlanRepository::class);
        \assert($repository instanceof PlanRepository);

        foreach ([
            [Plan::KEY_MONTHLY, 'Premium monatlich', 399, 1, 1],
            [Plan::KEY_ANNUAL, 'Premium jaehrlich', 3499, 12, 2],
        ] as [$key, $name, $price, $interval, $sort]) {
            if ($repository->findByKey($key) === null) {
                $repository->save(new Plan($key, $name, $price, $interval, $sort));
            }
        }
    }

    private function createAdmin(string $email): User
    {
        $admin = $this->createUser($email);
        $admin->setRoles(['ROLE_ADMIN']);
        $this->entityManager()->flush();

        return $admin;
    }
}
