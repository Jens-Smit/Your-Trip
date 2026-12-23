<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Entity\Accommodation;
use App\Entity\Activity;
use App\Entity\Destination;
use App\Entity\Place;
use App\Media\Contract\EditorialImageHolder;
use App\Message\EnrichDestinationMessage;
use App\Repository\AccommodationRepository;
use App\Repository\ActivityRepository;
use App\Repository\DestinationImageRepository;
use App\Repository\DestinationRepository;
use App\Repository\PlaceRepository;
use App\Tourism\AccommodationCategories;
use App\Tourism\ActivityCategories;
use App\Tourism\GastronomyCategories;
use App\Tourism\SightCategories;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\String\Slugger\SluggerInterface;

/**
 * Definiert und implementiert die Tools des Admin-MCP-Endpunkts für die
 * redaktionelle Pflege der Reiseziel-Daten: Destinationen, Orte
 * (Gastronomie, Sehenswürdigkeiten, Museen, Kirchen und mehr), Aktivitäten
 * und Unterkünfte.
 *
 * Lese-Tools liefern den Datenbestand inklusive der aktuellen Texte.
 * Schreib-Tools (update_*, create_*) ändern ihn und setzen manualOverride,
 * damit nachfolgende Geo-Importe (GeoNames, OSM/Overpass) manuell gepflegte
 * Inhalte nicht überschreiben. Die Authentifizierung übernimmt die eigene
 * Firewall über den McpAdminAuthenticator (Bearer-Token, mcp_token-Tabelle, Verwaltung im Adminbereich /admin/mcp-tokens).
 */
