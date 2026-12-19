<?php

declare(strict_types=1);

namespace App\Tourism;

use App\Entity\Destination;
use App\Exception\GeoImportException;
use App\Tourism\Contract\TourismDataGatewayInterface;
use App\Tourism\Dto\AccommodationRecord;
use App\Tourism\Dto\ActivityRecord;
use App\Tourism\Dto\PoiRecord;
use App\Tourism\Dto\TransitStopRecord;
use Psr\Log\LoggerInterface;

final class FallbackTourismDataGateway implements TourismDataGatewayInterface
{
    private const int PRIMARY_COOLDOWN_SECONDS = 300;

    private ?int $primaryRetryAfter = null;

    public function __construct(
        private readonly TourismDataGatewayInterface $primary,
        private readonly TourismDataGatewayInterface $fallback,
        private readonly LoggerInterface $logger,
    ) {
    }

    /** @return list<PoiRecord> */
    public function findPointsOfInterest(Destination $destination, int $limit): array
    {
        return $this->execute(
            'points_of_interest',
            fn (): array => $this->primary->findPointsOfInterest($destination, $limit),
            fn (): array => $this->fallback->findPointsOfInterest($destination, $limit),
        );
    }

    /** @return list<AccommodationRecord> */
    public function findAccommodations(Destination $destination, int $limit): array
    {
        return $this->execute(
            'accommodations',
            fn (): array => $this->primary->findAccommodations($destination, $limit),
            fn (): array => $this->fallback->findAccommodations($destination, $limit),
        );
    }

    /** @return list<ActivityRecord> */
    public function findActivities(Destination $destination, int $limit): array
    {
        return $this->execute(
            'activities',
            fn (): array => $this->primary->findActivities($destination, $limit),
            fn (): array => $this->fallback->findActivities($destination, $limit),
        );
    }

    /** @return list<PoiRecord> */
    public function findGastronomy(Destination $destination, int $limit): array
    {
        return $this->execute(
            'gastronomy',
            fn (): array => $this->primary->findGastronomy($destination, $limit),
            fn (): array => $this->fallback->findGastronomy($destination, $limit),
        );
    }

    /** @return list<TransitStopRecord> */
    public function findTransitStops(Destination $destination, int $limit): array
    {
        return $this->execute(
            'transit_stops',
            fn (): array => $this->primary->findTransitStops($destination, $limit),
            fn (): array => $this->fallback->findTransitStops($destination, $limit),
        );
    }

    /**
     * @template T
     *
     * @param callable(): T $primaryCall
     * @param callable(): T $fallbackCall
     *
     * @return T
     */
    private function execute(string $operation, callable $primaryCall, callable $fallbackCall): mixed
    {
        if ($this->primaryRetryAfter === null || time() >= $this->primaryRetryAfter) {
            try {
                $result = $primaryCall();
                $this->primaryRetryAfter = null;

                return $result;
            } catch (GeoImportException $exception) {
                $this->primaryRetryAfter = time() + self::PRIMARY_COOLDOWN_SECONDS;
                $this->logger->warning('Primary tourism lookup failed; using Photon fallback.', [
                    'operation' => $operation,
                    'exception' => $exception::class,
                ]);
            }
        }

        try {
            return $fallbackCall();
        } catch (GeoImportException $exception) {
            $this->logger->warning('Photon tourism lookup failed.', [
                'operation' => $operation,
                'exception' => $exception::class,
            ]);

            throw $exception;
        }
    }
}
