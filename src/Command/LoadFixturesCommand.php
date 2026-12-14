<?php

declare(strict_types=1);

namespace App\Command;

use App\Service\Fixtures\FixtureLoader;
use App\Service\Fixtures\PremiumPlanFixtures;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * AP-10: documented, idempotent import path for reproducible destination
 * and place fixtures (development, E2E, fresh environments):
 * `php bin/console app:fixtures:load [datei.json]`
 * PB-2: laedt zusaetzlich idempotent die Premium-Plaene.
 */
#[AsCommand(
    name: 'app:fixtures:load',
    description: 'Loads a reproducible destination fixture (idempotent upsert by slug).',
)]
final class LoadFixturesCommand extends Command
{
    public function __construct(
        private readonly FixtureLoader $fixtureLoader,
        private readonly PremiumPlanFixtures $premiumPlanFixtures,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('file', InputArgument::IS_ARRAY, 'Fixture-Datei(en) unter fixtures/ (Standard: alle).', ['destinations/luebeck.json']);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        /** @var list<string> $files */
        $files = $input->getArgument('file');
        $files = $files === [] ? ['destinations/luebeck.json'] : $files;

        $plans = $this->premiumPlanFixtures->ensurePlans();
        $output->writeln(sprintf('Premium-Plaene: %d neu, %d vorhanden.', $plans['created'], $plans['updated']));

        foreach ($files as $file) {
            try {
                $counts = $this->fixtureLoader->loadFile($file);
            } catch (\InvalidArgumentException $exception) {
                $output->writeln(sprintf('<error>%s</error>', $exception->getMessage()));

                return Command::FAILURE;
            }

            $output->writeln(sprintf(
                '%s: %d neu, %d aktualisiert; Places: %d neu, %d aktualisiert.',
                $file,
                $counts['created'],
                $counts['updated'],
                $counts['placesCreated'],
                $counts['placesUpdated'],
            ));
        }

        return Command::SUCCESS;
    }
}
