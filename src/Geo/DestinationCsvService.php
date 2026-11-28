<?php

declare(strict_types=1);

namespace App\Geo;

use App\Entity\DataSource;
use App\Entity\Destination;
use App\Repository\DataSourceRepository;
use App\Repository\DestinationRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Optional CSV import/export for destinations. CSV is never a requirement
 * for using the platform; it is an operator convenience. Imported records
 * are marked with a manual override so automated imports do not overwrite
 * them.
 */
final class DestinationCsvService
{
    private const string HEADER = 'slug,name,country,latitude,longitude,tagline,description,best_season,recommended_stay_days';

    public function __construct(
        private readonly DestinationRepository $destinationRepository,
        private readonly DataSourceRepository $dataSourceRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * @param list<Destination> $destinations
     */
    public function export(array $destinations): string
    {
        $lines = [self::HEADER];

        foreach ($destinations as $destination) {
            $lines[] = implode(',', [
                $destination->getSlug(),
                $this->escape($destination->getName()),
                $this->escape($destination->getCountry()),
                $destination->getLatitude() !== null ? (string) $destination->getLatitude() : '',
                $destination->getLongitude() !== null ? (string) $destination->getLongitude() : '',
                $this->escape($destination->getTagline()),
                $this->escape($destination->getDescription()),
                $this->escape($destination->getBestSeason()),
                (string) $destination->getRecommendedStayDays(),
            ]);
        }

        return implode("\n", $lines);
    }

    /**
     * @return array{created: int, updated: int, skipped: int}
     */
    public function import(string $csv): array
    {
        $lines = preg_split('/\r\n|\r|\n/', trim($csv)) ?: [];
        $counts = ['created' => 0, 'updated' => 0, 'skipped' => 0];

        if ($lines === [] || trim((string) $lines[0]) !== self::HEADER) {
            throw new \InvalidArgumentException(sprintf('CSV-Kopfzeile fehlt oder ungueltig. Erwartet: %s', self::HEADER));
        }

        array_shift($lines);
        $source = $this->dataSourceRepository->findOrCreate(DataSource::CSV);
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));

        foreach ($lines as $line) {
            $line = trim((string) $line);
            if ($line === '') {
                continue;
            }

            $fields = str_getcsv($line, ',', '"', '\\');
            if (count($fields) !== 9 || trim((string) $fields[0]) === '') {
                ++$counts['skipped'];
                continue;
            }

            /** @var list<string> $fields */
            $fields = array_map(static fn (mixed $field): string => is_string($field) ? $field : '', $fields);

            $slug = trim($fields[0]);
            $name = trim($fields[1]);
            $country = trim($fields[2]);
            $latitude = $fields[3] !== '' ? (float) $fields[3] : null;
            $longitude = $fields[4] !== '' ? (float) $fields[4] : null;

            $this->validateSlug($slug);

            $existing = $this->destinationRepository->findOneBySlugIncludingUnpublished($slug);
            if ($existing !== null) {
                $this->applyFields($existing, $fields);
                $existing->markManualOverride();
                $existing->setDataSource($source);
                $existing->setLastSyncedAt($now);
                ++$counts['updated'];
                continue;
            }

            $destination = new Destination(
                $slug,
                $name !== '' ? $name : $slug,
                $country !== '' ? $country : 'Unbekannt',
                'Aus CSV importiert',
                'Manuell ueber CSV-Import gepflegtes Reiseziel.',
                '',
                3,
            );
            $destination->setCoordinates($latitude, $longitude);
            $destination->markManualOverride();
            $destination->setDataSource($source);
            $destination->setLastSyncedAt($now);
            $this->entityManager->persist($destination);
            ++$counts['created'];
        }

        $this->entityManager->flush();

        return $counts;
    }

    private function validateSlug(string $slug): void
    {
        if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
            throw new \InvalidArgumentException(sprintf('Ungueltiger Slug "%s": nur Kleinbuchstaben, Ziffern und Bindestriche.', $slug));
        }
    }

    private function escape(string $value): string
    {
        $value = str_replace(["\r", "\n"], ' ', $value);

        return str_contains($value, ',') || str_contains($value, '"')
            ? '"' . str_replace('"', '""', $value) . '"'
            : $value;
    }

    /**
     * @param list<string> $fields
     */
    private function applyFields(Destination $destination, array $fields): void
    {
        $latitude = $fields[3] !== '' ? (float) $fields[3] : null;
        $longitude = $fields[4] !== '' ? (float) $fields[4] : null;
        $stayDays = (int) $fields[8];

        $destination->setCoordinates($latitude, $longitude);

        if (trim((string) $fields[1]) !== '') {
            $destination->setName(trim((string) $fields[1]));
        }

        if (trim((string) $fields[2]) !== '') {
            $destination->setCountry(trim((string) $fields[2]));
        }

        $destination->setTagline(trim((string) $fields[5]));
        $destination->setDescription(trim((string) $fields[6]));
        $destination->setBestSeason(trim((string) $fields[7]));

        if ($stayDays > 0) {
            $destination->setRecommendedStayDays($stayDays);
        }
    }
}
