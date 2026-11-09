<?php

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

class LoginRequest
{
    #[Assert\NotBlank(message: "l'email est requis")]
    #[Assert\Email(message: "l'email n'est pas valide.")]
    public ?string $email = null;

    #[Assert\NotBlank(message: "le mot de passe est requis")]
    public ?string $password = null;
}