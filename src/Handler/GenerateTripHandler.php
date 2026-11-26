<?php

declare(strict_types=1);

namespace App\Handler;

use App\Dto\TripPlanningRequest;
use App\Message\GenerateTripMessage;
use App\Repository\DestinationRepository;
use App\Repository\PlaceRepository;
use App\Repository\TripPlanningSessionRepository;
use App\Service\Planning\TripPlanningService;
use App\Service\Trip\TripDraftPersister;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class GenerateTripHandler
{
    public function __construct(
        private readonly TripPlanningSessionRepository $sessionRepository,
        private readonly DestinationRepository $destinationRepository,
        private readonly PlaceRepository $placeRepository,
        private readonly TripPlanningService $planningService,
        private readonly TripDraftPersister $draftPersister,
        private readonly EntityManagerInterface $entityManager,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function __invoke(GenerateTripMessage $message): void
    {
        $session = $this->sessionRepository->findOneByToken($message->sessionToken);
        if ($session === null) {
            $this->logger->warning('GenerateTripMessage for unknown session.', ['token' => $message->sessionToken]);

            return;
        }

        if ($session->getTrip() !== null) {
            return;
        }

        $destination = $this->destinationRepository->findOneBySlug($session->getDestinationSlug());
        if ($destination === null) {
            $session->setStatus('failed');
            $this->entityManager->flush();

            return;
        }

        $places = $this->placeRepository->findByDestination($destination);
        $request = $this->buildRequest($session->getPayload());
        $request->destinationSlug = $destination->getSlug();

        try {
            $result = $this->planningService->createDraft($destination, $request, $places);
        } catch (\Throwable $exception) {
            $this->logger->error('Trip draft generation failed.', ['exception' => $exception->getMessage()]);
            $session->setStatus('failed');
            $this->entityManager->flush();

            return;
        }

        $trip = $this->draftPersister->persistDraft(
            $result['draft'],
            sprintf('Reise nach %s', $destination->getName()),
            $session->getPayload(),
            $places,
        );
        $trip->setDestination($destination);

        $session->setTrip($trip);
        $session->setWarnings($result['warnings']);
        $session->setStatus('completed');
        $this->entityManager->flush();
    }

    /** @param array<string, mixed> $payload */
    private function buildRequest(array $payload): TripPlanningRequest
    {
        $request = new TripPlanningRequest();
        $request->startDate = isset($payload['startDate']) && is_string($payload['startDate']) && $payload['startDate'] !== ''
            ? new \DateTimeImmutable($payload['startDate'], new \DateTimeZone('UTC'))
            : null;
        $request->endDate = isset($payload['endDate']) && is_string($payload['endDate']) && $payload['endDate'] !== ''
            ? new \DateTimeImmutable($payload['endDate'], new \DateTimeZone('UTC'))
            : null;
        $request->adults = is_int($payload['adults'] ?? null) ? $payload['adults'] : 2;
        $request->children = is_int($payload['children'] ?? null) ? $payload['children'] : 0;
        $request->interests = isset($payload['interests']) && is_array($payload['interests'])
            ? array_values(array_filter($payload['interests'], is_string(...)))
            : [];
        $request->notes = is_string($payload['notes'] ?? null) ? $payload['notes'] : null;
        $request->budgetTotalMinor = is_int($payload['budgetTotalMinor'] ?? null) ? $payload['budgetTotalMinor'] : null;
        $request->currency = is_string($payload['currency'] ?? null) ? $payload['currency'] : 'EUR';
        $request->mobility = is_string($payload['mobility'] ?? null) ? $payload['mobility'] : TripPlanningRequest::MOBILITY_PUBLIC;

        return $request;
    }
}
