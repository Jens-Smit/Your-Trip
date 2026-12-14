<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * PB-2: Premium-Billing-Datenmodell. Plan (monthly, annual), Subscription
 * (ein Abo je Nutzer, Restlaufzeit bei canceled), Invoice (fortlaufende
 * Belege, paymentId eindeutig für Webhook-Idempotenz) und die
 * Mollie-Kundenreferenz am Nutzer (Datenminimierung: nur die ID).
 */
final class Version20260601120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Premium-Billing: Plan-, Subscription- und Invoice-Tabellen, Mollie-Kundenreferenz am Nutzer.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE plan (id SERIAL PRIMARY KEY, key VARCHAR(20) NOT NULL, name VARCHAR(100) NOT NULL, price_cents INT NOT NULL, interval_months INT NOT NULL, active BOOLEAN NOT NULL, sort_order INT NOT NULL)');
        $this->addSql('CREATE UNIQUE INDEX plan_key_unique ON plan (key)');

        $this->addSql('CREATE TABLE subscription (id SERIAL PRIMARY KEY, user_id INT NOT NULL, plan_id INT NOT NULL, status VARCHAR(20) NOT NULL, mollie_customer_id VARCHAR(40) DEFAULT NULL, mollie_mandate_id VARCHAR(40) DEFAULT NULL, mollie_subscription_id VARCHAR(40) DEFAULT NULL, current_period_start TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, next_billing_date TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, cancelled_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL)');
        $this->addSql('CREATE UNIQUE INDEX subscription_user_unique ON subscription (user_id)');
        $this->addSql('CREATE INDEX subscription_mollie_customer_idx ON subscription (mollie_customer_id)');
        $this->addSql('ALTER TABLE subscription ADD CONSTRAINT FK_subscription_user FOREIGN KEY (user_id) REFERENCES "user" (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE subscription ADD CONSTRAINT FK_subscription_plan FOREIGN KEY (plan_id) REFERENCES plan (id) NOT DEFERRABLE INITIALLY IMMEDIATE');

        $this->addSql('CREATE TABLE invoice (id SERIAL PRIMARY KEY, subscription_id INT NOT NULL, number VARCHAR(30) NOT NULL, amount_cents INT NOT NULL, payment_id VARCHAR(40) NOT NULL, issued_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, period_start TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, period_end TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL)');
        $this->addSql('CREATE UNIQUE INDEX invoice_number_unique ON invoice (number)');
        $this->addSql('CREATE UNIQUE INDEX invoice_payment_id_unique ON invoice (payment_id)');
        $this->addSql('ALTER TABLE invoice ADD CONSTRAINT FK_invoice_subscription FOREIGN KEY (subscription_id) REFERENCES subscription (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');

        $this->addSql('ALTER TABLE "user" ADD mollie_customer_id VARCHAR(40) DEFAULT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_8D93D649CA7D3B8 ON "user" (mollie_customer_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE invoice');
        $this->addSql('DROP TABLE subscription');
        $this->addSql('DROP TABLE plan');
        $this->addSql('ALTER TABLE "user" DROP mollie_customer_id');
    }
}
