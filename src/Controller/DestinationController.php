<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\AffiliateOfferRepository;
use App\Repository\DestinationRepository;
use App\Repository\PlaceRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

final class DestinationController extends AbstractController
{
    public function __construct(
        private readonly DestinationRepository $destinationRepository,
        private readonly PlaceRepository $placeRepository,
        private readonly AffiliateOfferRepository $affiliateOfferRepository,
    ) {
    }

    #[Route('/destinations', name: 'app_destination_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('destination/index.html.twig', [
            'destinations' => $this->destinationRepository->findPublished(),
        ]);
    }

    #[Route('/destinations/{slug}', name: 'app_destination_show', requirements: ['slug' => '[a-z0-9-]+'], methods: ['GET'])]
    public function show(string $slug): Response
    {
        $destination = $this->destinationRepository->findOneBySlug($slug);
        if ($destination === null) {
            throw new NotFoundHttpException('Destination nicht gefunden.');
        }

        return $this->render('destination/show.html.twig', [
            'destination' => $destination,
            'places' => $this->placeRepository->findByDestination($destination),
            'affiliateOffers' => $this->affiliateOfferRepository->findAdvertisedForDestination($destination),
        ]);
    }
}
