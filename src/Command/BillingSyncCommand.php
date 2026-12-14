<?php

declare(strict_types=1);

namespace App\Command;

use App\Service\Billing\MollieService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * PB-8: taegliche Abgleich der Premium-Abos mit Mollie (Sicherheitsnetz
 * fuer verpasste Webhooks, gleiche Ablaufplanung wie
 * app:planning-sessions:purge, siehe docs/MONITORING.md).
 */
#[AsCommand(
    name: 'app:billing:sync',
    description: 'Synchronisiert Premium-Abos mit Mollie (Status, Kuendigungen).',
)]
final class BillingSyncCommand extends Command
{
    public function __construct(
        private readonly MollieService $mollieService,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $result = $this->mollieService->sync();

        $output->writeln(sprintf(
            'Billing sync: %d Abos geprueft, %d Kuendigungen uebernommen.',
            $result['checked'],
            $result['canceled'],
        ));

        return Command::SUCCESS;
    }
}
