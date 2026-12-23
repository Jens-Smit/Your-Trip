<?php

declare(strict_types=1);

namespace App\Wiki;

use App\Entity\Activity;
use App\Entity\DataSource;
use App\Entity\Destination;
use App\Entity\Place;
use App\Repository\ActivityRepository;
use App\Repository\DataSourceRepository;
use App\Repository\PlaceRepository;
use App\Tourism\TeaserFormatter;
use App\Wiki\Contract\WikipediaGatewayInterface;
use App\Wiki\Contract\WikidataGatewayInterface;
use App\Wiki\Dto\WikidataFacts;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Stufe 2 + 3 der Anreicherung ohne KI: Wikidata als Faktenanker (Q-ID via
 * GeoNames P1566 oder OSM-Tag wikidata, CC0) und Wikipedia-Extrakte als
 * Beschreibungstexte (CC BY-SA 4.0, Provenienz pro Feld gespeichert).
 * Manuell gepflegte Datensaetze werden nie ueberschrieben; ein fehlender
 * Extraktschlaegt den Lauf nie nieder.
 */
final class WikiEnrichmentService
{
    private const string PLACEHOLDER_TAGLINE = 'Automatisch angelegtes Reiseziel';
    private const int PLACE_DESCRIPTION_MAX_LENGTH = 500;

    public function __construct(
        private readonly WikidataGatewayInterface $wikidataGateway,
        private readonly WikipediaGatewayInterface $wikipediaGateway,
        private readonly DataSourceRepository $dataSourceRepository,
        private readonly PlaceRepository $placeRepository,
        private readonly ActivityRepository $activityRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly TeaserFormatter $teaserFormatter,
        private readonly LoggerInterface $logger,
        /** Obergrenze pro Lauf fuer Place-/Activity-Extrakte (API-Schonung). */
        #[Autowire(param: 'app.wiki.max_item_lookups')]
        private readonly int $maxItemLookups = 10,
    ) {
    }

    /**
     * Anreicherung einer Destination: Q-ID aufloesen, Fakten (Website,
     * Commons-Kategorie, P18-Bild) speichern und - wenn die Destination
     * nicht manuell gepflegt ist - Wikipedia-Extrakt als Beschreibung,
     * ersten Satz als Tagline. Die Q-ID bleibt dauerhaft an der Entity und
     * macht spaetere Laeufe idempotent.
     *
     * @return array{wikidata: bool, wikipedia: bool}
     */
    public function enrichDestination(Destination $destination): array
    {
        // P1: Idempotenz vor API-Last - wenn alle Fakten (Q-ID, Website,
        // Commons-Kategorie, P18-Bild) und die Beschreibung bereits
        // vorhanden sind, wird kein identischer Lookup wiederholt.
        if ($this->wikiFactsComplete($destination)) {
            return ['wikidata' => false, 'wikipedia' => false];
        }

        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $facts = $this->resolveFacts($destination);

        if ($facts === null) {
            return ['wikidata' => false, 'wikipedia' => false];
        }

        $wikidata = false;

        if ($destination->getWikidataId() === null) {
            $destination->setWikidataId($facts->qid);
            $wikidata = true;
        }

        if ($facts->website !== null && $destination->getWebsite() === null) {
            $destination->setWebsite($facts->website);
            $wikidata = true;
        }

        if ($facts->commonsCategory !== null && $destination->getCommonsCategory() === null) {
            $destination->setCommonsCategory($facts->commonsCategory);
            $wikidata = true;
        }

        if ($facts->imageFileTitle !== null && $destination->getImageFileTitle() === null) {
            $destination->setImageFileTitle($facts->imageFileTitle);
            $wikidata = true;
        }

        if ($wikidata) {
            $this->markSourceRun(DataSource::WIKIDATA, $now);
        }

        $wikipedia = $destination->isManualOverride() ? false : $this->applyDestinationExtract($destination, $facts, $now);

        if ($wikidata || $wikipedia) {
            $this->entityManager->flush();
        }

        return ['wikidata' => $wikidata, 'wikipedia' => $wikipedia];
    }

    /**
     * Places und Activities mit OSM-wikidata-Tag, aber ohne echte
     * Beschreibung, erhalten einen Wikipedia-Extrakt (auf 500 Zeichen
     * gekuerzt) oder - ohne Sitelink - die Wikidata-Kurzbeschreibung (CC0).
     * Pro Lauf begrenzt, damit ein Lauf die APIs nicht flutet.
     *
     * @return array{places: int, activities: int}
     */
    public function enrichItems(Destination $destination): array
    {
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $counts = ['places' => 0, 'activities' => 0];
        $lookups = 0;

        foreach ($this->placeRepository->findImportedWithWikidataAndMissingDescription($destination) as $place) {
            if ($lookups >= $this->maxItemLookups) {
                break;
            }

            if ($this->applyItemExtract($place, $now)) {
                ++$counts['places'];
                ++$lookups;
            }
        }

        foreach ($this->activityRepository->findImportedWithWikidataAndMissingDescription($destination) as $activity) {
            if ($lookups >= $this->maxItemLookups) {
                break;
            }

            if ($this->applyItemExtract($activity, $now)) {
                ++$counts['activities'];
                ++$lookups;
            }
        }

        if ($counts['places'] > 0 || $counts['activities'] > 0) {
            $this->entityManager->flush();
        }

        return $counts;
    }

