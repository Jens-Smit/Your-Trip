<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\RegistrationData;
use App\Entity\User;
use App\Form\RegistrationFormType;
use App\Repository\UserRepository;
use App\Security\RateLimiter;
use App\Security\UserTokenService;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

final class RegistrationController extends AbstractController
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly RateLimiter $rateLimiter,
        private readonly UserTokenService $tokenService,
    ) {
    }

    #[Route('/register', name: 'app_register', methods: ['GET', 'POST'])]
    public function register(Request $request): Response
    {
        $bucket = 'register.'.($request->getClientIp() ?? 'unknown');
        if (!$this->rateLimiter->allow($bucket, 5, 3600)) {
            $this->addFlash('warning', 'Zu viele Registrierungen von dieser Adresse. Bitte später erneut versuchen.');

            return $this->render('security/register.html.twig', [
                'form' => $this->createForm(RegistrationFormType::class, new RegistrationData()),
            ]);
        }

        $form = $this->createForm(RegistrationFormType::class, new RegistrationData());
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();
            if ($data instanceof RegistrationData) {
                $user = new User($data->email);
                $user->setPassword($this->passwordHasher->hashPassword($user, $data->plainPassword));

                $this->userRepository->save($user);
                $this->tokenService->issueEmailVerification($user);
                $this->addFlash('success', 'Konto erstellt. Bitte bestaetige deine E-Mail-Adresse und melde dich an.');

                return $this->redirectToRoute('app_login');
            }
        }

        return $this->render('security/register.html.twig', [
            'form' => $form,
        ]);
    }
}
