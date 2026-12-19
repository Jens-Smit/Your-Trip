<?php

declare(strict_types=1);

namespace App\Controller;

use App\Geo\DestinationResolver;
use App\Repository\ActivityRepository;
use App\Repository\DestinationRepository;
use App\Tourism\ActivityCategories;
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
        $category = trim((string) $request->query->get('category', ''));

        if ($category !== '' && !ActivityCategories::isValid($category)) {
            $category = '';
        }

        $destination = null;
        $enrichmentTriggered = false;
        if ($destinationSlug !== '') {
            $destination = $this->destinationRepository->findOneBySlug($destinationSlug);
            if ($destination === null) {
                throw new NotFoundHttpException('Destination nicht gefunden.');
            }

            $this->destinationResolver->ensureEnrichment($destination);
            $enrichmentTriggered = true;
        } elseif ($query !== '') {
            $queryDestination = $this->destinationRepository->findOneByName($query);
            if ($queryDestination !== null) {
                $this->destinationResolver->ensureEnrichment($queryDestination);
                $enrichmentTriggered = true;
            }
        }

        return $this->render('activity/index.html.twig', [
            'activities' => $this->activityRepository->search($query, $destination, $category !== '' ? $category : null),
            'query' => $query,
            'destinationSlug' => $destinationSlug,
            'category' => $category,
            'enrichmentTriggered' => $enrichmentTriggered,
            'destinations' => $this->destinationRepository->findPublished(),
            'categoryLabels' => ActivityCategories::labels(),
            'usedCategories' => $this->activityRepository->findUsedCategories($destination),
        ]);
    }
}
