<?php

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

class RegisterRequest
{
    #[Assert\NotBlank(message: "l'email est requis")]
    #[Assert\Email(message: "l'email n'est pas valide.")]
    public ?string $email = null;

    #[Assert\NotBlank(message: "le mot de passe est requis")]
    #[Assert\Length(min: 8, minMessage: "le mot de passe doit contenir au moins 8 caractères.",)]
    public ?string $password = null;

    #[Assert\NotBlank(message: "la confirmation du mot de passe est requise")]
    #[Assert\EqualTo(
        propertyPath: "password",
        message: "Les mots de passe ne correspondent pas."
    )]
    public ?string $passwordConfirmation = null;
}