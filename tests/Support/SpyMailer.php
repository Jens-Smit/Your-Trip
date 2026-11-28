<?php

declare(strict_types=1);

namespace App\Tests\Support;

use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\RawMessage;

final class SpyMailer implements MailerInterface
{
    /** @var list<Email> */
    public array $sentEmails = [];

    public function send(RawMessage $message, ?Envelope $envelope = null): void
    {
        \assert($message instanceof Email);
        $this->sentEmails[] = $message;
    }

    public function lastEmail(): ?Email
    {
        return $this->sentEmails[count($this->sentEmails) - 1] ?? null;
    }

    /** @return list<string> */
    public function textBodies(): array
    {
        return array_map(static fn (Email $email): string => (string) $email->getTextBody(), $this->sentEmails);
    }
}
