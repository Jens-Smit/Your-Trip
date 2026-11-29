<?php

declare(strict_types=1);

namespace App\Command;

use App\Repository\AiGenerationUsageRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * AP-7: retention for AI usage accounting. Usage rows contain no personal
 * data beyond counters, but are deleted after the configured retention
 * period to keep the database minimal. Schedule daily (e.g. via cron) with
 * --days=365 (default).
 */
#[AsCommand(
    name: 'app:ai-usage:purge',
    description: 'Deletes AI usage accounting rows older than the retention period.',
)]
final class PurgeAiUsageCommand extends Command
{
    public function __construct(
        private readonly AiGenerationUsageRepository $repository,
        private readonly EntityManagerInterface $entityManager,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('days', null, InputOption::VALUE_REQUIRED, 'Retention period in days.', '365');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $daysOption = $input->getOption('days');
        $days = is_string($daysOption) ? (int) $daysOption : 0;
        if ($days < 1) {
            $output->writeln('<error>--days must be a positive integer.</error>');

            return Command::INVALID;
        }

        $cutoff = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->modify(sprintf('-%d days', $days));
        $deleted = $this->repository->deleteOlderThan($cutoff, $this->entityManager);

        $output->writeln(sprintf('Deleted %d AI usage rows older than %d days.', $deleted, $days));

        return Command::SUCCESS;
    }
}
