<?php

declare(strict_types=1);

namespace App\Media;

use App\Media\Contract\DestinationImageGatewayInterface;
use App\Media\Dto\LicensedImage;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Adapter for the Wikimedia Commons API (files on Commons are free content:
 * CC licensed or public domain; the concrete license is returned per file
 * and stored with the attribution). No invented metadata: license and
 * author come from the extmetadata of the file itself.
 *
 * Lookup strategies: concrete file title (e.g. Wikidata P18), geo search
 * around the destination coordinates, category files (e.g. Wikidata P373)
 * and the text search as last resort.
 */
final class WikimediaCommonsGateway implements DestinationImageGatewayInterface
{
    private const string USER_AGENT = 'YourTrip/1.0 (contact: info@yourtrip.eu)';

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly LoggerInterface $logger,
        private readonly string $endpoint = 'https://commons.wikimedia.org/w/api.php',
    ) {
    }

    public function findImage(string $destinationName, string $country): ?LicensedImage
    {
        $pages = $this->query([
            'generator' => 'search',
            'gsrsearch' => sprintf('%s %s filetype:bitmap', $destinationName, $country),
            'gsrnamespace' => 6,
            'gsrlimit' => 10,
        ]);

        return $this->firstLicensedImage($pages);
    }

    public function findImageByFileTitle(string $fileTitle): ?LicensedImage
    {
        $title = trim($fileTitle);

        if ($title === '') {
            return null;
        }

        $pages = $this->query([
            'titles' => str_starts_with($title, 'File:') ? $title : sprintf('File:%s', $title),
        ]);

        return $this->firstLicensedImage($pages);
    }

    public function findImageByCoordinates(float $latitude, float $longitude): ?LicensedImage
    {
        $pages = $this->query([
            'generator' => 'geosearch',
            'ggscoord' => sprintf('%.6f|%.6f', $latitude, $longitude),
            'ggsradius' => 10000,
            'ggsnamespace' => 6,
            'ggslimit' => 50,
            'ggsprimary' => 'primary',
        ]);

        return $this->firstLicensedImage($pages, requireBitmap: true);
    }

    public function findImageByCommonsCategory(string $category): ?LicensedImage
    {
        $categoryName = trim(trim($category), ':');
        $categoryName = preg_replace('/^Category:/i', '', $categoryName) ?? $categoryName;

        if ($categoryName === '') {
            return null;
        }

        $pages = $this->query([
            'generator' => 'categorymembers',
            'gcmtitle' => sprintf('Category:%s', $categoryName),
            'gcmtype' => 'file',
            'gcmlimit' => 50,
        ]);

        return $this->firstLicensedImage($pages, requireBitmap: true);
    }

    /**
     * @param array<string, mixed> $params
     *
     * @return list<array<string, mixed>>
     */
    private function query(array $params): array
    {
        $params += [
            'action' => 'query',
            'format' => 'json',
            'prop' => 'imageinfo',
            'iiprop' => 'url|extmetadata|mime',
            'iiurlwidth' => 1200,
        ];

        try {
            $response = $this->httpClient->request('GET', $this->endpoint, [
                'query' => $params,
                'timeout' => 5,
                'headers' => ['User-Agent' => self::USER_AGENT],
            ]);
            $raw = $response->getContent(throw: false);
        } catch (\Throwable $exception) {
            // Jede Transport-/Konfigurationsursache: die Seite läuft ohne Bild weiter.
            $this->logger->info('Wikimedia Commons request failed.', ['exception' => $exception->getMessage()]);

            return [];
        }

        if ($raw === '') {
            return [];
        }

        try {
            /** @var array<string, mixed>|null $decoded */
            $decoded = json_decode($raw, true, 64, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            $this->logger->info('Wikimedia Commons returned invalid JSON.');

            return [];
        }

        $query = is_array($decoded) ? ($decoded['query'] ?? null) : null;
        $pages = is_array($query) ? ($query['pages'] ?? null) : null;

        if (!is_array($pages)) {
            return [];
        }

        /** @var list<array<string, mixed>> $result */
        $result = array_values(array_filter($pages, 'is_array'));

        return $result;
    }

    /**
     * Picks the first page with a usable, freely licensed image.
     *
     * @param list<array<string, mixed>> $pages
     */
    private function firstLicensedImage(array $pages, bool $requireBitmap = false): ?LicensedImage
    {
        foreach ($pages as $page) {
            $imageInfos = $page['imageinfo'] ?? null;
            $imageInfo = is_array($imageInfos) && isset($imageInfos[0]) && is_array($imageInfos[0]) ? $imageInfos[0] : null;

            if ($imageInfo === null) {
                continue;
            }

            if ($requireBitmap && is_string($imageInfo['mime'] ?? null) && !str_starts_with($imageInfo['mime'], 'image/')) {
                continue;
            }

            $thumbUrl = $imageInfo['thumburl'] ?? ($imageInfo['url'] ?? null);

            if (!is_string($thumbUrl) || $thumbUrl === '') {
                continue;
            }

            $metadataRaw = $imageInfo['extmetadata'] ?? null;
            $metadata = is_array($metadataRaw) ? $metadataRaw : [];
            $license = $this->metadataValue($metadata, 'LicenseShortName');
            $artist = $this->metadataValue($metadata, 'Artist');

            if ($license === '') {
                continue;
            }

            $pageTitle = is_string($page['title'] ?? null) ? $page['title'] : null;

            return new LicensedImage(
                $thumbUrl,
                trim(sprintf('Bild: %s, Lizenz: %s (via Wikimedia Commons)', $artist !== '' ? $artist : 'Unbekannter Autor', $license)),
                $license,
                $pageTitle,
            );
        }

        return null;
    }

    /** @param array<string, mixed> $metadata */
    private function metadataValue(array $metadata, string $key): string
    {
        $entry = $metadata[$key] ?? null;
        $value = is_array($entry) ? ($entry['value'] ?? null) : null;

        return is_string($value) ? trim(strip_tags($value)) : '';
    }
}
