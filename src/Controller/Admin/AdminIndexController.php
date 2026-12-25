<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Controller\AbstractController;
use App\Entity\ActivityComment;
use App\Entity\Subscription;
use App\Repository\ActivityCommentRepository;
use App\Repository\DestinationRepository;
use App\Repository\InvoiceRepository;
use App\Repository\SubscriptionRepository;
use App\Repository\UserRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Einstiegspunkt des Admin-Bereichs: Kennzahlen-Uebersicht und
 * Schnelllinks auf alle Teilbereiche. Nur Lesen, keine Mutationen.
 */
#[Route('/admin')]
final class AdminIndexController extends AbstractController
{
    private const int RECENT_PERIOD_DAYS = 30;

    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly SubscriptionRepository $subscriptionRepository,
        private readonly InvoiceRepository $invoiceRepository,
        private readonly ActivityCommentRepository $commentRepository,
        private readonly DestinationRepository $destinationRepository,
    ) {
    }

    #[Route('', name: 'app_admin_index', methods: ['GET'])]
    public function index(): Response
    {
        $since = new \DateTimeImmutable(
            \sprintf('-%d days', self::RECENT_PERIOD_DAYS),
            new \DateTimeZone('UTC'),
        );

        return $this->render('admin/index.html.twig', [
            'userCount' => $this->userRepository->adminCountAll(),
            'verifiedUserCount' => $this->userRepository->adminCountVerified(),
            'activeSubscriptionCount' => $this->subscriptionRepository->adminCountByStatus(Subscription::STATUS_ACTIVE),
            'canceledSubscriptionCount' => $this->subscriptionRepository->adminCountByStatus(Subscription::STATUS_CANCELED),
            'pastDueSubscriptionCount' => $this->subscriptionRepository->adminCountByStatus(Subscription::STATUS_PAST_DUE),
            'invoiceCount' => $this->invoiceRepository->adminCountAll(),
            'revenueCents30d' => $this->invoiceRepository->adminSumCents($since),
            'pendingCommentCount' => $this->commentRepository->adminCountByStatus(ActivityComment::STATUS_PENDING),
            'destinationCount' => $this->destinationRepository->countAll(),
            'recentPeriodDays' => self::RECENT_PERIOD_DAYS,
        ]);
    }
}
