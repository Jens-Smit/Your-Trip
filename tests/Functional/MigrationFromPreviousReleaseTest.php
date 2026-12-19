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
        $connection->executeStatement(
            "INSERT INTO trip (title, status, adults, children, currency, created_at)"
            . " VALUES ('Bestandsreise', 'draft', 2, 0, 'EUR', '2026-01-01 00:00:00')",
        );
        $connection->executeStatement(
            "INSERT INTO trip_day (trip_id, day_index) VALUES ((SELECT id FROM trip LIMIT 1), 1)",
        );
        $connection->executeStatement(
            'INSERT INTO trip_activity (day_id, title, start_minutes, duration_minutes)'
            . " VALUES ((SELECT id FROM trip_day LIMIT 1), 'Bestandsaktivitaet', 540, 60)",
        );

        $this->runConsoleCommand('doctrine:migrations:migrate', []);

        $destinationName = $connection->fetchOne('SELECT name FROM destination WHERE slug = ?', ['lissabon']);
        self::assertSame('Lissabon', $destinationName, 'Bestandsdaten müssen die Migration ueberstehen.');

        $userEmail = $connection->fetchOne('SELECT email FROM "user" WHERE email = ?', ['bestand@example.com']);
        self::assertSame('bestand@example.com', $userEmail);

        $bestandUserVerified = $connection->fetchOne('SELECT is_verified FROM "user" WHERE email = ?', ['bestand@example.com']);
        self::assertFalse((bool) $bestandUserVerified, 'Neue Spalten müssen sichere Defaults für Bestandsdaten haben.');

        $columns = $connection->createSchemaManager()->listTableColumns('trip_planning_session');
        self::assertArrayHasKey('used_ai', $columns, 'Neue Spalten des aktuellen Releases müssen vorhanden sein.');
        self::assertTrue($columns['used_ai']->getNotnull(), 'used_ai muss NOT NULL mit Default sein.');

        // PB-2: Premium-Billing-Schema muss nach der Bestandsmigration vorhanden sein.
        $schemaManager = $connection->createSchemaManager();
        self::assertArrayHasKey('mollie_customer_id', $schemaManager->listTableColumns('"user"'), 'Mollie-Kundenreferenz am Nutzer fehlt.');
        self::assertArrayHasKey('key', $schemaManager->listTableColumns('plan'), 'Plantabelle fehlt.');
        self::assertArrayHasKey('mollie_subscription_id', $schemaManager->listTableColumns('subscription'), 'Subscriptiontabelle fehlt.');
        self::assertArrayHasKey('payment_id', $schemaManager->listTableColumns('invoice'), 'Belegtabelle fehlt.');

        // RI-1: kind-Spalte und Unterkunfts-Tabelle muessen nach der Bestandsmigration vorhanden sein.
        $activityColumns = $connection->createSchemaManager()->listTableColumns('trip_activity');
        self::assertArrayHasKey('kind', $activityColumns, 'trip_activity.kind fehlt nach der Migration.');
        self::assertTrue($activityColumns['kind']->getNotnull(), 'kind muss NOT NULL mit Default sein.');
        $bestandKind = $connection->fetchOne('SELECT kind FROM trip_activity WHERE title = ?', ['Bestandsaktivitaet']);
        self::assertSame('activity', $bestandKind, 'Bestandsaktivitaeten muessen auf activity gesetzt werden.');
        self::assertArrayHasKey('check_in_day_index', $schemaManager->listTableColumns('trip_lodging'), 'Unterkunftstabelle fehlt.');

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
