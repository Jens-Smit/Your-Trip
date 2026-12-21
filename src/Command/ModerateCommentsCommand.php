<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\ActivityComment;
use App\Repository\ActivityCommentRepository;
use App\Service\Social\ActivityCommentService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * SR-7: daily safety net for the comment moderation. Pending comments
 * older than 24 hours (failed individual checks, API outages) are
 * re-checked; rejected comments older than 90 days are deleted.
 */
#[AsCommand(
    name: 'app:comments:moderate',
    description: 'Re-checks stale pending comments and prunes old rejected ones.',
)]
final class ModerateCommentsCommand extends Command
{
    private const int STALE_HOURS = 24;
    private const int REJECTED_RETENTION_DAYS = 90;
    private const int DEFAULT_LIMIT = 100;

    public function __construct(
        private readonly ActivityCommentRepository $commentRepository,
        private readonly ActivityCommentService $commentService,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('stale', null, InputOption::VALUE_NONE, 'Only re-check pending comments older than 24 hours and prune rejected ones older than 90 days.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));

        if ($input->getOption('stale')) {
            $staleCutoff = $now->modify(sprintf('-%d hours', self::STALE_HOURS));
            $staleComments = $this->commentRepository->findStalePending($staleCutoff);

            foreach ($staleComments as $comment) {
                $this->commentService->applyModeration($comment, $now);
            }

            $retentionCutoff = $now->modify(sprintf('-%d days', self::REJECTED_RETENTION_DAYS));
            $pruned = 0;
            foreach ($this->commentRepository->findRejectedOlderThan($retentionCutoff) as $comment) {
                $this->commentService->deleteComment($comment);
                ++$pruned;
            }

            $io->success(sprintf('Batch-Moderation: %d offene Kommentare geprüft, %d abgelehnte Kommentare gelöscht.', count($staleComments), $pruned));

            return Command::SUCCESS;
        }

        $pending = $this->commentRepository->findForQueue(ActivityComment::STATUS_PENDING, self::DEFAULT_LIMIT);
        foreach ($pending as $comment) {
            $this->commentService->applyModeration($comment, $now);
        }

        $io->success(sprintf('%d wartende Kommentare geprüft.', count($pending)));

        return Command::SUCCESS;
    }
}
