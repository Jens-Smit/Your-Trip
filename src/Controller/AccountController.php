<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\User;
use App\Service\Account\AccountService;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/**
 * AP-6: account area - overview, email verification, data export and
 * account deletion with renewed authentication.
 */
final class AccountController extends AbstractController
{
    public function __construct(
        private readonly AccountService $accountService,
    ) {
    }

    #[Route('/account', name: 'app_account', methods: ['GET'])]
    public function index(#[CurrentUser] User $user): Response
    {
        return $this->render('account/index.html.twig', [
            'user' => $user,
            'isVerified' => $user->isVerified(),
        ]);
    }

    #[Route('/account/verify/{token}', name: 'app_account_verify', methods: ['GET'])]
    public function verify(string $token): Response
    {
        if (!$this->accountService->verifyEmail($token)) {
            $this->addFlash('error', 'Der Bestaetigungslink ist ungueltig oder abgelaufen.');

            return $this->redirectToRoute('app_login');
        }

        $this->addFlash('success', 'E-Mail-Adresse bestaetigt. Danke!');

        return $this->redirectToRoute('app_login');
    }

    #[Route('/account/verify/resend', name: 'app_account_verify_resend', methods: ['POST'])]
    public function resendVerification(Request $request, #[CurrentUser] User $user): Response
    {
        $this->assertCsrfTokenValid('account_verify_resend', (string) $request->request->get('_token', ''));

        $this->accountService->sendVerificationEmail($user);
        $this->addFlash('success', 'Bestaetigungs-E-Mail wurde erneut versendet.');

        return $this->redirectToRoute('app_account');
    }

    #[Route('/account/export', name: 'app_account_export', methods: ['GET'])]
    public function export(#[CurrentUser] User $user): JsonResponse
    {
        $response = new JsonResponse($this->accountService->exportUserData($user));
        $response->headers->set(
            'Content-Disposition',
            $response->headers->makeDisposition(
                HeaderUtils::DISPOSITION_ATTACHMENT,
                sprintf('yourtrip-export-%s.json', date('Y-m-d')),
            ),
        );

        return $response;
    }

    #[Route('/account/delete', name: 'app_account_delete', methods: ['POST'])]
    public function delete(Request $request, #[CurrentUser] User $user): Response
    {
        $this->assertCsrfTokenValid('account_delete', (string) $request->request->get('_token', ''));

        $password = $request->request->getString('password');
        if ($password === '' || !$this->accountService->isPasswordValid($user, $password)) {
            $this->addFlash('error', 'Passwort ist falsch. Konto wurde nicht geloescht.');

            return $this->redirectToRoute('app_account');
        }

        $this->accountService->deleteAccount($user);
        $request->getSession()->invalidate();
        $tokenStorage = $this->container->get('security.token_storage');
        \assert($tokenStorage instanceof \Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface);
        $tokenStorage->setToken(null);

        $this->addFlash('success', 'Dein Konto und alle zugehoerigen Daten wurden geloescht.');

        return $this->redirectToRoute('app_home');
    }
}
