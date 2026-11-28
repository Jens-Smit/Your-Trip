<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\User;
use App\Entity\UserToken;
use App\Repository\UserTokenRepository;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Issues single-use tokens for e-mail verification and password reset and
 * sends the corresponding e-mails. E-mail delivery is fire-and-forget: a
 * transport failure must not break the request, but it is logged.
 */
final class UserTokenService
{
    public function __construct(
        private readonly UserTokenRepository $tokenRepository,
        private readonly MailerInterface $mailer,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly \Psr\Log\LoggerInterface $logger,
        private readonly string $operatorEmail,
    ) {
    }

    public function issueEmailVerification(User $user): void
    {
        $this->issue(
            $user,
            UserToken::PURPOSE_EMAIL_VERIFY,
            'app_verify_email',
            'YourTrip: E-Mail bestaetigen',
            "Bitte bestaetige deine E-Mail-Adresse innerhalb von 60 Minuten:\n\n%s\n\nFalls du dich nicht registriert hast, ignoriere diese Nachricht.",
        );
    }

    public function issuePasswordReset(User $user): void
    {
        $this->issue(
            $user,
            UserToken::PURPOSE_PASSWORD_RESET,
            'app_reset_password',
            'YourTrip: Passwort zuruecksetzen',
            "Mit dem folgenden Link kannst du dein Passwort innerhalb von 60 Minuten zuruecksetzen (einmalig gueltig):\n\n%s\n\nFalls du das nicht angefordert hast, ignoriere diese Nachricht; dein Passwort bleibt unveraendert.",
        );
    }

    private function issue(User $user, string $purpose, string $route, string $subject, string $bodyTemplate): void
    {
        $selector = bin2hex(random_bytes(16));
        $token = bin2hex(random_bytes(32));

        $this->tokenRepository->invalidateAllFor($user, $purpose);
        $this->tokenRepository->save(new UserToken($user, $purpose, $selector, hash('sha256', $token)));

        $url = $this->urlGenerator->generate($route, ['selector' => $selector, 'token' => $token], UrlGeneratorInterface::ABSOLUTE_URL);

        $email = (new Email())
            ->from(new Address($this->operatorEmail, 'YourTrip'))
            ->to($user->getEmail())
            ->subject($subject)
            ->text(sprintf($bodyTemplate, $url));

        try {
            $this->mailer->send($email);
        } catch (\Throwable $exception) {
            $this->logger->error('Could not send account e-mail.', ['purpose' => $purpose, 'exception' => $exception->getMessage()]);
        }
    }
}
