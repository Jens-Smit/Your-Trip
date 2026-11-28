<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\Account\AccountService;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * AP-6: password reset with a time-limited one-time token. Responses are
 * identical for known and unknown addresses so accounts cannot be probed.
 */
final class PasswordResetController extends AbstractController
{
    private const int MIN_PASSWORD_LENGTH = 12;

    public function __construct(
        private readonly AccountService $accountService,
        private readonly FormFactoryInterface $formFactory,
    ) {
    }

    #[Route('/forgot-password', name: 'app_password_forgot', methods: ['GET', 'POST'])]
    public function request(Request $request): Response
    {
        $form = $this->formFactory->createBuilder()
            ->add('email', EmailType::class, [
                'label' => 'E-Mail',
                'constraints' => [new Assert\NotBlank(), new Assert\Email()],
            ])
            ->add('submit', SubmitType::class, ['label' => 'Passwort-Reset anfordern'])
            ->getForm();

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();
            $email = is_array($data) && is_string($data['email'] ?? null) ? $data['email'] : '';

            $this->accountService->requestPasswordReset($email);
            $this->addFlash('success', 'Falls ein Konto existiert, wurde eine E-Mail mit einem Reset-Link versendet.');

            return $this->redirectToRoute('app_login');
        }

        return $this->render('security/forgot_password.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/reset-password/{token}', name: 'app_password_reset', methods: ['GET', 'POST'])]
    public function reset(Request $request, string $token): Response
    {
        $form = $this->formFactory->createBuilder()
            ->add('plainPassword', RepeatedType::class, [
                'type' => PasswordType::class,
                'first_options' => ['label' => 'Neues Passwort'],
                'second_options' => ['label' => 'Passwort wiederholen'],
                'invalid_message' => 'Die Passwoerter stimmen nicht ueberein.',
                'constraints' => [
                    new Assert\NotBlank(),
                    new Assert\Length(min: self::MIN_PASSWORD_LENGTH, minMessage: 'Das Passwort muss mindestens 12 Zeichen lang sein.'),
                ],
            ])
            ->add('submit', SubmitType::class, ['label' => 'Passwort setzen'])
            ->getForm();

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();
            $password = is_array($data) && is_string($data['plainPassword'] ?? null) ? $data['plainPassword'] : '';

            if ($this->accountService->resetPassword($token, $password)) {
                $this->addFlash('success', 'Passwort wurde gesetzt. Bitte melde dich an.');

                return $this->redirectToRoute('app_login');
            }

            $this->addFlash('error', 'Der Reset-Link ist ungueltig oder abgelaufen.');
        }

        return $this->render('security/reset_password.html.twig', [
            'form' => $form,
        ]);
    }
}
