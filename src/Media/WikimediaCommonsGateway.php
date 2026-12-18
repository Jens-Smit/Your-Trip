<?php

declare(strict_types=1);

namespace App\Media;

use App\Media\Contract\DestinationImageGatewayInterface;
use App\Media\Dto\LicensedImage;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Adapter for the Wikimedia Commons API (files on Commons are free content:
 * CC licensed or public domain; the concrete license is returned per file
 * and stored with the attribution). No invented metadata: license and
 * author come from the extmetadata of the file itself.
 */
final class WikimediaCommonsGateway implements DestinationImageGatewayInterface
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly LoggerInterface $logger,
        #[Autowire(env: 'WIKIMEDIA_API_ENDPOINT')]
        private readonly string $endpoint = 'https://commons.wikimedia.org/w/api.php',
    ) {
    }

    public function findImage(string $destinationName, string $country): ?LicensedImage
    {
        $params = [
            'action' => 'query',
            'format' => 'json',
            'generator' => 'search',
            'gsrsearch' => sprintf('%s %s filetype:bitmap', $destinationName, $country),
            'gsrnamespace' => 6,
            'gsrlimit' => 10,
            'prop' => 'imageinfo',
            'iiprop' => 'url|extmetadata',
            'iiurlwidth' => 1200,
        ];

        try {
            $response = $this->httpClient->request('GET', $this->endpoint, [
                'query' => $params,
                'headers' => ['User-Agent' => 'YourTrip/1.0 (contact: info@yourtrip.eu)'],
            ]);
        } catch (TransportExceptionInterface) {
            return null;
        }

        try {
            $raw = $response->getContent(throw: false);
        } catch (TransportExceptionInterface) {
            return null;
        }

        if ($raw === '') {
            return null;
        }

        try {
            /** @var array<string, mixed>|null $decoded */
            $decoded = json_decode($raw, true, 64, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            $this->logger->info('Wikimedia Commons returned invalid JSON.');

            return null;
        }

        $query = is_array($decoded) ? ($decoded['query'] ?? null) : null;
        $pages = is_array($query) ? ($query['pages'] ?? null) : null;
        if (!is_array($pages) || $pages === []) {
            return null;
        }

        foreach ($pages as $page) {
            if (!is_array($page)) {
                continue;
            }

            $imageInfos = $page['imageinfo'] ?? null;
            $imageInfo = is_array($imageInfos) && isset($imageInfos[0]) && is_array($imageInfos[0]) ? $imageInfos[0] : null;
            if ($imageInfo === null) {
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

            return new LicensedImage(
                $thumbUrl,
                trim(sprintf('Bild: %s, Lizenz: %s (via Wikimedia Commons)', $artist !== '' ? $artist : 'Unbekannter Autor', $license)),
                $license,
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
