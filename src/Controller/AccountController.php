<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\User;
use App\Repository\TripPlanningSessionRepository;
use App\Repository\TripRepository;
use App\Repository\UserRepository;
use App\Security\RateLimiter;
use App\Security\UserTokenService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Self-service account functions: overview, e-mail (re-)verification,
 * GDPR-style data export and verified account deletion.
 */
#[IsGranted('ROLE_USER')]
final class AccountController extends AbstractController
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly TripRepository $tripRepository,
        private readonly UserTokenService $tokenService,
        private readonly RateLimiter $rateLimiter,
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    #[Route('/account', name: 'app_account', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('account/index.html.twig', [
            'user' => $this->getUser(),
        ]);
    }

    #[Route('/account/verify-email', name: 'app_account_send_verification', methods: ['POST'])]
    public function sendVerification(Request $request): Response
    {
        $this->assertCsrfTokenValid('account_verify_email', (string) $request->request->get('_token', ''));
        $this->limit('account_verify', 5, 3600, $request);

        $user = $this->currentUser();
        if (!$user->isVerified()) {
            $this->tokenService->issueEmailVerification($user);
        }

        $this->addFlash('success', 'Sofern dein Konto noch nicht bestaetigt ist, wurde eine Bestaetigungs-E-Mail versendet.');

        return $this->redirectToRoute('app_account');
    }

    #[Route('/account/export', name: 'app_account_export', methods: ['GET'])]
    public function export(): JsonResponse
    {
        $user = $this->currentUser();
        $trips = $this->tripRepository->findBy(['user' => $user]);

        $data = [
            'exportedAt' => (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format(\DateTimeInterface::ATOM),
            'account' => [
                'email' => $user->getEmail(),
                'verified' => $user->isVerified(),
                'roles' => $user->getRoles(),
            ],
            'trips' => [],
        ];

        foreach ($trips as $trip) {
            $days = [];
            foreach ($trip->getDays()->toArray() as $day) {
                $days[] = [
                    'dayIndex' => $day->getDayIndex(),
                    'date' => $day->getDate()?->format('Y-m-d'),
                    'activities' => array_map(
                        static fn ($activity) => [
                            'title' => $activity->getTitle(),
                            'description' => $activity->getDescription(),
                            'placeSlug' => $activity->getPlace()?->getSlug(),
                            'startMinutes' => $activity->getStartMinutes(),
                            'durationMinutes' => $activity->getDurationMinutes(),
                            'estimatedCostMinor' => $activity->getEstimatedCostMinor(),
                        ],
                        $day->getActivities()->toArray(),
                    ),
                ];
            }

            $data['trips'][] = [
                'title' => $trip->getTitle(),
                'status' => $trip->getStatus(),
                'startDate' => $trip->getStartDate()?->format('Y-m-d'),
                'endDate' => $trip->getEndDate()?->format('Y-m-d'),
                'adults' => $trip->getAdults(),
                'children' => $trip->getChildren(),
                'budgetTotalMinor' => $trip->getBudgetTotalMinor(),
                'currency' => $trip->getCurrency(),
                'notes' => $trip->getNotes(),
                'days' => $days,
            ];
        }

        $response = new JsonResponse($data, headers: []);
        $response->setEncodingOptions(JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        $response->headers->set('Content-Disposition', 'attachment; filename="yourtrip-export.json"');

        return $response;
    }

    #[Route('/account/delete', name: 'app_account_delete', methods: ['GET', 'POST'])]
    public function delete(Request $request): Response
    {
        $user = $this->currentUser();

        if ($request->isMethod('POST')) {
            $this->assertCsrfTokenValid('account_delete', (string) $request->request->get('_token', ''));

            $password = (string) $request->request->get('password', '');
            if ($password === '' || !$this->passwordHasher->isPasswordValid($user, $password)) {
                $this->addFlash('warning', 'Passwort falsch. Das Konto wurde nicht geloescht.');

                return $this->redirectToRoute('app_account_delete');
            }

            $this->userRepository->deleteUserWithDependencies($user);
            $this->addFlash('success', 'Dein Konto und alle zugehoerigen Daten wurden geloescht.');

            return $this->redirectToRoute('app_logout');
        }

        return $this->render('account/delete.html.twig');
    }

    private function currentUser(): User
    {
        $user = $this->getUser();
        \assert($user instanceof User);

        return $user;
    }

    private function limit(string $bucket, int $limit, int $window, Request $request): void
    {
        $key = $bucket.'.'.($request->getClientIp() ?? 'unknown');
        if (!$this->rateLimiter->allow($key, $limit, $window)) {
            throw new NotFoundHttpException('Zu viele Anfragen. Bitte später erneut versuchen.');
        }
    }
}
