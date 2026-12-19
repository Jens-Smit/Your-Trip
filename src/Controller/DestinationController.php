<?php

declare(strict_types=1);

namespace App\Controller;

use App\Exception\GeoImportException;
use App\Geo\DestinationResolver;
use App\Media\DestinationImageService;
use App\Repository\ActivityRepository;
use App\Repository\AffiliateOfferRepository;
use App\Repository\DestinationRepository;
use App\Repository\PlaceRepository;
use App\Security\RateLimiter;
use App\Tourism\ActivityCategories;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

final class DestinationController extends AbstractController
{
    private const int LOOKUP_LIMIT = 20;
    private const int LOOKUP_WINDOW_SECONDS = 3600;

    public function __construct(
        private readonly DestinationRepository $destinationRepository,
        private readonly PlaceRepository $placeRepository,
        private readonly AffiliateOfferRepository $affiliateOfferRepository,
        private readonly ActivityRepository $activityRepository,
        private readonly DestinationImageService $imageService,
        private readonly DestinationResolver $destinationResolver,
        private readonly RateLimiter $rateLimiter,
    ) {
    }

    #[Route('/destinations', name: 'app_destination_index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $query = trim((string) $request->query->get('q', ''));
        $country = trim((string) $request->query->get('country', ''));

        $destinations = $this->destinationRepository->searchPublished($query, $country);

        $resolvedViaApi = false;
        $lookupUnavailable = false;
        if ($destinations === [] && $query !== '' && $country === '') {
            $bucket = 'destination_search.' . ($request->getClientIp() ?? 'unknown');
            if ($this->rateLimiter->allow($bucket, self::LOOKUP_LIMIT, self::LOOKUP_WINDOW_SECONDS)) {
                try {
                    $resolved = $this->destinationResolver->resolve($query);
                } catch (GeoImportException) {
                    // z. B. GeoNames nicht konfiguriert/erreichbar: die Suche
                    // zeigt das lokale Ergebnis, statt mit einem 500-Fehler
                    // abzubrechen; der Hinweis macht die Ursache transparent.
                    $resolved = null;
                    $lookupUnavailable = true;
                }
                if ($resolved !== null && $resolved->isPublished()) {
                    $destinations = [$resolved];
                    $resolvedViaApi = true;
                }
            }
        }

        foreach ($destinations as $destination) {
            $this->destinationResolver->ensureEnrichment($destination);
        }

        $this->imageService->decorate($destinations);

        $activityCounts = [];
        foreach ($destinations as $destination) {
            $activityCounts[$destination->getSlug()] = $this->activityRepository->countForDestination($destination);
        }

        return $this->render('destination/index.html.twig', [
            'destinations' => $destinations,
            'query' => $query,
            'country' => $country,
            'countries' => $this->destinationRepository->findPublishedCountries(),
            'resolvedViaApi' => $resolvedViaApi,
            'lookupUnavailable' => $lookupUnavailable,
            'activityCounts' => $activityCounts,
        ]);
    }

    #[Route('/destinations/{slug}', name: 'app_destination_show', requirements: ['slug' => '[a-z0-9-]+'], methods: ['GET'])]
    public function show(string $slug): Response
    {
        $destination = $this->destinationRepository->findOneBySlug($slug);
        if ($destination === null) {
            throw new NotFoundHttpException('Destination nicht gefunden.');
        }

        $this->destinationResolver->ensureEnrichment($destination);
        $this->imageService->decorate([$destination]);

        return $this->render('destination/show.html.twig', [
            'destination' => $destination,
            'places' => $this->placeRepository->findByDestination($destination),
            'activities' => $this->activityRepository->findByDestinationOrderedByName($destination),
            'affiliateOffers' => $this->affiliateOfferRepository->findAdvertisedForDestination($destination),
            'categoryLabels' => ActivityCategories::labels(),
            'usedCategories' => $this->activityRepository->findUsedCategories($destination),
        ]);
    }
}