final class McpToolProvider
{
    private const int DEFAULT_LIMIT = 100;
    private const int MAX_LIMIT = 200;
    private const int MAX_TEXT_LENGTH = 4000;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly DestinationRepository $destinationRepository,
        private readonly DestinationImageRepository $imageRepository,
        private readonly PlaceRepository $placeRepository,
        private readonly ActivityRepository $activityRepository,
        private readonly AccommodationRepository $accommodationRepository,
        private readonly SluggerInterface $slugger,
        private readonly MessageBusInterface $messageBus,
    ) {
    }

    /**
     * @return list<array{name: string, description: string, inputSchema: array<string, mixed>}>
     */
    public function definitions(): array
    {
        $destinationProperty = [
            'type' => 'string',
            'description' => 'Slug oder numerische ID der Destination (siehe get_all_destinations)',
        ];
        $limitProperty = [
            'type' => 'integer',
            'description' => 'Maximale Anzahl der Ergebnisse (1-200, Standard 100)',
        ];

        return [
            [
                'name' => 'get_all_destinations',
                'description' => 'Listet Destinationen mit Slug, Name, Land, Veröffentlichungsstatus, manualOverride und Inhalts-Zählern (Orte, Aktivitäten, Unterkünfte) auf. Ausgangspunkt der redaktionellen Pflege.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'publishedOnly' => ['type' => 'boolean', 'description' => 'Nur veröffentlichte Destinationen (Standard false)'],
                        'limit' => $limitProperty,
                    ],
                ],
            ],
            [
                'name' => 'get_destination',
                'description' => 'Ruft eine einzelne Destination mit allen Feldern ab, inklusive vollständiger Beschreibung, Tagline, bester Reisezeit und Empfehlungstage.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'destination' => $destinationProperty,
                    ],
                    'required' => ['destination'],
                ],
            ],
            [
                'name' => 'get_places_by_destination',
                'description' => 'Listet die Orte einer Destination auf (Restaurants, Cafés, Bars, Sehenswürdigkeiten, Museen, Kirchen, Aussichtspunkte usw.), optional nach Kategorie gefiltert. Für vollständige Texte je Ort anschließend get_place mit der ID aufrufen.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'destination' => $destinationProperty,
                        'category' => ['type' => 'string', 'description' => 'Optional: Kategorie filtern (siehe get_categories, z. B. restaurant, museum, sight)'],
                        'limit' => $limitProperty,
                    ],
                    'required' => ['destination'],
                ],
            ],
            [
                'name' => 'get_place',
                'description' => 'Ruft einen einzelnen Ort mit allen Feldern ab, inklusive vollständiger Beschreibung, Öffnungszeiten, Küche und Preisniveau.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'id' => ['type' => 'integer', 'description' => 'Numerische ID des Orts (siehe get_places_by_destination)'],
                    ],
                    'required' => ['id'],
                ],
            ],
            [
                'name' => 'get_activities_by_destination',
                'description' => 'Listet die Aktivitäten einer Destination auf (Touren, Freizeitparks, Wassersport, Wandern, Sport), optional nach Kategorie gefiltert.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'destination' => $destinationProperty,
                        'category' => ['type' => 'string', 'description' => 'Optional: Kategorie filtern (tour, theme_park, water_sports, hiking, sports, other)'],
                        'limit' => $limitProperty,
                    ],
                    'required' => ['destination'],
                ],
            ],
            [
                'name' => 'get_activity',
                'description' => 'Ruft eine einzelne Aktivität mit allen Feldern ab, inklusive vollständiger Beschreibung, Öffnungszeiten und Website.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'id' => ['type' => 'integer', 'description' => 'Numerische ID der Aktivität (siehe get_activities_by_destination)'],
                    ],
                    'required' => ['id'],
                ],
            ],
            [
                'name' => 'get_accommodations_by_destination',
                'description' => 'Listet die Unterkünfte einer Destination auf (Hotels, Hostels, Pensionen, Ferienwohnungen, Motels, Campingplätze), optional nach Typ gefiltert.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'destination' => $destinationProperty,
                        'type' => ['type' => 'string', 'description' => 'Optional: Typ filtern (hotel, hostel, guest_house, apartment, motel, camping)'],
                        'limit' => $limitProperty,
                    ],
                    'required' => ['destination'],
                ],
            ],
            [
                'name' => 'get_categories',
                'description' => 'Listet die gültigen Kategorien für Orte und Aktivitäten sowie die Unterkunfts-Typen mit deutschen Bezeichnungen auf.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => new \stdClass(),
                ],
            ],
            [
                'name' => 'update_destination',
                'description' => 'Überarbeitet eine Destination: Name, Land, Tagline, Beschreibung, beste Reisezeit, Empfehlungstage, Veröffentlichung, Wikidata-ID, Website oder Bild. Setzt manualOverride, damit Importe die manuellen Texte nicht überschreiben. Eine geänderte Wikidata-ID leert die daraus abgeleiteten Felder (Website, Commons-Kategorie, P18-Bildtitel), damit die nächste Anreicherung sie aus der korrekten Entity lädt; resetImage entfernt das aktuelle Titelbild und setzt den Negativ-Cache zurück, sodass der Bild-Backfill neu lädt.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'destination' => $destinationProperty,
                        'name' => ['type' => 'string', 'description' => 'Neuer Name (1-120 Zeichen, optional)'],
                        'country' => ['type' => 'string', 'description' => 'Neues Land als Klartext, z. B. "Deutschland" statt "DE" (1-100 Zeichen, optional)'],
                        'tagline' => ['type' => 'string', 'description' => 'Neue Tagline (1-200 Zeichen, optional)'],
                        'description' => ['type' => 'string', 'description' => 'Neue vollständige Beschreibung (1-4000 Zeichen, optional)'],
                        'bestSeason' => ['type' => 'string', 'description' => 'Neue beste Reisezeit (1-120 Zeichen, optional)'],
                        'recommendedStayDays' => ['type' => 'integer', 'description' => 'Neue Empfehlungstage (1-30, optional)'],
                        'published' => ['type' => 'boolean', 'description' => 'Veröffentlichungsstatus setzen (optional)'],
                        'wikidataId' => ['type' => 'string', 'description' => 'Wikidata-Q-ID der Destination (z. B. Q1726 für die Stadt München), Format Q gefolgt von Ziffern; leer löscht'],
                        'website' => ['type' => 'string', 'description' => 'http(s)-URL, optional; leer löscht'],
                        'imageUrl' => ['type' => 'string', 'description' => 'http(s)-URL eines frei lizenzierten Titelbilds, optional; erfordert imageAttribution und imageLicense; leer löscht das Bild'],
                        'imageAttribution' => ['type' => 'string', 'description' => 'Urheber-/Quellenangabe zum Titelbild (1-200 Zeichen, erforderlich bei imageUrl)'],
                        'imageLicense' => ['type' => 'string', 'description' => 'Lizenz des Titelbilds (1-100 Zeichen, erforderlich bei imageUrl)'],
                        'resetImage' => ['type' => 'boolean', 'description' => 'Titelbild und abgeleitete Bildfelder löschen sowie Bildsuche-Zähler zurücksetzen, damit der Backfill ein neues Bild lädt (optional)'],
                    ],
                    'required' => ['destination'],
                ],
            ],
            [
                'name' => 'enrich_destination',
                'description' => 'Löst die touristische Anreicherung einer Destination asynchron aus (Overpass/Photon für Orte, Unterkünfte, Aktivitäten, Wikidata/Wikipedia für Fakten und Texte, Wikimedia Commons für das Titelbild). Ohne force wird eine Anreicherung innerhalb des Frische-Fensters (Standard 1 Tag, app.enrich.ttl_days) übersprungen; mit force läuft sie in jedem Fall. Limits je Lauf: max. 50 Items je Typ im 15-km-Radius, max. 10 Wikipedia-Lookups für Orte/Aktivitäten; fehlgeschlagene Bildsuchen greifen auf den eskalierenden Negativ-Cache (1/7/30 Tage) zurück. Der Lauf wird in geo_import_run protokolliert; mit force werden manuell gepflegte Texte (manualOverride) nicht überschrieben.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'destination' => $destinationProperty,
                        'force' => ['type' => 'boolean', 'description' => 'Anreicherung auch dann ausführen, wenn die Daten noch als frisch gelten (Standard: false)'],
                    ],
                    'required' => ['destination'],
                ],
            ],
            [
                'name' => 'update_place',
                'description' => 'Überarbeitet einen Ort (Restaurant, Café, Museum, Kirche, Sehenswürdigkeit usw.): Beschreibung, Öffnungszeiten, Website, Telefon, Küche, Preisniveau, Besuchszeit, Veröffentlichung und Bild (Bildpflege: imageUrl setzt oder löscht mit leerer Zeichenkette, imageAttribution und imageLicense sind bei imageUrl Pflicht). Setzt manualOverride. Optionale Textfelder werden mit einer leeren Zeichenkette gelöscht.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'id' => ['type' => 'integer', 'description' => 'Numerische ID des Orts'],
                        'description' => ['type' => 'string', 'description' => 'Neue vollständige Beschreibung (1-4000 Zeichen, optional)'],
                        'openingHours' => ['type' => 'string', 'description' => 'Öffnungszeiten (max. 500 Zeichen, optional; leer löscht)'],
                        'website' => ['type' => 'string', 'description' => 'http(s)-URL, optional; leer löscht'],
                        'phone' => ['type' => 'string', 'description' => 'Telefonnummer (max. 100 Zeichen, optional; leer löscht)'],
                        'cuisine' => ['type' => 'string', 'description' => 'Küche (max. 100 Zeichen, optional; leer löscht)'],
                        'priceLevel' => ['type' => 'string', 'description' => 'Preisniveau (z. B. free, low, medium, high; max. 30 Zeichen, optional; leer löscht)'],
                        'visitDurationMinutes' => ['type' => 'integer', 'description' => 'Typische Besuchszeit in Minuten (optional; 0 löscht)'],
                        'published' => ['type' => 'boolean', 'description' => 'Veröffentlichungsstatus setzen (optional)'],
                        'imageUrl' => ['type' => 'string', 'description' => 'http(s)-URL eines frei lizenzierten Bilds, optional; erfordert imageAttribution und imageLicense; leer löscht das Bild'],
                        'imageAttribution' => ['type' => 'string', 'description' => 'Urheber-/Quellenangabe zum Bild (1-200 Zeichen, erforderlich bei imageUrl)'],
                        'imageLicense' => ['type' => 'string', 'description' => 'Lizenz des Bilds (1-100 Zeichen, erforderlich bei imageUrl)'],
                    ],
                    'required' => ['id'],
                ],
            ],
            [
                'name' => 'update_activity',
                'description' => 'Überarbeitet eine Aktivität: Name, Kategorie, Beschreibung, Öffnungszeiten, Website, Veröffentlichungsstatus oder Bild (Bildpflege: imageUrl setzt oder löscht mit leerer Zeichenkette, imageAttribution und imageLicense sind bei imageUrl Pflicht). Setzt manualOverride. Optionale Textfelder werden mit einer leeren Zeichenkette gelöscht. published=false deaktiviert die Aktivität: sie verschwindet aus allen öffentlichen Listen, Zählern und der KI-Planungsreferenz, bleibt aber erhalten und kann mit published=true reaktiviert werden.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'id' => ['type' => 'integer', 'description' => 'Numerische ID der Aktivität'],
                        'name' => ['type' => 'string', 'description' => 'Neuer Name (1-150 Zeichen, optional)'],
                        'category' => ['type' => 'string', 'description' => 'Neue Kategorie (tour, theme_park, water_sports, hiking, sports, other; optional)'],
                        'description' => ['type' => 'string', 'description' => 'Neue vollständige Beschreibung (max. 4000 Zeichen, optional; leer löscht)'],
                        'openingHours' => ['type' => 'string', 'description' => 'Öffnungszeiten (max. 500 Zeichen, optional; leer löscht)'],
                        'website' => ['type' => 'string', 'description' => 'http(s)-URL, optional; leer löscht'],
                        'published' => ['type' => 'boolean', 'description' => 'Veröffentlichungsstatus setzen; false deaktiviert die Aktivität (optional)'],
                        'imageUrl' => ['type' => 'string', 'description' => 'http(s)-URL eines frei lizenzierten Bilds, optional; erfordert imageAttribution und imageLicense; leer löscht das Bild'],
                        'imageAttribution' => ['type' => 'string', 'description' => 'Urheber-/Quellenangabe zum Bild (1-200 Zeichen, erforderlich bei imageUrl)'],
                        'imageLicense' => ['type' => 'string', 'description' => 'Lizenz des Bilds (1-100 Zeichen, erforderlich bei imageUrl)'],
                    ],
                    'required' => ['id'],
                ],
            ],
            [
                'name' => 'delete_activity',
                'description' => 'Löscht eine Aktivität endgültig (Hard Delete) – für nicht-touristische oder fehlerhafte Einträge, die nicht nur deaktiviert werden sollen. Likes und Kommentare der Aktivität werden mitgelöscht (Datenbank-CASCADE); referenzierende Trips bleiben unberührt. Nicht rückgängig; für eine reversible Variante update_activity mit published=false verwenden.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'id' => ['type' => 'integer', 'description' => 'Numerische ID der Aktivität'],
                    ],
                    'required' => ['id'],
                ],
            ],
            [
                'name' => 'update_accommodation',
                'description' => 'Überarbeitet eine Unterkunft (Hotel, Hostel, Pension, Ferienwohnung): Name, Typ oder Adresse. Setzt manualOverride. Die Adresse wird mit einer leeren Zeichenkette gelöscht.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'id' => ['type' => 'integer', 'description' => 'Numerische ID der Unterkunft'],
                        'name' => ['type' => 'string', 'description' => 'Neuer Name (1-150 Zeichen, optional)'],
                        'type' => ['type' => 'string', 'description' => 'Neuer Typ (hotel, hostel, guest_house, apartment, motel, camping; optional)'],
                        'address' => ['type' => 'string', 'description' => 'Adresse (max. 200 Zeichen, optional; leer löscht)'],
                    ],
                    'required' => ['id'],
                ],
            ],
            [
                'name' => 'create_destination',
                'description' => 'Legt eine neue Destination an (redaktioneller Initialdatenbestand): Slug, Name, Land, Tagline, Beschreibung, beste Reisezeit, optionale Koordinaten, Empfehlungstage und Veröffentlichungsstatus. Der Slug muss eindeutig sein (Kleinbuchstaben, Ziffern, Bindestriche). Die Destination erscheint mit manualOverride und ist standardmäßig veröffentlicht; Orte und Aktivitäten lassen sich danach direkt anlegen oder per Geo-Import/Anreicherung nachliefern.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'slug' => ['type' => 'string', 'description' => 'Eindeutiger Slug (Kleinbuchstaben, Ziffern, Bindestriche, z. B. koeln)'],
                        'name' => ['type' => 'string', 'description' => 'Name der Destination (1-120 Zeichen)'],
                        'country' => ['type' => 'string', 'description' => 'Land als Klartext, z. B. "Deutschland" statt "DE" (1-100 Zeichen)'],
                        'tagline' => ['type' => 'string', 'description' => 'Tagline der Destination (1-200 Zeichen)'],
                        'description' => ['type' => 'string', 'description' => 'Vollständige Beschreibung (1-4000 Zeichen)'],
                        'bestSeason' => ['type' => 'string', 'description' => 'Beste Reisezeit (1-120 Zeichen)'],
                        'latitude' => ['type' => 'number', 'description' => 'Breitengrad (-90 bis 90, optional)'],
                        'longitude' => ['type' => 'number', 'description' => 'Längengrad (-180 bis 180, optional)'],
                        'recommendedStayDays' => ['type' => 'integer', 'description' => 'Empfohlene Aufenthaltsdauer in Tagen (1-30, Standard 2)'],
                        'published' => ['type' => 'boolean', 'description' => 'Veröffentlichungsstatus setzen (Standard: veröffentlicht)'],
                    ],
                    'required' => ['slug', 'name', 'country', 'tagline', 'description', 'bestSeason'],
                ],
            ],
            [
                'name' => 'create_place',
                'description' => 'Legt einen neuen Ort für eine Destination an (redaktioneller Initialdatenbestand), optional direkt mit frei lizenziertem Bild (imageUrl, imageAttribution, imageLicense). Der Slug wird automatisch aus dem Namen erzeugt und bei Kollisionen eindeutig gemacht. Der Ort erscheint mit manualOverride und ist veröffentlicht.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'destination' => $destinationProperty,
                        'name' => ['type' => 'string', 'description' => 'Name des Orts (1-150 Zeichen)'],
                        'category' => ['type' => 'string', 'description' => 'Kategorie (siehe get_categories, z. B. museum, sight, restaurant; 1-50 Zeichen)'],
                        'description' => ['type' => 'string', 'description' => 'Beschreibung (1-4000 Zeichen)'],
                        'latitude' => ['type' => 'number', 'description' => 'Breitengrad (-90 bis 90)'],
                        'longitude' => ['type' => 'number', 'description' => 'Längengrad (-180 bis 180)'],
                        'openingHours' => ['type' => 'string', 'description' => 'Öffnungszeiten (max. 500 Zeichen, optional)'],
                        'website' => ['type' => 'string', 'description' => 'http(s)-URL, optional'],
                        'phone' => ['type' => 'string', 'description' => 'Telefonnummer (max. 100 Zeichen, optional)'],
                        'cuisine' => ['type' => 'string', 'description' => 'Küche (max. 100 Zeichen, optional)'],
                        'priceLevel' => ['type' => 'string', 'description' => 'Preisniveau (max. 30 Zeichen, optional)'],
                        'visitDurationMinutes' => ['type' => 'integer', 'description' => 'Typische Besuchszeit in Minuten (optional)'],
                        'imageUrl' => ['type' => 'string', 'description' => 'http(s)-URL eines frei lizenzierten Bilds, optional; erfordert imageAttribution und imageLicense'],
                        'imageAttribution' => ['type' => 'string', 'description' => 'Urheber-/Quellenangabe zum Bild (1-200 Zeichen, erforderlich bei imageUrl)'],
                        'imageLicense' => ['type' => 'string', 'description' => 'Lizenz des Bilds (1-100 Zeichen, erforderlich bei imageUrl)'],
                    ],
                    'required' => ['destination', 'name', 'category', 'description', 'latitude', 'longitude'],
                ],
            ],
            [
                'name' => 'create_activity',
                'description' => 'Legt eine neue Aktivität für eine Destination an (redaktioneller Initialdatenbestand), optional direkt mit frei lizenziertem Bild (imageUrl, imageAttribution, imageLicense), mit manualOverride. Aktivitäten ohne externe Quelle bleiben sichtbar, werden aber nicht als KI-Planungsreferenz verwendet.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'destination' => $destinationProperty,
                        'name' => ['type' => 'string', 'description' => 'Name der Aktivität (1-150 Zeichen)'],
                        'category' => ['type' => 'string', 'description' => 'Kategorie (tour, theme_park, water_sports, hiking, sports, other)'],
                        'latitude' => ['type' => 'number', 'description' => 'Breitengrad (-90 bis 90)'],
                        'longitude' => ['type' => 'number', 'description' => 'Längengrad (-180 bis 180)'],
                        'description' => ['type' => 'string', 'description' => 'Beschreibung (max. 4000 Zeichen, optional)'],
                        'openingHours' => ['type' => 'string', 'description' => 'Öffnungszeiten (max. 500 Zeichen, optional)'],
                        'website' => ['type' => 'string', 'description' => 'http(s)-URL, optional)'],
                        'imageUrl' => ['type' => 'string', 'description' => 'http(s)-URL eines frei lizenzierten Bilds, optional; erfordert imageAttribution und imageLicense'],
                        'imageAttribution' => ['type' => 'string', 'description' => 'Urheber-/Quellenangabe zum Bild (1-200 Zeichen, erforderlich bei imageUrl)'],
                        'imageLicense' => ['type' => 'string', 'description' => 'Lizenz des Bilds (1-100 Zeichen, erforderlich bei imageUrl)'],
                    ],
                    'required' => ['destination', 'name', 'category', 'latitude', 'longitude'],
                ],
            ],
        ];
    }

    /**
     * Führt ein Tool aus und gibt das Ergebnis als Array zurück.
     *
     * @param array<string, mixed> $arguments
     *
     * @return array<string, mixed>
     *
     * @throws \InvalidArgumentException bei ungültigen oder unvollständigen Argumenten
     * @throws \RuntimeException bei fachlichen Fehlern (wird als Tool-Fehler gemeldet)
     */
    public function call(string $name, array $arguments): array
    {
        switch ($name) {
            case 'get_all_destinations':
                return $this->getAllDestinations($arguments);
            case 'get_destination':
                return $this->getDestination($arguments);
            case 'get_places_by_destination':
                return $this->getPlacesByDestination($arguments);
            case 'get_place':
                return $this->getPlace($arguments);
            case 'get_activities_by_destination':
                return $this->getActivitiesByDestination($arguments);
            case 'get_activity':
                return $this->getActivity($arguments);
            case 'get_accommodations_by_destination':
                return $this->getAccommodationsByDestination($arguments);
            case 'get_categories':
                return $this->getCategories();
            case 'update_destination':
                return $this->updateDestination($arguments);
            case 'enrich_destination':
                return $this->enrichDestination($arguments);
            case 'update_place':
                return $this->updatePlace($arguments);
            case 'update_activity':
                return $this->updateActivity($arguments);
            case 'delete_activity':
                return $this->deleteActivity($arguments);
            case 'update_accommodation':
                return $this->updateAccommodation($arguments);
            case 'create_destination':
                return $this->createDestination($arguments);
            case 'create_place':
                return $this->createPlace($arguments);
            case 'create_activity':
                return $this->createActivity($arguments);
        }

        throw new \InvalidArgumentException(sprintf('Unbekanntes Tool: %s', $name));
    }

    // ------------------------------------------------------------------
    // Lese-Tools
    // ------------------------------------------------------------------

    /**
     * @param array<string, mixed> $arguments
     *
     * @return array<string, mixed>
     */
    private function getAllDestinations(array $arguments): array
    {
        $publishedOnly = $this->optionalBool($arguments, 'publishedOnly') ?? false;
        $limit = $this->limitArgument($arguments);

        $criteria = $publishedOnly ? ['published' => true] : [];
        /** @var list<Destination> $destinations */
        $destinations = $this->destinationRepository->findBy($criteria, ['name' => 'ASC'], $limit);

        $placeCounts = $this->countsByDestination('place');
        $activityCounts = $this->countsByDestination('activity');
        $accommodationCounts = $this->countsByDestination('accommodation');

        $list = [];
        foreach ($destinations as $destination) {
            $id = $destination->getId();
            $list[] = [
                'id' => $id,
                'slug' => $destination->getSlug(),
                'name' => $destination->getName(),
                'country' => $destination->getCountry(),
                'tagline' => $destination->getTagline(),
                'bestSeason' => $destination->getBestSeason(),
                'recommendedStayDays' => $destination->getRecommendedStayDays(),
                'published' => $destination->isPublished(),
                'manualOverride' => $destination->isManualOverride(),
                'placeCount' => $id !== null ? ($placeCounts[$id] ?? 0) : 0,
                'activityCount' => $id !== null ? ($activityCounts[$id] ?? 0) : 0,
                'accommodationCount' => $id !== null ? ($accommodationCounts[$id] ?? 0) : 0,
            ];
        }

        return [
            'destinations' => $list,
            'total' => $this->destinationRepository->count($criteria),
        ];
    }

    /**
     * @param array<string, mixed> $arguments
     *
     * @return array<string, mixed>
     */
    private function getDestination(array $arguments): array
    {
        return $this->destinationDetail($this->destinationArgument($arguments));
    }

    /**
     * @param array<string, mixed> $arguments
     *
     * @return array<string, mixed>
     */
    private function getPlacesByDestination(array $arguments): array
    {
        $destination = $this->destinationArgument($arguments);
        $limit = $this->limitArgument($arguments);
        $category = $this->optionalString($arguments, 'category');

        $criteria = ['destination' => $destination];
        if ($category !== null) {
            $criteria['category'] = $this->assertLength('category', $category, 1, 50);
        }

        /** @var list<Place> $places */
        $places = $this->placeRepository->findBy($criteria, ['name' => 'ASC'], $limit);

        return [
            'destination' => $this->destinationReference($destination),
            'total' => $this->placeRepository->count($criteria),
            'places' => array_map($this->placeSummary(...), $places),
        ];
    }

    /**
     * @param array<string, mixed> $arguments
     *
     * @return array<string, mixed>
     */
    private function getPlace(array $arguments): array
    {
        $place = $this->placeRepository->find($this->idArgument($arguments));
        if (!$place instanceof Place) {
            throw new \RuntimeException('Ort nicht gefunden.');
        }

        return $this->placeDetail($place);
    }

    /**
     * @param array<string, mixed> $arguments
     *
     * @return array<string, mixed>
     */
    private function getActivitiesByDestination(array $arguments): array
    {
        $destination = $this->destinationArgument($arguments);
        $limit = $this->limitArgument($arguments);
        $category = $this->optionalString($arguments, 'category');

        $criteria = ['destination' => $destination];
        if ($category !== null) {
            if (!ActivityCategories::isValid($category)) {
                throw new \InvalidArgumentException(sprintf(
                    'category: Unbekannte Aktivitäts-Kategorie: %s (gültig: %s)',
                    $category,
                    implode(', ', ActivityCategories::all()),
                ));
            }
            $criteria['category'] = $category;
        }

        /** @var list<Activity> $activities */
        $activities = $this->activityRepository->findBy($criteria, ['name' => 'ASC'], $limit);

        return [
            'destination' => $this->destinationReference($destination),
            'total' => $this->activityRepository->count($criteria),
            'activities' => array_map($this->activitySummary(...), $activities),
        ];
    }

    /**
     * @param array<string, mixed> $arguments
     *
     * @return array<string, mixed>
     */
    private function getActivity(array $arguments): array
    {
        $activity = $this->activityRepository->find($this->idArgument($arguments));
        if (!$activity instanceof Activity) {
            throw new \RuntimeException('Aktivität nicht gefunden.');
        }

        return $this->activityDetail($activity);
    }

    /**
     * @param array<string, mixed> $arguments
     *
     * @return array<string, mixed>
     */
    private function getAccommodationsByDestination(array $arguments): array
    {
        $destination = $this->destinationArgument($arguments);
        $limit = $this->limitArgument($arguments);
        $type = $this->optionalString($arguments, 'type');

        $criteria = ['destination' => $destination];
        if ($type !== null) {
            if (!AccommodationCategories::isAccommodation($type)) {
                throw new \InvalidArgumentException(sprintf(
                    'type: Unbekannter Unterkunfts-Typ: %s (gültig: %s)',
                    $type,
                    implode(', ', AccommodationCategories::ALL),
                ));
            }
            $criteria['type'] = $type;
        }

        /** @var list<Accommodation> $accommodations */
        $accommodations = $this->accommodationRepository->findBy($criteria, ['name' => 'ASC'], $limit);

        return [
            'destination' => $this->destinationReference($destination),
            'total' => $this->accommodationRepository->count($criteria),
            'accommodations' => array_map($this->accommodationSummary(...), $accommodations),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function getCategories(): array
    {
        $placeCategories = [];
        foreach ([...GastronomyCategories::LABELS, ...SightCategories::LABELS] as $category => $label) {
            $placeCategories[] = ['category' => $category, 'label' => $label];
        }

        $activityCategories = [];
        foreach (ActivityCategories::labels() as $category => $label) {
            $activityCategories[] = ['category' => $category, 'label' => $label];
        }

        $accommodationTypes = [];
        foreach (AccommodationCategories::LABELS as $type => $label) {
            $accommodationTypes[] = ['type' => $type, 'label' => $label];
        }

        return [
            'placeCategories' => $placeCategories,
            'activityCategories' => $activityCategories,
            'accommodationTypes' => $accommodationTypes,
            'hinweis' => 'Orts-Kategorien sind nicht abschließend (Importe erzeugen z. B. auch district); Filter akzeptieren jede gespeicherte Kategorie.',
        ];
    }

    // ------------------------------------------------------------------
    // Schreib-Tools
    // ------------------------------------------------------------------

    /**
     * @param array<string, mixed> $arguments
     *
     * @return array<string, mixed>
     */
    private function updateDestination(array $arguments): array
    {
        $destination = $this->destinationArgument($arguments);
        $changed = [];

        $name = $this->optionalString($arguments, 'name');
        if ($name !== null) {
            $destination->setName($this->assertLength('name', $name, 1, 120));
            $changed[] = 'name';
        }

        $country = $this->optionalString($arguments, 'country');
        if ($country !== null) {
            $destination->setCountry($this->assertLength('country', $country, 1, 100));
            $changed[] = 'country';
        }

        $tagline = $this->optionalString($arguments, 'tagline');
        if ($tagline !== null) {
            $destination->setTagline($this->assertLength('tagline', $tagline, 1, 200));
            $changed[] = 'tagline';
        }

        $description = $this->optionalString($arguments, 'description');
        if ($description !== null) {
            $destination->setDescription($this->assertLength('description', $description, 1, self::MAX_TEXT_LENGTH));
            $changed[] = 'description';
        }

        $bestSeason = $this->optionalString($arguments, 'bestSeason');
        if ($bestSeason !== null) {
            $destination->setBestSeason($this->assertLength('bestSeason', $bestSeason, 1, 120));
            $changed[] = 'bestSeason';
        }

        $stayDays = $this->optionalInt($arguments, 'recommendedStayDays');
        if ($stayDays !== null) {
            if ($stayDays < 1 || $stayDays > 30) {
                throw new \InvalidArgumentException('recommendedStayDays: Wert zwischen 1 und 30 erwartet.');
            }
            $destination->setRecommendedStayDays($stayDays);
            $changed[] = 'recommendedStayDays';
        }

        $published = $this->optionalBool($arguments, 'published');
        if ($published !== null) {
            $destination->setPublished($published);
            $changed[] = 'published';
        }

        $wikidataId = $this->optionalString($arguments, 'wikidataId');
        if ($wikidataId !== null) {
            $normalizedId = trim($wikidataId);
            if ($normalizedId !== '' && preg_match('/^Q[1-9][0-9]*$/', $normalizedId) !== 1) {
                throw new \InvalidArgumentException('wikidataId: Format Q gefolgt von Ziffern erwartet (z. B. Q1726).');
            }

            if ($normalizedId !== $destination->getWikidataId()) {
                $destination->setWikidataId($normalizedId === '' ? null : $normalizedId);
                $destination->setWebsite(null);
                $destination->setCommonsCategory(null);
                $destination->setImageFileTitle(null);
                $changed[] = 'wikidataId';
            }
        }

        $website = $this->optionalString($arguments, 'website');
        if ($website !== null) {
            $destination->setWebsite($website === '' ? null : $this->assertUrl('website', $website));
            $changed[] = 'website';
        }

        $imageUrl = $this->optionalString($arguments, 'imageUrl');
        if ($imageUrl !== null) {
            if ($imageUrl === '') {
                $destination->clearImage();
                $changed[] = 'imageUrl';
            } else {
                $attribution = $this->optionalString($arguments, 'imageAttribution');
                $license = $this->optionalString($arguments, 'imageLicense');
                if ($attribution === null || $attribution === '' || $license === null || $license === '') {
                    throw new \InvalidArgumentException('imageUrl: imageAttribution und imageLicense sind erforderlich.');
                }

                $destination->setImage(
                    $this->assertUrl('imageUrl', $imageUrl),
                    $this->assertLength('imageAttribution', $attribution, 1, 200),
                    $this->assertLength('imageLicense', $license, 1, 100),
                );
                $changed[] = 'imageUrl';
            }
        }

        $resetImage = $this->optionalBool($arguments, 'resetImage');
        if ($resetImage === true) {
            $destination->clearImage();
            $destination->setImageFileTitle(null);
            $destination->setImageLookupAttempts(0);
            foreach ($this->imageRepository->findMainImages($destination) as $galleryImage) {
                $galleryImage->demoteFromMain();
            }
            $changed[] = 'resetImage';
        }

        if ($changed === []) {
            throw new \InvalidArgumentException('Es wurde kein unterstütztes Feld übergeben.');
        }

        $destination->markManualOverride();
        $this->entityManager->flush();

        return [
            'destination' => $this->destinationReference($destination),
            'updatedFields' => $changed,
            'manualOverride' => true,
            'message' => 'Destination aktualisiert.',
        ];
    }

    /**
     * @param array<string, mixed> $arguments
     *
     * @return array<string, mixed>
     */
    private function enrichDestination(array $arguments): array
    {
        $destination = $this->destinationArgument($arguments);
        $destinationId = $destination->getId();
        if ($destinationId === null) {
            throw new \RuntimeException('Destination ist noch nicht gespeichert.');
        }

        $force = $this->optionalBool($arguments, 'force') ?? false;
        $this->messageBus->dispatch(new EnrichDestinationMessage($destinationId, $force));

        return [
            'destination' => $this->destinationReference($destination),
            'force' => $force,
            'message' => 'Anreicherung wurde an den Messenger übergeben und läuft asynchron im Worker. Der Lauf wird unter geo_import_run (Scope enrich) protokolliert.',
        ];
    }

    /**
     * @param array<string, mixed> $arguments
     *
     * @return array<string, mixed>
     */
    private function updatePlace(array $arguments): array
    {
        $place = $this->placeRepository->find($this->idArgument($arguments));
        if (!$place instanceof Place) {
            throw new \RuntimeException('Ort nicht gefunden.');
        }

        $changed = [];

        $description = $this->optionalString($arguments, 'description');
        if ($description !== null) {
            $place->setDescription($this->assertLength('description', $description, 1, self::MAX_TEXT_LENGTH));
            $changed[] = 'description';
        }

        $openingHours = $this->optionalString($arguments, 'openingHours');
        if ($openingHours !== null) {
            $place->setOpeningHours($openingHours === '' ? null : $this->assertLength('openingHours', $openingHours, 1, 500));
            $changed[] = 'openingHours';
        }

        $website = $this->optionalString($arguments, 'website');
        if ($website !== null) {
            $place->setWebsite($website === '' ? null : $this->assertUrl('website', $website));
            $changed[] = 'website';
        }

        $phone = $this->optionalString($arguments, 'phone');
        if ($phone !== null) {
            $place->setPhone($phone === '' ? null : $this->assertLength('phone', $phone, 1, 100));
            $changed[] = 'phone';
        }

        $cuisine = $this->optionalString($arguments, 'cuisine');
        if ($cuisine !== null) {
            $place->setCuisine($cuisine === '' ? null : $this->assertLength('cuisine', $cuisine, 1, 100));
            $changed[] = 'cuisine';
        }

        $priceLevel = $this->optionalString($arguments, 'priceLevel');
        if ($priceLevel !== null) {
            $place->setPriceLevel($priceLevel === '' ? null : $this->assertLength('priceLevel', $priceLevel, 1, 30));
            $changed[] = 'priceLevel';
        }

        $visitDuration = $this->optionalInt($arguments, 'visitDurationMinutes');
        if ($visitDuration !== null) {
            if ($visitDuration < 0 || $visitDuration > 2880) {
                throw new \InvalidArgumentException('visitDurationMinutes: Wert zwischen 0 und 2880 erwartet (0 löscht).');
            }
            $place->setVisitDurationMinutes($visitDuration === 0 ? null : $visitDuration);
            $changed[] = 'visitDurationMinutes';
        }

        $published = $this->optionalBool($arguments, 'published');
        if ($published !== null) {
            $place->setPublished($published);
            $changed[] = 'published';
        }

        $this->applyEditorialImage($arguments, $place, $changed);

        if ($changed === []) {
            throw new \InvalidArgumentException('Es wurde kein unterstütztes Feld übergeben.');
        }

        $place->markManualOverride();
        $this->entityManager->flush();

        return [
            'id' => $place->getId(),
            'slug' => $place->getSlug(),
            'name' => $place->getName(),
            'destination' => $this->destinationReference($place->getDestination()),
            'updatedFields' => $changed,
            'manualOverride' => true,
            'message' => 'Ort aktualisiert.',
        ];
    }

    /**
     * @param array<string, mixed> $arguments
     *
     * @return array<string, mixed>
     */
    private function updateActivity(array $arguments): array
    {
        $activity = $this->activityRepository->find($this->idArgument($arguments));
        if (!$activity instanceof Activity) {
            throw new \RuntimeException('Aktivität nicht gefunden.');
        }

        $changed = [];

        $name = $this->optionalString($arguments, 'name');
        if ($name !== null) {
            $activity->setName($this->assertLength('name', $name, 1, 150));
            $changed[] = 'name';
        }

        $category = $this->optionalString($arguments, 'category');
        if ($category !== null) {
            if (!ActivityCategories::isValid($category)) {
                throw new \InvalidArgumentException(sprintf(
                    'category: Unbekannte Aktivitäts-Kategorie: %s (gültig: %s)',
                    $category,
                    implode(', ', ActivityCategories::all()),
                ));
            }
            $activity->setCategory($category);
            $changed[] = 'category';
        }

        $description = $this->optionalString($arguments, 'description');
        if ($description !== null) {
            $activity->setDescription($description === '' ? null : $this->assertLength('description', $description, 1, self::MAX_TEXT_LENGTH));
            $changed[] = 'description';
        }

        $openingHours = $this->optionalString($arguments, 'openingHours');
        if ($openingHours !== null) {
            $activity->setOpeningHours($openingHours === '' ? null : $this->assertLength('openingHours', $openingHours, 1, 500));
            $changed[] = 'openingHours';
        }

        $website = $this->optionalString($arguments, 'website');
        if ($website !== null) {
            $activity->setWebsite($website === '' ? null : $this->assertUrl('website', $website));
            $changed[] = 'website';
        }

        $published = $this->optionalBool($arguments, 'published');
        if ($published !== null) {
            $activity->setPublished($published);
            $changed[] = 'published';
        }

        $this->applyEditorialImage($arguments, $activity, $changed);

        if ($changed === []) {
            throw new \InvalidArgumentException('Es wurde kein unterstütztes Feld übergeben.');
        }

        $activity->markManualOverride();
        $this->entityManager->flush();

        return [
            'id' => $activity->getId(),
            'name' => $activity->getName(),
            'destination' => $this->destinationReference($activity->getDestination()),
            'updatedFields' => $changed,
            'manualOverride' => true,
            'message' => 'Aktivität aktualisiert.',
        ];
    }

    /**
     * @param array<string, mixed> $arguments
     *
     * @return array<string, mixed>
     */
    private function deleteActivity(array $arguments): array
    {
        $activity = $this->activityRepository->find($this->idArgument($arguments));
        if (!$activity instanceof Activity) {
            throw new \RuntimeException('Aktivität nicht gefunden.');
        }

        $reference = [
            'id' => $activity->getId(),
            'name' => $activity->getName(),
            'destination' => $this->destinationReference($activity->getDestination()),
        ];

        $this->entityManager->remove($activity);
        $this->entityManager->flush();

        return array_merge($reference, [
            'message' => 'Aktivität endgültig gelöscht (Likes und Kommentare mitgelöscht).',
        ]);
    }

    /**
     * @param array<string, mixed> $arguments
     *
     * @return array<string, mixed>
     */
    private function updateAccommodation(array $arguments): array
    {
        $accommodation = $this->accommodationRepository->find($this->idArgument($arguments));
        if (!$accommodation instanceof Accommodation) {
            throw new \RuntimeException('Unterkunft nicht gefunden.');
        }

        $changed = [];

        $name = $this->optionalString($arguments, 'name');
        if ($name !== null) {
            $accommodation->setName($this->assertLength('name', $name, 1, 150));
            $changed[] = 'name';
        }

        $type = $this->optionalString($arguments, 'type');
        if ($type !== null) {
            if (!AccommodationCategories::isAccommodation($type)) {
                throw new \InvalidArgumentException(sprintf(
                    'type: Unbekannter Unterkunfts-Typ: %s (gültig: %s)',
                    $type,
                    implode(', ', AccommodationCategories::ALL),
                ));
            }
            $accommodation->setType($type);
            $changed[] = 'type';
        }

        $address = $this->optionalString($arguments, 'address');
        if ($address !== null) {
            $accommodation->setAddress($address === '' ? null : $this->assertLength('address', $address, 1, 200));
            $changed[] = 'address';
        }

        if ($changed === []) {
            throw new \InvalidArgumentException('Es wurde kein unterstütztes Feld übergeben.');
        }

        $accommodation->markManualOverride();
        $this->entityManager->flush();

        return [
            'id' => $accommodation->getId(),
            'name' => $accommodation->getName(),
            'destination' => $this->destinationReference($accommodation->getDestination()),
            'updatedFields' => $changed,
            'manualOverride' => true,
            'message' => 'Unterkunft aktualisiert.',
        ];
    }

    /**
     * @param array<string, mixed> $arguments
     *
     * @return array<string, mixed>
     */
    private function createDestination(array $arguments): array
    {
        $slug = $this->requiredString($arguments, 'slug');
        if (preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) !== 1) {
            throw new \InvalidArgumentException('slug: Nur Kleinbuchstaben, Ziffern und Bindestriche erlaubt.');
        }

        if ($this->destinationRepository->findOneBySlugIncludingUnpublished($slug) !== null) {
            throw new \InvalidArgumentException(sprintf('Destination mit Slug %s existiert bereits.', $slug));
        }

        $stayDays = $this->optionalInt($arguments, 'recommendedStayDays');
        if ($stayDays !== null && ($stayDays < 1 || $stayDays > 30)) {
            throw new \InvalidArgumentException('recommendedStayDays: Wert zwischen 1 und 30 erwartet.');
        }

        $latitude = $this->optionalFloat($arguments, 'latitude');
        if ($latitude !== null && ($latitude < -90.0 || $latitude > 90.0)) {
            throw new \InvalidArgumentException('latitude: Wert zwischen -90 und 90 erwartet.');
        }

        $longitude = $this->optionalFloat($arguments, 'longitude');
        if ($longitude !== null && ($longitude < -180.0 || $longitude > 180.0)) {
            throw new \InvalidArgumentException('longitude: Wert zwischen -180 und 180 erwartet.');
        }

        $destination = new Destination(
            $slug,
            $this->assertLength('name', $this->requiredString($arguments, 'name'), 1, 120),
            $this->assertLength('country', $this->requiredString($arguments, 'country'), 1, 100),
            $this->assertLength('tagline', $this->requiredString($arguments, 'tagline'), 1, 200),
            $this->assertLength('description', $this->requiredString($arguments, 'description'), 1, self::MAX_TEXT_LENGTH),
            $this->assertLength('bestSeason', $this->requiredString($arguments, 'bestSeason'), 1, 120),
            $stayDays ?? 2,
        );

        $destination->setCoordinates($latitude, $longitude);

        $published = $this->optionalBool($arguments, 'published');
        if ($published !== null) {
            $destination->setPublished($published);
        }

        $destination->markManualOverride();
        $this->entityManager->persist($destination);
        $this->entityManager->flush();

        return [
            'destination' => $this->destinationDetail($destination),
            'message' => 'Destination angelegt.',
        ];
    }

    /**
     * @param array<string, mixed> $arguments
     *
     * @return array<string, mixed>
     */
    private function createPlace(array $arguments): array
    {
        $destination = $this->destinationArgument($arguments);
        $name = $this->requiredString($arguments, 'name');
        $category = $this->requiredString($arguments, 'category');
        $description = $this->requiredString($arguments, 'description');

        $place = new Place(
            $destination,
            $this->uniquePlaceSlug($name),
            $this->assertLength('name', $name, 1, 150),
            $this->assertLength('category', $category, 1, 50),
            $this->assertLength('description', $description, 1, self::MAX_TEXT_LENGTH),
            $this->requiredFloat($arguments, 'latitude', -90.0, 90.0),
            $this->requiredFloat($arguments, 'longitude', -180.0, 180.0),
        );

        $openingHours = $this->optionalString($arguments, 'openingHours');
        if ($openingHours !== null && $openingHours !== '') {
            $place->setOpeningHours($this->assertLength('openingHours', $openingHours, 1, 500));
        }

        $website = $this->optionalString($arguments, 'website');
        if ($website !== null && $website !== '') {
            $place->setWebsite($this->assertUrl('website', $website));
        }

        $phone = $this->optionalString($arguments, 'phone');
        if ($phone !== null && $phone !== '') {
            $place->setPhone($this->assertLength('phone', $phone, 1, 100));
        }

        $cuisine = $this->optionalString($arguments, 'cuisine');
        if ($cuisine !== null && $cuisine !== '') {
            $place->setCuisine($this->assertLength('cuisine', $cuisine, 1, 100));
        }

        $priceLevel = $this->optionalString($arguments, 'priceLevel');
        if ($priceLevel !== null && $priceLevel !== '') {
            $place->setPriceLevel($this->assertLength('priceLevel', $priceLevel, 1, 30));
        }

        $visitDuration = $this->optionalInt($arguments, 'visitDurationMinutes');
        if ($visitDuration !== null && $visitDuration > 0) {
            $place->setVisitDurationMinutes($visitDuration);
        }

        $imageChanged = [];
        $this->applyEditorialImage($arguments, $place, $imageChanged);

        $place->markManualOverride();
        $this->entityManager->persist($place);
        $this->entityManager->flush();

        return [
            'id' => $place->getId(),
            'slug' => $place->getSlug(),
            'name' => $place->getName(),
            'destination' => $this->destinationReference($destination),
            'message' => 'Ort angelegt.',
        ];
    }

    /**
     * @param array<string, mixed> $arguments
     *
     * @return array<string, mixed>
     */
    private function createActivity(array $arguments): array
    {
        $destination = $this->destinationArgument($arguments);
        $name = $this->requiredString($arguments, 'name');
        $category = $this->requiredString($arguments, 'category');

        if (!ActivityCategories::isValid($category)) {
            throw new \InvalidArgumentException(sprintf(
                'category: Unbekannte Aktivitäts-Kategorie: %s (gültig: %s)',
                $category,
                implode(', ', ActivityCategories::all()),
            ));
        }

        $activity = new Activity(
            $destination,
            $this->assertLength('name', $name, 1, 150),
            $category,
            $this->requiredFloat($arguments, 'latitude', -90.0, 90.0),
            $this->requiredFloat($arguments, 'longitude', -180.0, 180.0),
        );

        $description = $this->optionalString($arguments, 'description');
        if ($description !== null && $description !== '') {
            $activity->setDescription($this->assertLength('description', $description, 1, self::MAX_TEXT_LENGTH));
        }

        $openingHours = $this->optionalString($arguments, 'openingHours');
        if ($openingHours !== null && $openingHours !== '') {
            $activity->setOpeningHours($this->assertLength('openingHours', $openingHours, 1, 500));
        }

        $website = $this->optionalString($arguments, 'website');
        if ($website !== null && $website !== '') {
            $activity->setWebsite($this->assertUrl('website', $website));
        }

        $imageChanged = [];
        $this->applyEditorialImage($arguments, $activity, $imageChanged);

        $activity->markManualOverride();
        $this->entityManager->persist($activity);
        $this->entityManager->flush();

        return [
            'id' => $activity->getId(),
            'name' => $activity->getName(),
            'destination' => $this->destinationReference($destination),
            'message' => 'Aktivität angelegt.',
        ];
    }

    // ------------------------------------------------------------------
    // Detail- und Summary-Mapper
    // ------------------------------------------------------------------

    /**
     * @return array<string, mixed>
     */
    private function destinationDetail(Destination $destination): array
    {
        return [
            'id' => $destination->getId(),
            'slug' => $destination->getSlug(),
            'name' => $destination->getName(),
            'country' => $destination->getCountry(),
            'tagline' => $destination->getTagline(),
            'description' => $destination->getDescription(),
            'bestSeason' => $destination->getBestSeason(),
            'recommendedStayDays' => $destination->getRecommendedStayDays(),
            'published' => $destination->isPublished(),
            'manualOverride' => $destination->isManualOverride(),
            'latitude' => $destination->getLatitude(),
            'longitude' => $destination->getLongitude(),
            'wikidataId' => $destination->getWikidataId(),
            'website' => $destination->getWebsite(),
            'imageUrl' => $destination->getImageUrl(),
            'infoScore' => $destination->getInfoScore(),
            'lastEnrichedAt' => $destination->getLastEnrichedAt()?->format('Y-m-d\\TH:i:sP'),
            'placeCount' => $this->placeRepository->countForDestination($destination),
            'activityCount' => $this->activityRepository->countForDestination($destination),
            'accommodationCount' => $this->accommodationRepository->countForDestination($destination),
        ];
    }

    /**
     * @return array{id: int|null, slug: string, name: string}
     */
    private function destinationReference(Destination $destination): array
    {
        return [
            'id' => $destination->getId(),
            'slug' => $destination->getSlug(),
            'name' => $destination->getName(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function placeSummary(Place $place): array
    {
        return [
            'id' => $place->getId(),
            'slug' => $place->getSlug(),
            'name' => $place->getName(),
            'category' => $place->getCategory(),
            'cuisine' => $place->getCuisine(),
            'priceLevel' => $place->getPriceLevel(),
            'published' => $place->isPublished(),
            'manualOverride' => $place->isManualOverride(),
            'descriptionPreview' => self::preview($place->getDescription()),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function placeDetail(Place $place): array
    {
        return [
            'id' => $place->getId(),
            'slug' => $place->getSlug(),
            'name' => $place->getName(),
            'category' => $place->getCategory(),
            'description' => $place->getDescription(),
            'latitude' => $place->getLatitude(),
            'longitude' => $place->getLongitude(),
            'openingHours' => $place->getOpeningHours(),
            'website' => $place->getWebsite(),
            'phone' => $place->getPhone(),
            'cuisine' => $place->getCuisine(),
            'priceLevel' => $place->getPriceLevel(),
            'visitDurationMinutes' => $place->getVisitDurationMinutes(),
            'published' => $place->isPublished(),
            'manualOverride' => $place->isManualOverride(),
            'externalId' => $place->getExternalId(),
            'wikidataId' => $place->getWikidataId(),
            'imageUrl' => $place->getImageUrl(),
            'imageAttribution' => $place->getImageAttribution(),
            'imageLicense' => $place->getImageLicense(),
            'descriptionSourceKey' => $place->getDescriptionSourceKey(),
            'destination' => $this->destinationReference($place->getDestination()),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function activitySummary(Activity $activity): array
    {
        return [
            'id' => $activity->getId(),
            'name' => $activity->getName(),
            'category' => $activity->getCategory(),
            'categoryLabel' => ActivityCategories::label($activity->getCategory()),
            'manualOverride' => $activity->isManualOverride(),
            'published' => $activity->isPublished(),
            'likeCount' => $activity->getLikeCount(),
            'descriptionPreview' => self::preview($activity->getDescription() ?? ''),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function activityDetail(Activity $activity): array
    {
        return [
            'id' => $activity->getId(),
            'name' => $activity->getName(),
            'category' => $activity->getCategory(),
            'categoryLabel' => ActivityCategories::label($activity->getCategory()),
            'description' => $activity->getDescription(),
            'openingHours' => $activity->getOpeningHours(),
            'website' => $activity->getWebsite(),
            'latitude' => $activity->getLatitude(),
            'longitude' => $activity->getLongitude(),
            'manualOverride' => $activity->isManualOverride(),
            'published' => $activity->isPublished(),
            'externalId' => $activity->getExternalId(),
            'wikidataId' => $activity->getWikidataId(),
            'imageUrl' => $activity->getImageUrl(),
            'imageAttribution' => $activity->getImageAttribution(),
            'imageLicense' => $activity->getImageLicense(),
            'destination' => $this->destinationReference($activity->getDestination()),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function accommodationSummary(Accommodation $accommodation): array
    {
        return [
            'id' => $accommodation->getId(),
            'name' => $accommodation->getName(),
            'type' => $accommodation->getType(),
            'typeLabel' => AccommodationCategories::LABELS[$accommodation->getType()] ?? $accommodation->getType(),
            'address' => $accommodation->getAddress(),
            'latitude' => $accommodation->getLatitude(),
            'longitude' => $accommodation->getLongitude(),
            'manualOverride' => $accommodation->isManualOverride(),
        ];
    }

    // ------------------------------------------------------------------
    // Hilfsmethoden
    // ------------------------------------------------------------------

    /**
     * @param array<string, mixed> $arguments
     */
    private function destinationArgument(array $arguments): Destination
    {
        $value = $arguments['destination'] ?? null;
        if (is_int($value)) {
            $value = (string) $value;
        }

        if (!is_string($value) || trim($value) === '') {
            throw new \InvalidArgumentException('destination: Slug oder ID der Destination erforderlich.');
        }

        $identifier = trim($value);
        $destination = ctype_digit($identifier)
            ? $this->destinationRepository->find((int) $identifier)
            : $this->destinationRepository->findOneBySlugIncludingUnpublished($identifier);

        if (!$destination instanceof Destination) {
            throw new \RuntimeException(sprintf('Destination nicht gefunden: %s', $identifier));
        }

        return $destination;
    }

    /**
     * @param array<string, mixed> $arguments
     */
    private function idArgument(array $arguments): int
    {
        $value = $arguments['id'] ?? null;

        if (is_int($value) && $value > 0) {
            return $value;
        }

        if (is_string($value) && ctype_digit($value) && (int) $value > 0) {
            return (int) $value;
        }

        throw new \InvalidArgumentException('id: Positive Ganzzahl erforderlich.');
    }

    /**
     * @param array<string, mixed> $arguments
     */
    private function limitArgument(array $arguments): int
    {
        $limit = $this->optionalInt($arguments, 'limit') ?? self::DEFAULT_LIMIT;

        if ($limit < 1 || $limit > self::MAX_LIMIT) {
            throw new \InvalidArgumentException(sprintf('limit: Wert zwischen 1 und %d erwartet.', self::MAX_LIMIT));
        }

        return $limit;
    }

    /**
     * @param array<string, mixed> $arguments
     */
    private function requiredString(array $arguments, string $key): string
    {
        $value = $arguments[$key] ?? null;

        if (!is_string($value) || trim($value) === '') {
            throw new \InvalidArgumentException(sprintf('%s: Nicht-leere Zeichenkette erforderlich.', $key));
        }

        return trim($value);
    }

    /**
     * Liest ein optionales Zeichenketten-Argument. Nicht übergeben oder
     * explizit null bedeuten für Schreib-Tools: Feld unverändert lassen.
     * Eine leere Zeichenkette löscht bei löschbaren Feldern den Wert.
     *
     * @param array<string, mixed> $arguments
     */
    private function optionalString(array $arguments, string $key): ?string
    {
        if (!array_key_exists($key, $arguments)) {
            return null;
        }

        $value = $arguments[$key];

        if ($value === null) {
            return null;
        }

        if (!is_string($value)) {
            throw new \InvalidArgumentException(sprintf('%s: Zeichenkette oder null erwartet.', $key));
        }

        return trim($value);
    }

    /**
     * @param array<string, mixed> $arguments
     */
    private function optionalInt(array $arguments, string $key): ?int
    {
        $value = $this->optionalScalar($arguments, $key);

        if ($value === null) {
            return null;
        }

        if (is_int($value)) {
            return $value;
        }

        if (is_string($value) && ctype_digit(trim($value))) {
            return (int) trim($value);
        }

        throw new \InvalidArgumentException(sprintf('%s: Ganzzahl erwartet.', $key));
    }

    /**
     * @param array<string, mixed> $arguments
     */
    private function optionalBool(array $arguments, string $key): ?bool
    {
        $value = $this->optionalScalar($arguments, $key);

        if ($value === null) {
            return null;
        }

        if (is_bool($value)) {
            return $value;
        }

        throw new \InvalidArgumentException(sprintf('%s: Boolean erwartet.', $key));
    }

    /**
     * @param array<string, mixed> $arguments
     */
    private function optionalFloat(array $arguments, string $key): ?float
    {
        $value = $this->optionalScalar($arguments, $key);

        if ($value === null) {
            return null;
        }

        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        if (is_string($value) && is_numeric(trim($value))) {
            return (float) trim($value);
        }

        throw new \InvalidArgumentException(sprintf('%s: Zahl erwartet.', $key));
    }

    /**
     * @param array<string, mixed> $arguments
     *
     * @return int|string|float|bool|null
     */
    private function optionalScalar(array $arguments, string $key): int|string|float|bool|null
    {
        if (!array_key_exists($key, $arguments)) {
            return null;
        }

        $value = $arguments[$key];

        if ($value === null || is_int($value) || is_string($value) || is_float($value) || is_bool($value)) {
            return $value;
        }

        throw new \InvalidArgumentException(sprintf('%s: Ungültiger Datentyp.', $key));
    }

    /**
     * @param array<string, mixed> $arguments
     */
    private function requiredFloat(array $arguments, string $key, float $min, float $max): float
    {
        $value = $this->optionalFloat($arguments, $key);

        if ($value === null) {
            throw new \InvalidArgumentException(sprintf('%s: Zahl erforderlich.', $key));
        }

        if ($value < $min || $value > $max) {
            throw new \InvalidArgumentException(sprintf('%s: Wert zwischen %s und %s erwartet.', $key, (string) $min, (string) $max));
        }

        return $value;
    }

    private function assertLength(string $key, string $value, int $min, int $max): string
    {
        $length = mb_strlen($value);

        if ($length < $min || $length > $max) {
            throw new \InvalidArgumentException(sprintf(
                '%s: Länge zwischen %d und %d Zeichen erwartet (%d erhalten).',
                $key,
                $min,
                $max,
                $length,
            ));
        }

        return $value;
    }

    private function assertUrl(string $key, string $value): string
    {
        if (preg_match('~^https?://\S+$~i', $value) !== 1) {
            throw new \InvalidArgumentException(sprintf('%s: http(s)-URL erwartet.', $key));
        }

        return $this->assertLength($key, $value, 1, 500);
    }

    /**
     * @return array<int, int> destinationId => Anzahl
     */
    private function countsByDestination(string $table): array
    {
        $rows = $this->entityManager->getConnection()->fetchAllAssociative(
            'SELECT destination_id, COUNT(*) AS cnt FROM '.$table.' GROUP BY destination_id',
        );

        $counts = [];
        foreach ($rows as $row) {
            $destinationId = $row['destination_id'] ?? null;
            $count = $row['cnt'] ?? null;

            if (is_numeric($destinationId) && is_numeric($count)) {
                $counts[(int) $destinationId] = (int) $count;
            }
        }

        return $counts;
    }

    /**
     * Bildpflege für Orte und Aktivitäten: setzt ein frei lizenziertes
     * Bild (mit Pflichtangaben zu Urheber und Lizenz) oder löscht es bei
     * leerer imageUrl.
     *
     * @param array<string, mixed> $arguments
     * @param list<string> $changed
     */
    private function applyEditorialImage(array $arguments, EditorialImageHolder $entity, array &$changed): void
    {
        $imageUrl = $this->optionalString($arguments, 'imageUrl');
        if ($imageUrl === null) {
            return;
        }

        if ($imageUrl === '') {
            $entity->clearImage();
            $changed[] = 'imageUrl';

            return;
        }

        $attribution = $this->optionalString($arguments, 'imageAttribution');
        $license = $this->optionalString($arguments, 'imageLicense');
        if ($attribution === null || $attribution === '' || $license === null || $license === '') {
            throw new \InvalidArgumentException('imageUrl: imageAttribution und imageLicense sind erforderlich.');
        }

        $entity->setImage(
            $this->assertUrl('imageUrl', $imageUrl),
            $this->assertLength('imageAttribution', $attribution, 1, 200),
            $this->assertLength('imageLicense', $license, 1, 100),
        );
        $changed[] = 'imageUrl';
    }

    private function uniquePlaceSlug(string $name): string
    {
        $base = $this->slugger->slug($name, '-', 'de')->lower()->toString();
        $base = mb_substr($base === '' ? 'ort' : $base, 0, 100);
        $base = rtrim($base, '-');
        $base = $base === '' ? 'ort' : $base;

        $slug = $base;
        $suffix = 2;

        while ($this->placeRepository->findOneBy(['slug' => $slug]) !== null) {
            if ($suffix > 50) {
                throw new \RuntimeException('Slug konnte nicht eindeutig erzeugt werden.');
            }
            $slug = $base.'-'.$suffix;
            ++$suffix;
        }

        return $slug;
    }

    private static function preview(string $text): string
    {
        $trimmed = trim($text);

        return mb_strlen($trimmed) > 160
            ? mb_substr($trimmed, 0, 160).'…'
            : $trimmed;
    }
}
