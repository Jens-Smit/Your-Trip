<?php

declare(strict_types=1);

namespace App\Controller;

use App\Geo\DestinationResolver;
use App\Repository\ActivityRepository;
use App\Repository\DestinationRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

final class ActivityController extends AbstractController
{
    public function __construct(
        private readonly ActivityRepository $activityRepository,
        private readonly DestinationRepository $destinationRepository,
        private readonly DestinationResolver $destinationResolver,
    ) {
    }

    #[Route('/activities', name: 'app_activity_index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $query = trim((string) $request->query->get('q', ''));
        $destinationSlug = trim((string) $request->query->get('destination', ''));

        $destination = null;
        if ($destinationSlug !== '') {
            $destination = $this->destinationRepository->findOneBySlug($destinationSlug);
            if ($destination === null) {
                throw new NotFoundHttpException('Destination nicht gefunden.');
            }

            $this->destinationResolver->ensureEnrichment($destination);
        }

        return $this->render('activity/index.html.twig', [
            'activities' => $this->activityRepository->search($query, $destination),
            'query' => $query,
            'destinationSlug' => $destinationSlug,
            'destinations' => $this->destinationRepository->findPublished(),
        ]);
    }
}
