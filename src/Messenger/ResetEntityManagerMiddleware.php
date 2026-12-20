<?php

declare(strict_types=1);

namespace App\Messenger;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Middleware\MiddlewareInterface;
use Symfony\Component\Messenger\Middleware\StackInterface;

/**
 * Setzt einen nach einer DBAL-Ausnahme geschlossenen EntityManager
 * zurueck, bevor der Worker die naechste Nachricht verarbeitet. Ohne
 * diesen Reset vergiftet eine einzige Constraint-Verletzung alle
 * Folgenachrichten des Workers mit "The EntityManager is closed."
 */
final class ResetEntityManagerMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly ManagerRegistry $registry,
    ) {
    }

    public function handle(Envelope $envelope, StackInterface $stack): Envelope
    {
        try {
            return $stack->next()->handle($envelope, $stack);
        } finally {
            $manager = $this->registry->getManager();

            if ($manager instanceof EntityManagerInterface && !$manager->isOpen()) {
                $this->registry->resetManager();
            }
        }
    }
}
