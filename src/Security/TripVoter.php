<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\Trip;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * @extends Voter<string, Trip>
 */
final class TripVoter extends Voter
{
    public const string VIEW = 'TRIP_VIEW';
    public const string EDIT = 'TRIP_EDIT';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return ($attribute === self::VIEW || $attribute === self::EDIT) && $subject instanceof Trip;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();

        if (!$user instanceof User || !$subject instanceof Trip) {
            return false;
        }

        return $subject->isOwnedBy($user);
    }
}
