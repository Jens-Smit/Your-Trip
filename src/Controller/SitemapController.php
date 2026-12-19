<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\DestinationRepository;
use Symfony\Component\HttpFoundation\Response;

/**
 * AP-11: SEO basics - XML sitemap with the public entry pages and all
 * published destinations.
 */
final class SitemapController extends AbstractController
{
    public function __construct(
        private readonly DestinationRepository $destinationRepository,
    ) {
    }

    #[\Symfony\Component\Routing\Attribute\Route('/robots.txt', name: 'app_robots_txt', methods: ['GET'])]
    public function robotsTxt(): Response
    {
        $projectDir = $this->getParameter('kernel.project_dir');
        $file = (is_string($projectDir) ? $projectDir : '').'/public/robots.txt';
        $content = is_file($file) ? (string) file_get_contents($file) : '';

        return new Response($content, 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }

    #[\Symfony\Component\Routing\Attribute\Route('/sitemap.xml', name: 'app_sitemap', methods: ['GET'])]
    public function sitemap(): Response
    {
        $urls = [
            ['loc' => $this->generateUrl('app_home')],
            ['loc' => $this->generateUrl('app_destination_index')],
            ['loc' => $this->generateUrl('app_activity_index')],
            ['loc' => $this->generateUrl('app_pricing')],
            ['loc' => $this->generateUrl('app_login')],
            ['loc' => $this->generateUrl('app_register')],
            ['loc' => $this->generateUrl('app_legal')],
        ];

        foreach ($this->destinationRepository->findPublished() as $destination) {
            $urls[] = ['loc' => $this->generateUrl('app_destination_show', ['slug' => $destination->getSlug()])];
        }

        $xml = new \SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"/>');
        foreach ($urls as $url) {
            $entry = $xml->addChild('url');
            $entry->addChild('loc', $url['loc']);
        }

        $response = new Response((string) $xml->asXML(), 200, ['Content-Type' => 'application/xml; charset=utf-8']);
        $response->headers->set('Cache-Control', 'public, max-age=3600');

        return $response;
    }
}
