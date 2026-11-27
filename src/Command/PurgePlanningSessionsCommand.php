<?php

declare(strict_types=1);

namespace App\Command;

use App\Repository\TripPlanningSessionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:planning-sessions:purge',
    description: 'Deletes expired anonymous trip planning sessions and their unsaved trip drafts.',
)]
final class PurgePlanningSessionsCommand extends Command
{
    public function __construct(
        private readonly TripPlanningSessionRepository $sessionRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $sessions = $this->sessionRepository->findExpired($now);

        $purgedTrips = 0;
        foreach ($sessions as $session) {
            $trip = $session->getTrip();
            if ($trip !== null && $trip->getUser() === null) {
                $session->setTrip(null);
                $this->entityManager->remove($trip);
                $purgedTrips++;
            }

            $this->entityManager->remove($session);
        }

        $this->entityManager->flush();

        $output->writeln(sprintf(
            'Purged %d expired planning sessions and %d unsaved trip drafts.',
            count($sessions),
            $purgedTrips,
        ));

        return Command::SUCCESS;
    }
}
