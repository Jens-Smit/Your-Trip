<?php

declare(strict_types=1);

namespace App\Command;

use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * AP-1: deployment readiness check (audit P0.1). Verifies that the
 * production environment is configured completely and securely before a
 * release is exposed. Fails with a controlled non-zero exit code and a
 * clear list of problems; never prints secret values.
 */
#[AsCommand(
    name: 'app:deployment:check',
    description: 'Checks production configuration (APP_ENV, APP_DEBUG, secrets, transports) for release readiness.',
)]
final class DeploymentCheckCommand extends Command
{
    private const string AFFILIATE_ENCRYPTION_KEY_PATTERN = '~^[A-Za-z0-9+/]{43}=$~';

    public function __construct(
        private readonly Connection $connection,
        private readonly string $environment,
        private readonly bool $debug,
        private readonly string $appSecret,
        private readonly string $databaseUrl,
        private readonly string $messengerTransportDsn,
        private readonly string $affiliateEncryptionKey,
        private readonly string $sentryDsn,
        private readonly string $mistralApiKey,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('skip-database', null, InputOption::VALUE_NONE, 'Skip the database connectivity probe (useful before the DB is provisioned).');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $problems = [];

        $io->title('YourTrip Deployment-Check');

        $problems = [...$problems, ...$this->checkEnvironment(), ...$this->checkSecrets()];

        if (true === $input->getOption('skip-database')) {
            $io->note('Datenbank-Verbindung wurde uebersprungen (--skip-database).');
        } else {
            $problems = [...$problems, ...$this->checkDatabase($io)];
        }

        if ($problems !== []) {
            $io->error('Deployment-Check fehlgeschlagen. Das Deployment darf nicht als bereit betrachtet werden.');

            foreach ($problems as $problem) {
                $io->writeln(' - ' . $problem);
            }

            return self::FAILURE;
        }

        $io->success('Deployment-Check erfolgreich: alle Pflicht-Einstellungen sind vorhanden und sicher.');

        return self::SUCCESS;
    }

    /** @return list<string> */
    private function checkEnvironment(): array
    {
        $problems = [];

        if ($this->environment !== 'prod') {
            $problems[] = sprintf('APP_ENV muss "prod" sein, ist aber "%s".', $this->environment);
        }

        if ($this->debug) {
            $problems[] = 'APP_DEBUG muss 0 sein (Debug-Modus ist aktiv).';
        }

        if ($this->databaseUrl === '') {
            $problems[] = 'DATABASE_URL fehlt.';
        }

        if ($this->messengerTransportDsn === '' || $this->messengerTransportDsn === 'sync://') {
            $problems[] = 'MESSENGER_TRANSPORT_DSN fehlt oder ist der development-Wert "sync://".';
        }

        return $problems;
    }

    /** @return list<string> */
    private function checkSecrets(): array
    {
        $problems = [];

        if (\strlen($this->appSecret) < 32) {
            $problems[] = 'APP_SECRET fehlt oder ist zu kurz (mindestens 32 Zeichen).';
        }

        if (preg_match(self::AFFILIATE_ENCRYPTION_KEY_PATTERN, $this->affiliateEncryptionKey) !== 1) {
            $problems[] = 'AFFILIATE_ENCRYPTION_KEY fehlt oder ist kein gueltiger Base64-Schluessel (32 Bytes).';
        }

        if (preg_match('~^https://~i', $this->sentryDsn) !== 1) {
            $problems[] = 'SENTRY_DSN fehlt (GlitchTip-Fehlertracking ist Pflicht in Produktion).';
        }

        if (preg_match('~^\S{16,}$~', $this->mistralApiKey) !== 1) {
            $problems[] = 'MISTRAL_API_KEY fehlt: Die Reiseplanung ist ohne KI nicht moeglich (KI-Pflicht).';
        }

        return $problems;
    }

    /** @return list<string> */
    private function checkDatabase(SymfonyStyle $io): array
    {
        try {
            $this->connection->executeQuery('SELECT 1');
        } catch (\Throwable) {
            $io->note('Datenbank nicht erreichbar. Das Deployment wartet kontrolliert; Readiness bleibt 503.');

            return ['Datenbank nicht erreichbar (SELECT 1 fehlgeschlagen).'];
        }

        return [];
    }
}
