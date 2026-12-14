<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

/**
 * AP-2: verifies that the current migrations run against a database with
 * the previous release schema (Version20260201120000) and that existing
 * rows survive the upgrade. Runs in the CI PostgreSQL integration job;
 * skipped on SQLite because the migrations use PostgreSQL-specific SQL.
 */
final class MigrationFromPreviousReleaseTest extends FunctionalTestCase
{
    private const string PREVIOUS_RELEASE_VERSION = 'DoctrineMigrations\\Version20260201120000';

    protected function setUp(): void
    {
        parent::setUp();

        if (!$this->isPostgreSQL()) {
            self::markTestSkipped('Migration tests require the CI PostgreSQL database.');
        }
    }

    public function testMigrationsUpgradePreviousReleaseSchemaAndKeepData(): void
    {
        $connection = $this->connection();
        $this->dropPublicSchema($connection);

        $this->runConsoleCommand('doctrine:migrations:migrate', ['version' => self::PREVIOUS_RELEASE_VERSION]);

        // Bestand des vorherigen Releases anlegen (Roh-SQL, wie im alten Release).
        $connection->executeStatement(
            "INSERT INTO destination (slug, name, country, tagline, description, best_season, recommended_stay_days, published)"
            . " VALUES ('lissabon', 'Lissabon', 'Portugal', 'Bestand', 'Bestandsziel', 'Sommer', 3, true)",
        );
        $connection->executeStatement(
            "INSERT INTO \"user\" (email, password, roles) VALUES ('bestand@example.com', 'hash', '[]')",
        );

        $this->runConsoleCommand('doctrine:migrations:migrate', []);

        $destinationName = $connection->fetchOne('SELECT name FROM destination WHERE slug = ?', ['lissabon']);
        self::assertSame('Lissabon', $destinationName, 'Bestandsdaten muessen die Migration ueberstehen.');

        $userEmail = $connection->fetchOne('SELECT email FROM "user" WHERE email = ?', ['bestand@example.com']);
        self::assertSame('bestand@example.com', $userEmail);

        $bestandUserVerified = $connection->fetchOne('SELECT is_verified FROM "user" WHERE email = ?', ['bestand@example.com']);
        self::assertFalse((bool) $bestandUserVerified, 'Neue Spalten muessen sichere Defaults fuer Bestandsdaten haben.');

        $columns = $connection->createSchemaManager()->listTableColumns('trip_planning_session');
        self::assertArrayHasKey('used_ai', $columns, 'Neue Spalten des aktuellen Releases muessen vorhanden sein.');
        self::assertTrue($columns['used_ai']->getNotnull(), 'used_ai muss NOT NULL mit Default sein.');

        // PB-2: Premium-Billing-Schema muss nach der Bestandsmigration vorhanden sein.
        $schemaManager = $connection->createSchemaManager();
        self::assertArrayHasKey('mollie_customer_id', $schemaManager->listTableColumns('"user"'), 'Mollie-Kundenreferenz am Nutzer fehlt.');
        self::assertArrayHasKey('key', $schemaManager->listTableColumns('plan'), 'Plantabelle fehlt.');
        self::assertArrayHasKey('mollie_subscription_id', $schemaManager->listTableColumns('subscription'), 'Subscriptiontabelle fehlt.');
        self::assertArrayHasKey('payment_id', $schemaManager->listTableColumns('invoice'), 'Belegtabelle fehlt.');

        // Aufräumen, damit nachfolgende Tests ihr Schema neu aufbauen koennen.
        $this->dropPublicSchema($connection);
    }

    /** @param array<string, mixed> $arguments */
    private function runConsoleCommand(string $command, array $arguments): void
    {
        $kernel = self::$kernel;
        \assert($kernel instanceof \Symfony\Component\HttpKernel\KernelInterface);
        $application = new Application($kernel);
        $application->setAutoExit(false);

        $input = new ArrayInput(array_merge(
            ['command' => $command, '--no-interaction' => true, '--allow-no-migration' => true],
            $arguments,
        ));
        $exitCode = $application->run($input, $output = new BufferedOutput());

        self::assertSame(0, $exitCode, sprintf('Command %s failed: %s', $command, $output->fetch()));
    }

    private function connection(): Connection
    {
        return $this->entityManager()->getConnection();
    }

    private function isPostgreSQL(): bool
    {
        return $this->connection()->getDatabasePlatform() instanceof \Doctrine\DBAL\Platforms\PostgreSQLPlatform;
    }

    private function dropPublicSchema(Connection $connection): void
    {
        $connection->executeStatement('DROP SCHEMA public CASCADE');
        $connection->executeStatement('CREATE SCHEMA public');
    }
}
