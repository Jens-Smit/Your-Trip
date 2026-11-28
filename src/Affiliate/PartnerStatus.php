<?php

declare(strict_types=1);

namespace App\Affiliate;

/**
 * Lifecycle of an affiliate partner integration.
 *
 * A partner only reaches `active` after the operator confirmed approval by the
 * partner network, the credentials are configured and a test link was
 * generated and validated. YourTrip never marks a partner as approved by
 * itself; approval is always entered or confirmed by the operator.
 */
enum PartnerStatus: string
{
    case NotStarted = 'not_started';
    case RegistrationStarted = 'registration_started';
    case PendingApproval = 'pending_approval';
    case Approved = 'approved';
    case CredentialsMissing = 'credentials_missing';
    case Configured = 'configured';
    case Testing = 'testing';
    case Active = 'active';
    case Paused = 'paused';
    case Rejected = 'rejected';
    case Error = 'error';

    /**
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::NotStarted => [self::RegistrationStarted],
            self::RegistrationStarted => [self::PendingApproval, self::Rejected, self::NotStarted],
            self::PendingApproval => [self::Approved, self::Rejected, self::Error],
            self::Approved => [self::CredentialsMissing, self::Rejected],
            self::CredentialsMissing => [self::Configured, self::Approved],
            self::Configured => [self::Testing, self::CredentialsMissing],
            self::Testing => [self::Active, self::CredentialsMissing, self::Error],
            self::Active => [self::Paused, self::Error],
            self::Paused => [self::Active, self::Testing, self::Error],
            self::Rejected => [self::NotStarted],
            self::Error => [self::CredentialsMissing, self::Testing, self::Paused, self::Rejected],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    /**
     * Statuses in which offers of the partner may be advertised publicly.
     */
    public function isOperational(): bool
    {
        return $this === self::Active;
    }
}
