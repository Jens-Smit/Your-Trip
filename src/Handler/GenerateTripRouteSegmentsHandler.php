<?php

declare(strict_types=1);

namespace App\Handler;

use App\Message\GenerateTripRouteSegmentsMessage;
use App\Repository\TripRepository;
use App\Service\Trip\TripRouteSegmentService;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

/**
 * RI-7: rebuilds the route segments of a trip outside the render path.
 * Failures never break the trip display (air-line fallback stays).
 */
#[AsMessageHandler]
final class GenerateTripRouteSegmentsHandler
{
    public function __construct(
        private readonly TripRepository $tripRepository,
        private readonly TripRouteSegmentService $segmentService,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function __invoke(GenerateTripRouteSegmentsMessage $message): void
    {
        $trip = $this->tripRepository->find($message->tripId);
        if ($trip === null) {
            $this->logger->info('GenerateTripRouteSegmentsMessage for unknown trip.', ['tripId' => $message->tripId]);

            return;
        }

        $this->segmentService->regenerateForTrip($trip);
    }
}
