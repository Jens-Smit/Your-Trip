<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\AffiliateClick;
use App\Exception\UnsafeAffiliateRedirectException;
use App\Repository\AffiliateClickRepository;
use App\Repository\AffiliateOfferRepository;
use App\Security\RateLimiter;
use App\Service\Affiliate\AffiliateRedirectResolver;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

final class AffiliateController extends AbstractController
{
    private const int RATE_LIMIT = 60;
    private const int RATE_WINDOW_SECONDS = 3600;

    public function __construct(
        private readonly AffiliateOfferRepository $offerRepository,
        private readonly AffiliateClickRepository $clickRepository,
        private readonly AffiliateRedirectResolver $redirectResolver,
        private readonly RateLimiter $rateLimiter,
    ) {
    }

    #[Route('/out/affiliate/{id}', name: 'app_affiliate_out', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function out(int $id, Request $request): RedirectResponse
    {
        $bucket = 'affiliate_out.'.($request->getClientIp() ?? 'unknown');
        if (!$this->rateLimiter->allow($bucket, self::RATE_LIMIT, self::RATE_WINDOW_SECONDS)) {
            throw new NotFoundHttpException('Angebot nicht verfuegbar.');
        }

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
