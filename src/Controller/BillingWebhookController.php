<?php

declare(strict_types=1);

namespace App\Controller;

use App\Security\RateLimiter;
use App\Service\Billing\MollieService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * PB-5: oeffentlicher Mollie-Webhook ohne Sitzung und ohne CSRF. Die
 * Zahlung wird niemals aus dem Payload uebernommen, sondern ausschliesslich
 * ueber die Mollie-API geladen und geprueft (MollieService). Synchrone
 * schlanke Verarbeitung; bei Ausfaellen korrigiert app:billing:sync
 * taeglich als Sicherheitsnetz. Die Antwort ist immer 200, damit Mollie
 * keine endlosen Wiederholungen zustellt.
 */
final class BillingWebhookController extends AbstractController
{
    private const int RATE_LIMIT = 60;
    private const int RATE_WINDOW_SECONDS = 60;

    public function __construct(
        private readonly MollieService $mollieService,
        private readonly RateLimiter $rateLimiter,
    ) {
    }

    #[Route('/billing/webhook', name: 'app_billing_webhook', methods: ['POST'])]
    public function webhook(Request $request): Response
    {
        $bucket = 'billing_webhook.' . ($request->getClientIp() ?? 'unknown');
        if (!$this->rateLimiter->allow($bucket, self::RATE_LIMIT, self::RATE_WINDOW_SECONDS)) {
            return new Response('', Response::HTTP_TOO_MANY_REQUESTS);
        }

        $paymentId = trim((string) $request->request->get('id', ''));
        if ($paymentId !== '') {
            $this->mollieService->handleWebhook($paymentId);
        }

        return new Response('', Response::HTTP_OK);
    }
}
