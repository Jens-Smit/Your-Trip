<?php

declare(strict_types=1);

namespace App\Service\Affiliate;

use App\Affiliate\AffiliateAdapterRegistry;
use App\Affiliate\AffiliateLinkGenerator;
use App\Entity\Accommodation;
use App\Entity\AffiliateOffer;
use App\Entity\AffiliatePartner;
use App\Entity\Destination;
use App\Entity\TripLodging;
use App\Repository\AffiliateOfferRepository;
use Psr\Log\LoggerInterface;

/**
 * Matches accommodations with affiliate offers of activated partners and
 * generates the affiliate link where the partner supports it. Matching is
 * strictly optional: missing partners or offers never block the
 * destination display or enrichment, all failures are logged and skipped.
 */
final class AccommodationOfferMatcher
{
    public function __construct(
        private readonly AffiliateOfferRepository $offerRepository,
        private readonly AffiliateAdapterRegistry $adapterRegistry,
        private readonly AffiliateLinkGenerator $linkGenerator,
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * RI-9: read-side matching for a lodging taken over into the trip plan.
     * Never mutates offers; display only for advertised offers of active
     * partners (existing lifecycle).
     */
    public function matchForLodging(TripLodging $lodging): ?AffiliateOffer
    {
        $trip = $lodging->getTrip();
        $destination = $trip->getDestination();

        if ($destination === null) {
            return null;
        }

        return $this->findForAccommodation($lodging->getAccommodation(), $destination);
    }

    /**
     * Attaches the best matching active accommodation offer to the given
     * accommodation and (re)generates its affiliate link if possible.
     */
    public function match(Accommodation $accommodation, Destination $destination): ?AffiliateOffer
    {
        $offer = $this->findForAccommodation($accommodation, $destination);

        if ($offer === null) {
            return null;
        }

        $offer->setAccommodation($accommodation);

        if ($offer->getAffiliateUrl() === null && $this->partnerSupportsLinks($offer)) {
            try {
                $this->linkGenerator->generateForOffer($offer, sprintf('dest_%d', (int) $destination->getId()));
            } catch (\Throwable $exception) {
                $this->logger->info('Affiliate link generation skipped for accommodation.', [
                    'accommodation' => $accommodation->getExternalId(),
                    'exception' => $exception->getMessage(),
                ]);
            }
        }

        return $offer;
    }

    private function partnerSupportsLinks(AffiliateOffer $offer): bool
    {
        $partner = $offer->getPartner();

        return $partner->getLinkMode() !== AffiliatePartner::LINK_MODE_MANUAL
            && $this->adapterRegistry->find($partner->getNetwork()) !== null;
    }

    private function findForAccommodation(Accommodation $accommodation, Destination $destination): ?AffiliateOffer
    {
        foreach ($this->offerRepository->findAdvertisedForDestination($destination, 50) as $candidate) {
            if ($candidate->getCategory() !== AffiliateOffer::CATEGORY_ACCOMMODATION) {
                continue;
            }

            $existing = $candidate->getAccommodation();
            if ($existing !== null && $existing->getId() !== $accommodation->getId()) {
                continue;
            }

            return $candidate;
        }

        return null;
    }
}
