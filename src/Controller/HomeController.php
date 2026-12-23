<?php

declare(strict_types=1);

namespace App\Controller;

use App\Media\DestinationImageService;
use App\Repository\DestinationRepository;
use App\Service\Map\DestinationMapService;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    /** Start page: number of cards in the "Beliebte Reiseziele" grid. */
    private const int POPULAR_DESTINATION_LIMIT = 12;

    public function __construct(
        private readonly DestinationRepository $destinationRepository,
        private readonly DestinationImageService $imageService,
        private readonly DestinationMapService $destinationMapService,
    ) {
    }

    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function index(): Response
    {
        $destinations = $this->destinationRepository->findPublished();

        try {
            $this->imageService->fetchAsync($destinations);
        } catch (\Throwable) {
            // The start page must never fail because of an image lookup.
        }

        return $this->render('home/index.html.twig', [
            'destinations' => array_slice($destinations, 0, self::POPULAR_DESTINATION_LIMIT),
            'mapDestinations' => $this->destinationMapService->buildMarkers($destinations),
        ]);
    }
}