    /**
     * True, wenn Q-ID, Website, Commons-Kategorie, P18-Bildtitel und eine
     * Wikipedia-Beschreibung bereits gespeichert sind (oder die Destination
     * manuell gepflegt ist und damit von Automatik unberuehrt bleibt).
     */
    private function wikiFactsComplete(Destination $destination): bool
    {
        if ($destination->getWikidataId() === null
            || $destination->getWebsite() === null
            || $destination->getCommonsCategory() === null
            || $destination->getImageFileTitle() === null) {
            return false;
        }

        if ($destination->isManualOverride()) {
            return true;
        }

        $descriptionSource = $destination->getDescriptionDataSource();

        return $descriptionSource !== null
            && $descriptionSource->getKey() === DataSource::WIKIPEDIA
            && $destination->getDescription() !== '';
    }

    private function resolveFacts(Destination $destination): ?WikidataFacts    {
        try {
            $qid = $destination->getWikidataId();

            if ($qid === null && $destination->getGeonamesId() !== null) {
                $qid = $this->wikidataGateway->findQidByGeonamesId($destination->getGeonamesId());
            }

            // On-demand-Destinationen aus dem Photon-Fallback (OSM) haben
            // keine GeoNames-ID und damit keinen P1566-Anker: Q-ID per Name
            // plus Koordinaten-Proximitaet suchen und dauerhaft speichern.
            if ($qid === null
                && $destination->getLatitude() !== null
                && $destination->getLongitude() !== null) {
                $qid = $this->wikidataGateway->findQidByNameNear(
                    $destination->getName(),
                    $destination->getLatitude(),
                    $destination->getLongitude(),
                );
            }

            if ($qid === null) {
                return null;
            }

            return $this->wikidataGateway->findFacts($qid);
        } catch (\Throwable $exception) {
            $this->logger->info('Wikidata lookup failed (enrichment continues).', [
                'slug' => $destination->getSlug(),
                'exception' => $exception->getMessage(),
            ]);

            return null;
        }
    }

    private function applyDestinationExtract(Destination $destination, WikidataFacts $facts, \DateTimeImmutable $now): bool
    {
        if ($facts->dewikiTitle === null) {
            return false;
        }

        $extract = $this->wikipediaGateway->findExtract($facts->dewikiTitle);
        if ($extract === null || trim($extract) === '') {
            return false;
        }

        $cleanExtract = $this->teaserFormatter->clean($extract);
        $destination->setDescription($cleanExtract);
        $destination->setDescriptionProvenance($this->dataSourceRepository->findOrCreate(DataSource::WIKIPEDIA), $now);
        $this->markSourceRun(DataSource::WIKIPEDIA, $now);

        $teaserTagline = $this->teaserFormatter->tagline($cleanExtract);
        if ($teaserTagline !== '' && $destination->getTagline() === self::PLACEHOLDER_TAGLINE) {
            $destination->setTagline($teaserTagline);
        }

        return true;
    }

    private function applyItemExtract(Place|Activity $item, \DateTimeImmutable $now): bool
    {
        $qid = $item->getWikidataId();

        if ($qid === null) {
            // Fallback, wenn OSM den wikidata-Tag nicht liefert: Q-ID per
            // Name plus Koordinaten-Proximitaet suchen und dauerhaft
            // speichern, damit spaetere Laeufe idempotent sind.
            $qid = $this->wikidataGateway->findQidByNameNear($item->getName(), $item->getLatitude(), $item->getLongitude());

            if ($qid === null) {
                return false;
            }

            $item->setWikidataId($qid);
        }

        $description = $item->getDescription();

        $isPlaceholder = $item instanceof Place
            && ($description === null || str_contains($description, 'Aus OpenStreetMap importierter Ort'));

        // Nur Wiki-gesourced Beschreibungen (Wikipedia oder Wikidata) und
        // Platzhalter werden (nach-)gepflegt; echte OSM-Beschreibungen und
        // manuelle Texte bleiben unangetastet.
        $wikiSourced = in_array($item->getDescriptionSourceKey(), [DataSource::WIKIPEDIA, DataSource::WIKIDATA], true);

        if (!$isPlaceholder && !$wikiSourced
            && $description !== null && trim($description) !== '') {
            return false;
        }

        try {
            $facts = $this->wikidataGateway->findFacts($qid);
        } catch (\Throwable $exception) {
            $this->logger->info('Wikidata item lookup failed (enrichment continues).', ['exception' => $exception->getMessage()]);

            return false;
        }

        if ($facts === null) {
            return false;
        }

        $extract = null;

        if ($facts->dewikiTitle !== null) {
            $extract = $this->wikipediaGateway->findExtract($facts->dewikiTitle);
        }

        if ($extract !== null && trim($extract) !== '') {
            $cleanItemExtract = $this->teaserFormatter->clean($extract);
            $item->setDescription(mb_substr($cleanItemExtract, 0, self::PLACE_DESCRIPTION_MAX_LENGTH));
            $item->setDescriptionSourceKey(DataSource::WIKIPEDIA);
            $this->markSourceRun(DataSource::WIKIPEDIA, $now);

            return true;
        }

        if ($facts->description !== null && $facts->description !== '') {
            $item->setDescription($facts->description);
            $item->setDescriptionSourceKey(DataSource::WIKIDATA);
            $this->markSourceRun(DataSource::WIKIDATA, $now);

            return true;
        }

        return false;
    }

    private function markSourceRun(string $sourceKey, \DateTimeImmutable $now): void
    {
        $source = $this->dataSourceRepository->findOrCreate($sourceKey);
        $source->markRun($now);
        $this->entityManager->persist($source);
    }
}
