<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\UserToken;
use App\Repository\UserRepository;
use App\Repository\UserTokenRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

final class EmailVerificationController extends AbstractController
{
    public function __construct(
        private readonly UserTokenRepository $tokenRepository,
        private readonly UserRepository $userRepository,
    ) {
    }

    #[Route('/verify-email/{selector}/{token}', name: 'app_verify_email', requirements: ['selector' => '[0-9a-f]{32}', 'token' => '[0-9a-f]{64}'], methods: ['GET'])]
    public function verify(string $selector, string $token): Response
    {
        $userToken = $this->tokenRepository->findValid($selector, UserToken::PURPOSE_EMAIL_VERIFY);

        if ($userToken === null || !$userToken->matches($token)) {
            throw new NotFoundHttpException('Der Bestaetigungslink ist ungueltig oder abgelaufen.');
        }

        $user = $userToken->getUser();

        if (!$user->isVerified()) {
            $user->markVerified();
            $this->userRepository->save($user);
        }

        $userToken->markUsed();
        $this->tokenRepository->save($userToken);

        $this->addFlash('success', 'E-Mail-Adresse bestaetigt.');

        return $this->redirectToRoute('app_login');
    }
}
