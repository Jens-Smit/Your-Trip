# Doctrine ORM 3 + PostgreSQL Setup

## Produktiv-DB (PostgreSQL)

```dotenv
DATABASE_URL="postgresql://db_user:db_password@127.0.0.1:5432/your_trip?serverVersion=16&charset=utf8"
```

```bash
composer require doctrine/doctrine-bundle doctrine/orm doctrine/doctrine-migrations-bundle
php bin/console doctrine:schema:update --force     # nur Dev
php bin/console doctrine:migration:diff            # Versionierte Migrationen (empfohlen)
php bin/console doctrine:migration:migrate
```

Projektregeln (Entwicklungsplan 9, umgesetzt):
- Geld in Kleinsteinheiten (`*Minor`) als Integer + Währungscode (EUR)
- Zeiten in Minuten ab Mitternacht (Integer) statt DB-Timestamps → einfach
  test- und zeitzonenunabhängig; absolute Zeitpunkte `DATETIME_IMMUTABLE` (UTC)
- Koordinaten aktuell Float; PostGIS-Migration dokumentiert (siehe unten)

## Test-DB: SQLite, dateibasiert (verifiziert – kritische Falle!)

`KernelBrowser` **rebootet den Kernel zwischen Requests**. Bei
`sqlite:///:memory:` ist jede neue Connection eine leere DB →
`TableNotFoundException` mitten im Request und
`You cannot refresh a user ... does not contain an identifier`.

Lösung: **dateibasierte** SQLite-DB, pro Test neu angelegt:

```php
private function createSchema(): void
{
    $databaseFile = dirname(__DIR__, 2).'/var/test.db';
    if (is_file($databaseFile)) {
        unlink($databaseFile);
    }
    $entityManager = $this->entityManager();
    (new SchemaTool($entityManager))
        ->createSchema($entityManager->getMetadataFactory()->getAllMetadata());
}
```

```dotenv
# .env.test
DATABASE_URL="sqlite:///var/test.db"
```

## Entities (verifizierte Regeln)

- **Nicht `final`** (Doctrine Lazy Ghosts)
- Primärschlüssel: `private ?int $id = null;` mit
  `#[ORM\Id, ORM\GeneratedValue, ORM\Column]` – Zuweisung erfolgt per
  Reflection (PHPStan-False-Positive `property.unusedType` per neon-ignore)
- `#[ORM\Entity(repositoryClass: DestinationRepository::class)]` braucht
  **`use App\Repository\DestinationRepository;`** – sonst löst PHPStan
  `App\Entity\DestinationRepository` (nicht vorhanden) auf
- Repositories: `@extends ServiceEntityRepository<T>` +
  `parent::__construct($registry, T::class)`
- Collections als `@var Collection<int, TripDay>` + `addX/removeX`

## PostGIS-Migration (geplant, siehe ROADMAP)

1. PostGIS-Extension aktivieren (`CREATE EXTENSION postgis;`)
2. Spalten `latitude/longitude` → `geography(Point, 4326)`
3. Räumliche Indizes (`GIST`) und Distanzabfragen per `ST_DWithin`
4. Bis dahin übernimmt `App\Service\Geo\DistanceCalculator` (Haversine)
   die Plausibilitätsprüfungen – getestet gegen bekannte Distanzen.
