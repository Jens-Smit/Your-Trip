<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\PlaceRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

final class PlaceController extends AbstractController
{
    public function __construct(
        private readonly PlaceRepository $placeRepository,
    ) {
    }

    #[Route('/places/{slug}', name: 'app_place_show', requirements: ['slug' => '[a-z0-9-]+'], methods: ['GET'])]
    public function show(string $slug): Response
    {
        $place = $this->placeRepository->findOneBySlug($slug);
        if ($place === null) {
            throw new NotFoundHttpException('Ort nicht gefunden.');
        }

        return $this->render('place/show.html.twig', [
            'place' => $place,
        ]);
    }
}
