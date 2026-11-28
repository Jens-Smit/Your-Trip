<?php

declare(strict_types=1);

namespace App\Command;

use App\Repository\UserTokenRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Removes expired account tokens (e-mail verification, password reset).
 * Schedule in production, e.g. hourly via cron/systemd timer.
 */
#[AsCommand(name: 'app:user-tokens:purge', description: 'Deletes expired account tokens (verification and password reset).')]
final class PurgeUserTokensCommand extends Command
{
    public function __construct(
        private readonly UserTokenRepository $tokenRepository,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $count = $this->tokenRepository->purgeExpired();
        $output->writeln(sprintf('%d abgelaufene Tokens geloescht.', $count));

        return Command::SUCCESS;
    }
}
