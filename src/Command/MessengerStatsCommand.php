<?php

declare(strict_types=1);

namespace App\Command;

use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * AP-11: minimal queue monitoring for the Doctrine messenger transport.
 * Reports pending messages per queue so operators can watch backlog and
 * failed transport without accessing the database directly.
 */
#[AsCommand(
    name: 'app:messenger:stats',
    description: 'Reports message counts per messenger queue (Doctrine transport).',
)]
final class MessengerStatsCommand extends Command
{
    public function __construct(
        private readonly Connection $connection,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $rows = $this->connection->executeQuery(
                'SELECT queue_name, COUNT(*) AS messages, MIN(available_at) AS oldest_available_at'
                . ' FROM messenger_messages GROUP BY queue_name ORDER BY queue_name',
            )->fetchAllAssociative();
        } catch (\Throwable) {
            $output->writeln('<comment>Kein messenger_messages-Tabelle gefunden (Sync-Transport oder Migration ausstehend).</comment>');

            return Command::SUCCESS;
        }

        if ($rows === []) {
            $output->writeln('Alle Queues sind leer.');

            return Command::SUCCESS;
        }

        foreach ($rows as $row) {
            $queueName = $row['queue_name'] ?? null;
            $messages = $row['messages'] ?? null;
            $oldest = $row['oldest_available_at'] ?? null;
            $output->writeln(sprintf(
                '%s: %d Nachricht(en), aelteste verfuegbar ab %s',
                is_string($queueName) ? $queueName : '?',
                is_int($messages) || (is_string($messages) && ctype_digit($messages)) ? (int) $messages : 0,
                is_string($oldest) ? $oldest : '?',
            ));
        }

        return Command::SUCCESS;
    }
}
