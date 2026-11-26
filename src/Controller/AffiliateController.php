<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\AffiliateClick;
use App\Exception\UnsafeAffiliateRedirectException;
use App\Repository\AffiliateClickRepository;
use App\Repository\AffiliateOfferRepository;
use App\Service\Affiliate\AffiliateRedirectResolver;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

final class AffiliateController extends AbstractController
{
    public function __construct(
        private readonly AffiliateOfferRepository $offerRepository,
        private readonly AffiliateClickRepository $clickRepository,
        private readonly AffiliateRedirectResolver $redirectResolver,
    ) {
    }

    #[Route('/out/affiliate/{id}', name: 'app_affiliate_out', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function out(int $id): RedirectResponse
    {
        $offer = $this->offerRepository->findActive($id);
        if ($offer === null) {
            throw new NotFoundHttpException('Angebot nicht gefunden.');
        }

        try {
            $targetUrl = $this->redirectResolver->resolveTargetUrl($offer);
        } catch (UnsafeAffiliateRedirectException) {
            throw new NotFoundHttpException('Angebot nicht verfuegbar.');
        }

        $this->clickRepository->save(new AffiliateClick($offer, new \DateTimeImmutable('now', new \DateTimeZone('UTC'))));

        return $this->redirect($targetUrl);
    }
}
