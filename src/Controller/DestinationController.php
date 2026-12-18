<?php

declare(strict_types=1);

namespace App\Controller;

use App\Media\DestinationImageService;
use App\Repository\ActivityRepository;
use App\Repository\AffiliateOfferRepository;
use App\Repository\DestinationRepository;
use App\Repository\PlaceRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

final class DestinationController extends AbstractController
{
    public function __construct(
        private readonly DestinationRepository $destinationRepository,
        private readonly PlaceRepository $placeRepository,
        private readonly AffiliateOfferRepository $affiliateOfferRepository,
        private readonly ActivityRepository $activityRepository,
        private readonly DestinationImageService $imageService,
    ) {
    }

    #[Route('/destinations', name: 'app_destination_index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $query = trim((string) $request->query->get('q', ''));
        $country = trim((string) $request->query->get('country', ''));

        $destinations = $this->destinationRepository->searchPublished($query, $country);
        $this->imageService->decorate($destinations);

        return $this->render('destination/index.html.twig', [
            'destinations' => $destinations,
            'query' => $query,
            'country' => $country,
            'countries' => $this->destinationRepository->findPublishedCountries(),
        ]);
    }

    #[Route('/destinations/{slug}', name: 'app_destination_show', requirements: ['slug' => '[a-z0-9-]+'], methods: ['GET'])]
    public function show(string $slug): Response
    {
        $destination = $this->destinationRepository->findOneBySlug($slug);
        if ($destination === null) {
            throw new NotFoundHttpException('Destination nicht gefunden.');
        }

        $this->imageService->decorate([$destination]);

        return $this->render('destination/show.html.twig', [
            'destination' => $destination,
            'places' => $this->placeRepository->findByDestination($destination),
            'activities' => $this->activityRepository->findByDestinationOrderedByName($destination),
            'affiliateOffers' => $this->affiliateOfferRepository->findAdvertisedForDestination($destination),
        ]);
    }
}
