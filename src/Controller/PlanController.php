<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\TripPlanningRequest;
use App\Entity\TripPlanningSession;
use App\Entity\User;
use App\Form\TripPlanningRequestType;
use App\Message\GenerateTripMessage;
use App\Repository\DestinationRepository;
use App\Repository\TripPlanningSessionRepository;
use App\Repository\TripRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final class PlanController extends AbstractController
{
    public function __construct(
        private readonly DestinationRepository $destinationRepository,
        private readonly TripPlanningSessionRepository $sessionRepository,
        private readonly TripRepository $tripRepository,
        private readonly MessageBusInterface $messageBus,
    ) {
    }

    #[Route('/plan/new', name: 'app_plan_new')]
    public function new(Request $request): Response
    {
        $form = $this->createForm(TripPlanningRequestType::class, new TripPlanningRequest(), [
            'destinations' => $this->destinationRepository->findPublished(),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var TripPlanningRequest $data */
            $data = $form->getData();

            $destination = $this->destinationRepository->findOneBySlug($data->destinationSlug);
            if ($destination === null) {
                $this->addFlash('error', 'Das gewaehlte Reiseziel ist nicht verfuegbar.');

                return $this->redirectToRoute('app_plan_new');
            }

            $session = new TripPlanningSession(
                bin2hex(random_bytes(32)),
                $destination->getSlug(),
                $data,
            );
            $this->sessionRepository->save($session);

            $this->messageBus->dispatch(new GenerateTripMessage($session->getToken()));

            return $this->redirectToRoute('app_plan_result', ['token' => $session->getToken()]);
        }

        return $this->render('plan/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/plan/{token}', name: 'app_plan_result', requirements: ['token' => '[a-f0-9]{64}'])]
    public function result(string $token): Response
    {
        $session = $this->findSession($token);

        return $this->render('plan/result.html.twig', [
            'session' => $session,
        ]);
    }

    #[Route('/plan/{token}/status', name: 'app_plan_status', requirements: ['token' => '[a-f0-9]{64}'])]
    public function status(string $token): JsonResponse
    {
        $session = $this->findSession($token);

        return new JsonResponse([
            'status' => $session->getStatus(),
            'warnings' => $session->getWarnings(),
        ]);
    }

    #[Route('/plan/{token}/save', name: 'app_plan_save', requirements: ['token' => '[a-f0-9]{64}'], methods: ['POST'])]
    public function save(string $token, #[CurrentUser] ?User $user): RedirectResponse
    {
        $session = $this->findSession($token);
        $trip = $session->getTrip();

        if ($trip === null) {
            $this->addFlash('error', 'Diese Planung hat noch keinen Reiseentwurf.');

            return $this->redirectToRoute('app_plan_result', ['token' => $token]);
        }

        if ($user !== null && $trip->getUser() === null) {
            $trip->setUser($user);
            $this->tripRepository->save($trip);
            $this->addFlash('success', 'Die Reise wurde in deinem Konto gespeichert.');

            return $this->redirectToRoute('app_trip_show', ['id' => (string) $trip->getId()]);
        }

        return $this->redirectToRoute('app_trip_show', ['id' => (string) $trip->getId()]);
    }

    private function findSession(string $token): TripPlanningSession
    {
        $session = $this->sessionRepository->findOneByToken($token);
        if ($session === null) {
            throw new NotFoundHttpException('Planungssitzung nicht gefunden.');
        }

        return $session;
    }
}
