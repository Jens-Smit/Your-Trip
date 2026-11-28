<?php

declare(strict_types=1);

namespace App\Service\Account;

use App\Entity\Trip;
use App\Entity\User;
use App\Repository\TripRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\UserRepository;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * AP-6: account lifecycle features - email verification, password reset,
 * data export and account deletion. One-time tokens are random 32-byte
 * values; only their SHA-256 hash is stored. Error paths never disclose
 * whether an email address exists.
 */
final class AccountService
{
    private const int VERIFICATION_TOKEN_TTL_MINUTES = 24 * 60;
    private const int RESET_TOKEN_TTL_MINUTES = 60;

    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly TripRepository $tripRepository,
        private readonly MailerInterface $mailer,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly string $senderEmail,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function sendVerificationEmail(User $user): void
    {
        $token = $this->createToken();
        $user->setVerificationToken(self::hash($token), self::now()->modify(sprintf('+%d minutes', self::VERIFICATION_TOKEN_TTL_MINUTES)));
        $this->userRepository->save($user);

        $this->send(
            $user,
            'YourTrip: E-Mail-Adresse bestaetigen',
            sprintf(
                "Hallo,\n\nbitte bestaetige deine E-Mail-Adresse innerhalb von 24 Stunden:\n%s\n\nWenn du kein Konto bei YourTrip erstellt hast, ignoriere diese E-Mail.\n",
                $this->urlGenerator->generate('app_account_verify', ['token' => $token], UrlGeneratorInterface::ABSOLUTE_URL),
            ),
        );
    }

    /**
     * @return bool true when the account is now verified, false for an
     *              unknown, already used or expired token
     */
    public function verifyEmail(string $token): bool
    {
        $user = $this->userRepository->findByVerificationTokenHash(self::hash($token));

        if ($user === null || !$user->isVerificationTokenValid(self::now())) {
            return false;
        }

        $user->markVerified();
        $this->userRepository->save($user);

        return true;
    }

    /**
     * Always behaves identically for known and unknown addresses so the
     * response does not disclose registered accounts.
     */
    public function requestPasswordReset(string $email): void
    {
        $user = $this->userRepository->findByEmail($email);

        if ($user === null) {
            return;
        }

        $token = $this->createToken();
        $user->setPasswordResetToken(self::hash($token), self::now()->modify(sprintf('+%d minutes', self::RESET_TOKEN_TTL_MINUTES)));
        $this->userRepository->save($user);

        $this->send(
            $user,
            'YourTrip: Passwort zuruecksetzen',
            sprintf(
                "Hallo,\n\nmit dem folgenden Link kannst du dein Passwort innerhalb von 60 Minuten zuruecksetzen:\n%s\n\nWenn du diese Anfrage nicht gestellt hast, ignoriere diese E-Mail.\n",
                $this->urlGenerator->generate('app_password_reset', ['token' => $token], UrlGeneratorInterface::ABSOLUTE_URL),
            ),
        );
    }

    public function resetPassword(string $token, string $plainPassword): bool
    {
        $user = $this->userRepository->findByPasswordResetTokenHash(self::hash($token));

        if ($user === null || !$user->isPasswordResetTokenValid(self::now())) {
            return false;
        }

        $user->setPassword($this->passwordHasher->hashPassword($user, $plainPassword));
        $user->clearPasswordResetToken();
        $this->userRepository->save($user);

        return true;
    }

    /** @return array<string, mixed> complete export of all user-held data */
    public function exportUserData(User $user): array
    {
        return [
            'profile' => [
                'email' => $user->getEmail(),
                'roles' => $user->getRoles(),
                'isVerified' => $user->isVerified(),
            ],
            'trips' => array_map(
                static fn (Trip $trip): array => [
                    'title' => $trip->getTitle(),
                    'status' => $trip->getStatus(),
                    'startDate' => $trip->getStartDate()?->format('Y-m-d'),
                    'endDate' => $trip->getEndDate()?->format('Y-m-d'),
                    'adults' => $trip->getAdults(),
                    'children' => $trip->getChildren(),
                    'budgetTotalMinor' => $trip->getBudgetTotalMinor(),
                    'currency' => $trip->getCurrency(),
                    'notes' => $trip->getNotes(),
                    'createdAt' => $trip->getCreatedAt()->format('Y-m-d H:i:s'),
                    'days' => array_values(array_map(
                        static fn ($day): array => [
                            'dayIndex' => $day->getDayIndex(),
                            'date' => $day->getDate()?->format('Y-m-d'),
                            'costMinor' => $day->getCostMinor(),
                            'activities' => array_values(array_map(
                                static fn ($activity): array => [
                                    'title' => $activity->getTitle(),
                                    'description' => $activity->getDescription(),
                                    'startMinutes' => $activity->getStartMinutes(),
                                    'durationMinutes' => $activity->getDurationMinutes(),
                                    'estimatedCostMinor' => $activity->getEstimatedCostMinor(),
                                ],
                                $day->getActivities()->toArray(),
                            )),
                        ],
                        $trip->getDays()->toArray(),
                    )),
                ],
                $this->tripRepository->findBy(['user' => $user]),
            ),
        ];
    }

    /**
     * Removes the account and all dependent trips. Called only after
     * renewed authentication (password check) by the controller.
     */
    public function deleteAccount(User $user): void
    {
        $entityManager = $this->entityManager;

        foreach ($this->tripRepository->findBy(['user' => $user]) as $trip) {
            $entityManager->remove($trip);
        }

        $entityManager->remove($user);
        $entityManager->flush();
    }

    public function isPasswordValid(User $user, string $plainPassword): bool
    {
        return $this->passwordHasher->isPasswordValid($user, $plainPassword);
    }

    private function send(User $user, string $subject, string $text): void
    {
        $email = (new Email())
            ->from($this->senderEmail)
            ->to($user->getEmail())
            ->subject($subject)
            ->text($text);

        $this->mailer->send($email);
    }

    private function createToken(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    }

    private static function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    private static function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }
}
