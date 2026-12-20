<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\DataSource;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<DataSource>
 */
final class DataSourceRepository extends ServiceEntityRepository
{
    /** @var array<string, array{name: string, license: string, attribution: string, termsUrl: string}> */
    private const array WELL_KNOWN = [
        DataSource::GEONAMES => [
            'name' => 'GeoNames',
            'license' => 'Creative Commons Attribution 4.0',
            'attribution' => 'Geonames data (c) GeoNames, CC BY 4.0, https://creativecommons.org/licenses/by/4.0/',
            'termsUrl' => 'https://www.geonames.org/',
        ],
        DataSource::OPENSTREETMAP => [
            'name' => 'OpenStreetMap',
            'license' => 'Open Database License (ODbL)',
            'attribution' => '(c) OpenStreetMap contributors, ODbL, https://www.openstreetmap.org/copyright',
            'termsUrl' => 'https://www.openstreetmap.org/copyright',
        ],
        DataSource::MANUAL => [
            'name' => 'Manuelle Pflege (Betreiber)',
            'license' => 'Eigene Inhalte',
            'attribution' => 'YourTrip',
            'termsUrl' => '',
        ],
        DataSource::CSV => [
            'name' => 'CSV-Import (Betreiber)',
            'license' => 'Eigene Inhalte',
            'attribution' => 'YourTrip',
            'termsUrl' => '',
        ],
        DataSource::AI_SEEDED => [
            'name' => 'KI-Vorschlaege (Mistral AI)',
            'license' => 'Eigene Inhalte (KI-generierte Vorschlaege)',
            'attribution' => 'YourTrip, Aktivitaetsvorschlaege generiert mit Mistral AI, https://mistral.ai/',
            'termsUrl' => 'https://mistral.ai/',
        ],
        DataSource::WIKIDATA => [
            'name' => 'Wikidata',
            'license' => 'CC0 1.0 (Public Domain)',
            'attribution' => 'Wikidata (https://www.wikidata.org), CC0 1.0, https://creativecommons.org/publicdomain/zero/1.0/',
            'termsUrl' => 'https://www.wikidata.org/wiki/Wikidata:Licensing',
        ],
        DataSource::WIKIPEDIA => [
            'name' => 'Wikipedia (de)',
            'license' => 'Creative Commons Attribution-ShareAlike 4.0',
            'attribution' => 'Wikipedia Autoren, CC BY-SA 4.0, https://creativecommons.org/licenses/by-sa/4.0/deed.de',
            'termsUrl' => 'https://de.wikipedia.org/wiki/Wikipedia:Lizenzbestimmungen',
        ],
    ];

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DataSource::class);
    }

    public function save(DataSource $dataSource): void
    {
        $this->getEntityManager()->persist($dataSource);
        $this->getEntityManager()->flush();
    }

    /**
     * Returns the data source for the given key, creating the well-known
     * sources (GeoNames, OpenStreetMap, manual, CSV, AI suggestions,
     * Wikidata, Wikipedia) on first use with their documented license and
     * attribution information.
     */
    public function findOrCreate(string $key): DataSource
    {
        $known = self::WELL_KNOWN[$key] ?? null;
        if ($known === null) {
            throw new \InvalidArgumentException(sprintf('Unbekannte Datenquelle "%s".', $key));
        }

        $existing = $this->findOneBy(['key' => $key]);
        if ($existing !== null) {
            if ($existing->getName() !== $known['name']
                || $existing->getLicense() !== $known['license']
                || $existing->getAttribution() !== $known['attribution']
                || $existing->getTermsUrl() !== $known['termsUrl']
            ) {
                $existing->updateMetadata($known['name'], $known['license'], $known['attribution'], $known['termsUrl']);
                $this->save($existing);
            }

            return $existing;
        }

        $source = new DataSource($key, $known['name'], $known['license'], $known['attribution'], $known['termsUrl']);
        $this->save($source);

        return $source;
    }
}
