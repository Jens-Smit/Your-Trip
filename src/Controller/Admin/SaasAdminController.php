<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Controller\AbstractController;
use App\Entity\Subscription;
use App\Repository\InvoiceRepository;
use App\Repository\PlanRepository;
use App\Repository\SubscriptionRepository;
use App\Repository\UserRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;

/**
 * SaaS-Verwaltung im Admin-Bereich: aktive Nutzer, Abos inkl. Laufzeiten,
 * Rechnungen und Pakete. Reine Lese-Ansichten; Aenderungen am Abo-Status
 * laufen ausschliesslich ueber die Mollie-Webhooks (PB-2), nie manuell.
 */
#[Route('/admin/saas')]
final class SaasAdminController extends AbstractController
{
    private const int PAGE_SIZE = 25;
    private const array ALLOWED_SUBSCRIPTION_STATUSES = [
        Subscription::STATUS_ACTIVE,
        Subscription::STATUS_CANCELED,
        Subscription::STATUS_PAST_DUE,
        Subscription::STATUS_PENDING,
    ];

    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly SubscriptionRepository $subscriptionRepository,
        private readonly InvoiceRepository $invoiceRepository,
        private readonly PlanRepository $planRepository,
    ) {
    }

    #[Route('/users', name: 'app_admin_saas_users', methods: ['GET'])]
    public function users(Request $request): Response
    {
        $page = $this->positiveIntParam($request, 'page');
        $query = trim((string) $request->query->get('q', ''));

        return $this->render('admin/saas/users.html.twig', [
            'users' => $this->userRepository->adminList($query !== '' ? $query : null, self::PAGE_SIZE, ($page - 1) * self::PAGE_SIZE),
            'userCount' => $this->userRepository->adminCountAll(),
            'verifiedUserCount' => $this->userRepository->adminCountVerified(),
            'query' => $query,
            'page' => $page,
            'pageSize' => self::PAGE_SIZE,
        ]);
    }

    #[Route('/subscriptions', name: 'app_admin_saas_subscriptions', methods: ['GET'])]
    public function subscriptions(Request $request): Response
    {
        $status = trim((string) $request->query->get('status', ''));
        if ($status !== '' && !\in_array($status, self::ALLOWED_SUBSCRIPTION_STATUSES, true)) {
            throw new BadRequestHttpException(\sprintf('Unzulässiger Abo-Status: %s.', $status));
        }

        $page = $this->positiveIntParam($request, 'page');

        return $this->render('admin/saas/subscriptions.html.twig', [
            'subscriptions' => $this->subscriptionRepository->adminList($status !== '' ? $status : null, self::PAGE_SIZE, ($page - 1) * self::PAGE_SIZE),
            'status' => $status,
            'statuses' => self::ALLOWED_SUBSCRIPTION_STATUSES,
            'totalCount' => $this->subscriptionRepository->adminCountByStatus(null),
            'filteredCount' => $this->subscriptionRepository->adminCountByStatus($status !== '' ? $status : null),
            'activeCount' => $this->subscriptionRepository->adminCountByStatus(Subscription::STATUS_ACTIVE),
            'canceledCount' => $this->subscriptionRepository->adminCountByStatus(Subscription::STATUS_CANCELED),
            'pastDueCount' => $this->subscriptionRepository->adminCountByStatus(Subscription::STATUS_PAST_DUE),
            'page' => $page,
            'pageSize' => self::PAGE_SIZE,
        ]);
    }

    #[Route('/invoices', name: 'app_admin_saas_invoices', methods: ['GET'])]
    public function invoices(Request $request): Response
    {
        $page = $this->positiveIntParam($request, 'page');

        return $this->render('admin/saas/invoices.html.twig', [
            'invoices' => $this->invoiceRepository->adminLatest(self::PAGE_SIZE, ($page - 1) * self::PAGE_SIZE),
            'invoiceCount' => $this->invoiceRepository->adminCountAll(),
            'page' => $page,
            'pageSize' => self::PAGE_SIZE,
        ]);
    }

    #[Route('/plans', name: 'app_admin_saas_plans', methods: ['GET'])]
    public function plans(): Response
    {
        return $this->render('admin/saas/plans.html.twig', [
            'plans' => $this->planRepository->findBy([], ['sortOrder' => 'ASC']),
        ]);
    }

    private function positiveIntParam(Request $request, string $name): int
    {
        $value = $request->query->getInt($name, 1);

        return max($value, 1);
    }
}
