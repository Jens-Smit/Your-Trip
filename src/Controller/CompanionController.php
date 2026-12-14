<?php

declare(strict_types=1);

namespace App\Controller;

use App\AI\CompanionAgentInterface;
use App\Entity\Trip;
use App\Repository\TripRepository;
use App\Security\RateLimiter;
use App\Security\TripVoter;
use App\Service\Billing\PremiumService;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use App\Entity\User;

final class CompanionController extends AbstractController
{
    private const int QUESTION_MIN_LENGTH = 4;
    private const int QUESTION_MAX_LENGTH = 500;
    private const int RATE_WINDOW_SECONDS = 86400;

    public function __construct(
        private readonly TripRepository $tripRepository,
        private readonly CompanionAgentInterface $companionAgent,
        private readonly RateLimiter $rateLimiter,
        private readonly PremiumService $premiumService,
        private readonly LoggerInterface $logger,
    ) {
    }

    #[Route('/trips/{id}/companion', name: 'app_trip_companion', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function ask(int $id, Request $request, #[CurrentUser] ?User $user): Response
    {
        $trip = $this->tripRepository->find($id);
        if (!$trip instanceof Trip) {
            throw new NotFoundHttpException('Reise nicht gefunden.');
        }

        $this->denyAccessUnlessGranted(TripVoter::VIEW, $trip);
        $this->assertCsrfTokenValid('trip_companion', (string) $request->request->get('_token', ''));

        // PB-6: parameterisiertes Companion-Limit - Free-Tier 20 Fragen je
        // Tag (je Konto, sonst je IP), Premium unbegrenzt.
        $bucket = 'companion.' . ($user?->getId() ?? $request->getClientIp() ?? 'unknown');
        $limit = $this->premiumService->companionDailyLimit($user);
        if ($limit !== null && !$this->rateLimiter->allow($bucket, $limit, self::RATE_WINDOW_SECONDS)) {
            $this->addFlash('error', 'Zu viele Anfragen. Bitte versuche es spaeter erneut.');

            return $this->redirectToRoute('app_trip_show', ['id' => $id]);
        }

        $question = trim((string) $request->request->get('question', ''));
        if (mb_strlen($question) < self::QUESTION_MIN_LENGTH) {
            $this->addFlash('error', 'Bitte stelle eine Frage.');

            return $this->redirectToRoute('app_trip_show', ['id' => $id]);
        }

        if (mb_strlen($question) > self::QUESTION_MAX_LENGTH) {
            $this->addFlash('error', 'Die Frage ist zu lang. Bitte beschraenke dich auf 500 Zeichen.');

            return $this->redirectToRoute('app_trip_show', ['id' => $id]);
        }

        try {
            $answer = $this->companionAgent->answer($question, $this->buildContext($trip));
        } catch (\Throwable $exception) {
            $this->logger->warning('Companion agent call failed.', ['exception' => $exception->getMessage()]);
            $this->addFlash('error', 'Der Reiseassistent ist derzeit nicht verfuegbar.');

            return $this->redirectToRoute('app_trip_show', ['id' => $id]);
        }

        $this->addFlash('companion_answer', $answer);

        return $this->redirectToRoute('app_trip_show', ['id' => $id]);
    }

    private function buildContext(Trip $trip): string
    {
        $lines = [
            sprintf('Trip: %s', $trip->getTitle()),
            sprintf('Status: %s', $trip->getStatus()),
            sprintf('Travellers: %d adults, %d children', $trip->getAdults(), $trip->getChildren()),
        ];

        foreach ($trip->getDays() as $day) {
            $lines[] = sprintf('Day %d:', $day->getDayIndex());
            foreach ($day->getActivities() as $activity) {
                $lines[] = sprintf(
                    '  %02d:%02d-%02d:%02d %s%s',
                    intdiv($activity->getStartMinutes(), 60),
                    $activity->getStartMinutes() % 60,
                    intdiv($activity->getEndMinutes(), 60),
                    $activity->getEndMinutes() % 60,
                    $activity->getTitle(),
                    $activity->getPlace() !== null ? sprintf(' (bei %s)', $activity->getPlace()->getName()) : '',
                );
            }
        }

        return implode("\n", $lines);
    }
}
