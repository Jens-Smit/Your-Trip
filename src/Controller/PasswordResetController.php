<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\User;
use App\Entity\UserToken;
use App\Repository\UserRepository;
use App\Repository\UserTokenRepository;
use App\Security\RateLimiter;
use App\Security\UserTokenService;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Password reset with single-use, time-limited, hashed tokens. Responses are
 * deliberately generic: they never disclose whether an e-mail exists.
 */
final class PasswordResetController extends AbstractController
{
    private const int REQUEST_LIMIT = 5;
    private const int REQUEST_WINDOW = 3600;

    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly UserTokenRepository $tokenRepository,
        private readonly UserTokenService $tokenService,
        private readonly RateLimiter $rateLimiter,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly FormFactoryInterface $formFactory,
    ) {
    }

    #[Route('/reset-password', name: 'app_reset_password_request', methods: ['GET', 'POST'])]
    public function request(Request $request): Response
    {
        if (!$this->rateLimiter->allow('pwreset.'.($request->getClientIp() ?? 'unknown'), self::REQUEST_LIMIT, self::REQUEST_WINDOW)) {
            throw new NotFoundHttpException('Zu viele Anfragen. Bitte später erneut versuchen.');
        }

        $form = $this->formFactory->createBuilder()
            ->add('email', EmailType::class, [
                'label' => 'E-Mail',
                'constraints' => [new Assert\NotBlank(), new Assert\Email()],
            ])
            ->add('submit', SubmitType::class, ['label' => 'Reset-Link anfordern'])
            ->getForm();

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $emailData = $form->get('email')->getData();
            $email = is_string($emailData) ? $emailData : '';
            $user = $this->userRepository->findByEmail($email);

            if ($user instanceof User) {
                $this->tokenService->issuePasswordReset($user);
            }

            $this->addFlash('success', 'Sofern das Konto existiert, wurde ein Reset-Link per E-Mail versendet.');

            return $this->redirectToRoute('app_login');
        }

        return $this->render('account/reset_request.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/reset-password/{selector}/{token}', name: 'app_reset_password', requirements: ['selector' => '[0-9a-f]{32}', 'token' => '[0-9a-f]{64}'], methods: ['GET', 'POST'])]
    public function reset(string $selector, string $token, Request $request): Response
    {
        $userToken = $this->tokenRepository->findValid($selector, UserToken::PURPOSE_PASSWORD_RESET);

        if ($userToken === null || !$userToken->matches($token)) {
            throw new NotFoundHttpException('Der Reset-Link ist ungueltig oder abgelaufen.');
        }

        $form = $this->formFactory->createBuilder()
            ->add('plainPassword', RepeatedType::class, [
                'type' => PasswordType::class,
                'first_options' => ['label' => 'Neues Passwort'],
                'second_options' => ['label' => 'Neues Passwort wiederholen'],
                'invalid_message' => 'Die Passwoerter stimmen nicht ueberein.',
                'constraints' => [
                    new Assert\NotBlank(),
                    new Assert\Length(min: 12, minMessage: 'Das Passwort muss mindestens 12 Zeichen lang sein.'),
                ],
            ])
            ->add('submit', SubmitType::class, ['label' => 'Passwort speichern'])
            ->getForm();

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $user = $userToken->getUser();
            $plainPassword = $form->get('plainPassword')->getData();
            $user->setPassword($this->passwordHasher->hashPassword($user, is_string($plainPassword) ? $plainPassword : ''));

            $this->userRepository->save($user);
            $this->tokenRepository->invalidateAllFor($user, UserToken::PURPOSE_PASSWORD_RESET);

            $this->addFlash('success', 'Passwort geaendert. Bitte melde dich mit dem neuen Passwort an.');

            return new RedirectResponse($this->generateUrl('app_login'));
        }

        return $this->render('account/reset.html.twig', [
            'form' => $form,
        ]);
    }
}
