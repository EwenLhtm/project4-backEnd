<?php

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

class UploadRequest
{
    
    private const BLOCKED_EXTENSIONS = ['exe', 'msi', 'com', 'scr', 'pif','bat', 'cmd', 'ps1', 'vbs', 'vbe', 'wsf', 'wsh','sh', 'bash', 'bin', 'dll', 'sys', 'so','php', 'phtml', 'phar', 'cgi', 'pl', 'py','lnk', 'reg', 'hta', 'jar',];

    #[Assert\NotBlank(message: "le fichier est requis")]
    #[Assert\File(
        maxSize: '1G',
        maxSizeMessage: "Le fichier ne doit pas dépasser 1 Go."
    )]
    public mixed $file = null;

    #[Assert\NotBlank(message: "la date d'expiration est requise")]
    #[Assert\Range(
        min: 1,
        max: 7,
        notInRangeMessage: "la date d'expiration doit être comprise entre {{ min }} et {{ max }} jours.",
    )]
    public int $expiration_time = 7; // Le temps d'expiration par défaut en jours

    #[Assert\Length(
        min: 6,
        minMessage: "le mot de passe doit contenir au moins {{ limit }} caractères.",
    )]
    #[Assert\Regex(
        pattern: '/^(?=.*[a-zA-Z])(?=.*[0-9]).+$/',
        message: 'Le mot de passe doit contenir au moins une lettre et un chiffre.'
    )]
    public ?string $password = null;

    /** @var array<string> */
    #[Assert\Type('array')]
    #[Assert\All([
        new Assert\NotBlank(),
        new Assert\Length(min: 1, max: 30, minMessage: "Chaque tag doit contenir au moins {{ limit }} caractère.", maxMessage: "Chaque tag ne doit pas dépasser {{ limit }} caractères."),
    ])]
    public array $tags = [];

    #[Assert\Callback]
    public function validateFile(
        ExecutionContextInterface $context
    ): void {
        if ($this->file === null) {
            return;
        }

        $extension = strtolower(
            $this->file->getClientOriginalExtension()
        );

        if (in_array($extension, self::BLOCKED_EXTENSIONS, true)) {
            $context->buildViolation(
                'Cette extension de fichier est interdite.'
            )->atPath('file')->addViolation();
        }
    }
}