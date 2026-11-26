<?php

declare(strict_types=1);

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class RegistrationData
{
    #[Assert\NotBlank]
    #[Assert\Email]
    public string $email = '';

    #[Assert\NotBlank]
    #[Assert\Length(min: 12, minMessage: 'Das Passwort muss mindestens 12 Zeichen lang sein.')]
    public string $plainPassword = '';
}
