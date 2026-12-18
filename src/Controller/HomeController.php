<?php

declare(strict_types=1);

namespace App\Controller;

use App\Media\DestinationImageService;
use App\Repository\DestinationRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    public function __construct(
        private readonly DestinationRepository $destinationRepository,
        private readonly DestinationImageService $imageService,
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
            'destinations' => $destinations,
        ]);
    }
}
