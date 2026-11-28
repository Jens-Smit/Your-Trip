<?php

declare(strict_types=1);

namespace App\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Verifies the deployment environment before a release is exposed publicly.
 * Fails (exit code 1) when a production-critical configuration is missing or
 * unsafe. Run in the target environment: bin/console app:deployment:check
 */
#[AsCommand(name: 'app:deployment:check', description: 'Checks production-critical environment configuration.')]
final class DeploymentCheckCommand extends Command
{
    private function envString(string $name, string $default = ''): string
    {
        $value = getenv($name);

        if ($value === false || $value === '') {
            $value = $_ENV[$name] ?? $default;
        }

        return is_string($value) ? $value : $default;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $environment = $this->envString('APP_ENV');
        $debug = filter_var($this->envString('APP_DEBUG', '1'), \FILTER_VALIDATE_BOOL);

        $checks = [];
        $checks[] = ['APP_ENV ist prod', $environment === 'prod', 'APP_ENV='.$environment];
        $checks[] = ['APP_DEBUG ist aus', $debug === false, 'APP_DEBUG='.var_export($debug, true)];

        $secret = $this->envString('APP_SECRET');
        $secretOk = $secret !== '' && !in_array($secret, ['changeme_in_production', 'yourtrip', 'changeme_test'], true) && strlen($secret) >= 32;
        $checks[] = ['APP_SECRET gesetzt und sicher (>= 32 Zeichen, keine Defaults)', $secretOk, strlen($secret).' Zeichen'];

        $databaseUrl = $this->envString('DATABASE_URL');
        $checks[] = ['DATABASE_URL gesetzt', $databaseUrl !== '' && str_starts_with($databaseUrl, 'postgresql://'), substr($databaseUrl, 0, 13).'…'];

        $messengerDsn = $this->envString('MESSENGER_TRANSPORT_DSN');
        $checks[] = ['Messenger-Transport produktionsfaehig (kein sync://)', $messengerDsn !== '' && !str_starts_with($messengerDsn, 'sync://'), $messengerDsn];

        $encryptionKey = $this->envString('AFFILIATE_ENCRYPTION_KEY');
        $decoded = base64_decode($encryptionKey, true);
        $keyOk = $decoded !== false && strlen($decoded) === 32 && !in_array($encryptionKey, ['ZGV2LW9ubHktYWZmaWxpYXRlLWVuY3J5cHRpb24wMA==', 'dGVzdC1vbmx5LWFmZmlsaWF0ZS1lbmNyeXB0aW9uMDA='], true);
        $checks[] = ['AFFILIATE_ENCRYPTION_KEY ist Base64 von 32 Bytes und nicht der Dev/Test-Wert', $keyOk, strlen($encryptionKey).' Zeichen'];

        $mailerDsn = $this->envString('MAILER_DSN');
        $checks[] = ['MAILER_DSN produktiv gesetzt (Konto-E-Mails)', $mailerDsn !== '' && !str_starts_with($mailerDsn, 'null://'), substr($mailerDsn, 0, 6).'…'];

        $defaultUri = $this->envString('DEFAULT_URI');
        $checks[] = ['DEFAULT_URI ist https', str_starts_with($defaultUri, 'https://'), $defaultUri];

        $operatorEmail = $this->envString('OPERATOR_EMAIL');
        $checks[] = ['OPERATOR_EMAIL gesetzt (nicht example.com)', $operatorEmail !== '' && !str_contains($operatorEmail, 'example.com'), $operatorEmail];

        $failed = false;
        foreach ($checks as [$label, $ok, $info]) {
            $output->writeln(sprintf('%s %s (%s)', $ok ? '[OK]' : '[FAIL]', $label, $info));

            if (!$ok) {
                $failed = true;
            }
        }

        if ($failed) {
            $output->writeln('<error>Deployment-Check fehlgeschlagen: Produktivstart blockiert.</error>');

            return Command::FAILURE;
        }

        $output->writeln('<info>Deployment-Check erfolgreich.</info>');

        return Command::SUCCESS;
    }
}
