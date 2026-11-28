<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Affiliate\PartnerStatus;
use App\Entity\AffiliatePartner;
use App\Exception\InvalidPartnerStatusTransitionException;
use App\Affiliate\Contract\AffiliateAuditLoggerInterface;
use App\Tests\Support\AuditLogSpy;
use PHPUnit\Framework\TestCase;

final class PartnerStatusTest extends TestCase
{
    public function testFullHappyPathLifecycleIsAllowed(): void
    {
        $current = PartnerStatus::NotStarted;

        $path = [
            PartnerStatus::RegistrationStarted,
            PartnerStatus::PendingApproval,
            PartnerStatus::Approved,
            PartnerStatus::CredentialsMissing,
            PartnerStatus::Configured,
            PartnerStatus::Testing,
        ];

        foreach ($path as $target) {
            self::assertTrue($current->canTransitionTo($target), $current->value.' -> '.$target->value);
            $current = $target;
        }
    }

    public function testActiveIsOnlyReachableFromTestingOrPaused(): void
    {
        foreach (PartnerStatus::cases() as $status) {
            $allowed = in_array($status, [PartnerStatus::Testing, PartnerStatus::Paused], true);

            self::assertSame($allowed, $status->canTransitionTo(PartnerStatus::Active), $status->value);
        }
    }

    public function testActivationRequiresConfirmedTestLink(): void
    {
        $partner = new AffiliatePartner('Travelpayouts', ['aviasales.com']);
        $partner->setStatus(PartnerStatus::Testing);
        $partner->setLinkMode(AffiliatePartner::LINK_MODE_DEEPLINK_API);
        $partner->setCredentialsConfigured(true);
        $partner->setTestAffiliateUrl('https://tp.example/c/abc');
        $partner->setTestGeneratedAt(new \DateTimeImmutable());

        $service = new \App\Affiliate\PartnerStatusService($this->auditRepository());

        $this->expectException(InvalidPartnerStatusTransitionException::class);

        $service->transition($partner, PartnerStatus::Active, null);
    }

    public function testActivationSucceedsWithConfirmedTestLink(): void
    {
        $partner = new AffiliatePartner('Travelpayouts', ['aviasales.com']);
        $partner->setStatus(PartnerStatus::Testing);
        $partner->setCredentialsConfigured(true);
        $partner->setTestAffiliateUrl('https://tp.example/c/abc');
        $partner->setTestGeneratedAt(new \DateTimeImmutable());
        $partner->setTestConfirmedAt(new \DateTimeImmutable());

        $service = new \App\Affiliate\PartnerStatusService($this->auditRepository());
        $service->transition($partner, PartnerStatus::Active, null);

        self::assertSame(PartnerStatus::Active, $partner->getStatus());
        self::assertNotNull($partner->getActivatedAt());
        self::assertTrue($partner->getStatus()->isOperational());
    }

    public function testInvalidTransitionIsRejected(): void
    {
        $partner = new AffiliatePartner('Neu', ['partner.example']);
        $partner->setStatus(PartnerStatus::NotStarted);

        $service = new \App\Affiliate\PartnerStatusService($this->auditRepository());

        $this->expectException(InvalidPartnerStatusTransitionException::class);

        $service->transition($partner, PartnerStatus::Active, null);
    }

    private function auditRepository(): AffiliateAuditLoggerInterface
    {
        return AuditLogSpy::create();
    }
}
