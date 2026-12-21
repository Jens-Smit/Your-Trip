<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\Destination;
use App\Repository\ActivityRepository;
use App\Repository\DestinationRepository;
use App\Service\Ranking\RankingService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * SR-2/SR-4: one-off or scheduled recomputation of the denormalised
 * ranking columns (infoScore, rankScore) for all activities and
 * destinations. Used for the initial backfill after the migration and
 * after bulk enrichment runs.
 */
#[AsCommand(
    name: 'app:ranking:recompute',
    description: 'Recomputes infoScore and rankScore for activities and destinations.',
)]
final class RecomputeRankingCommand extends Command
{
    public function __construct(
        private readonly DestinationRepository $destinationRepository,
        private readonly ActivityRepository $activityRepository,
        private readonly RankingService $rankingService,
        private readonly EntityManagerInterface $entityManager,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('limit', 'l', InputOption::VALUE_REQUIRED, 'Maximum number of destinations per run', '0');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));

        $limitOption = $input->getOption('limit');
        $limit = is_string($limitOption) && ctype_digit($limitOption) ? (int) $limitOption : 0;

        $queryBuilder = $this->entityManager->createQueryBuilder()
            ->select('d.id')
            ->from(Destination::class, 'd')
            ->orderBy('d.id', 'ASC');
        if ($limit > 0) {
            $queryBuilder->setMaxResults($limit);
        }

        $rows = $queryBuilder->getQuery()->getSingleColumnResult();

        /** @var list<int> $destinationIds */
        $destinationIds = [];
        foreach ($rows as $row) {
            \assert(is_int($row) || is_string($row));
            $destinationIds[] = (int) $row;
        }

        $activityCount = 0;
        foreach ($destinationIds as $destinationId) {
            /** @var Destination|null $destination */
            $destination = $this->destinationRepository->find($destinationId);
            if ($destination === null) {
                continue;
            }

            $this->rankingService->recomputeDestination($destination, $now);

            foreach ($this->activityRepository->findByDestinationOrderedByName($destination) as $activity) {
                $this->rankingService->recomputeActivity($activity, $now);
                ++$activityCount;
            }

            $this->entityManager->flush();
            $this->entityManager->clear();
        }

        $io->success(sprintf('Ranking aktualisiert: %d Destinationen, %d Aktivitäten.', count($destinationIds), $activityCount));

        return Command::SUCCESS;
    }
}
