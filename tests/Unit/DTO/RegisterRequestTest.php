<?php

namespace App\Tests\Unit\DTO;

use App\DTO\RegisterRequest;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class RegisterRequestTest extends KernelTestCase
{
    private ValidatorInterface $validator;

    protected function setUp():void
    {
        self::bootKernel();

        $this->validator = static::getContainer()
            ->get(ValidatorInterface::class);
    }

    public function testValidRegisterRequest(): void
    {
        $request = new RegisterRequest();
        $request->email = 'test@example.com';
        $request->password = 'password123';
        $request->passwordConfirmation = 'password123';

        $errors = $this->validator->validate($request);

        self::assertCount(0, $errors);
    }

    public function testRejectsEmptyEmail(): void
    {
        $request = new RegisterRequest();
        $request->email = '';
        $request->password = 'password123';
        $request->passwordConfirmation = 'password123';

        $errors = $this->validator->validate($request);

        self::assertCount(1, $errors);
        self::assertSame("l'email est requis", $errors[0]->getMessage());
    }

    public function testRejectsInvalidEmail(): void
    {
        $request = new RegisterRequest();
        $request->email = 'invalid-email';
        $request->password = 'password123';
        $request->passwordConfirmation = 'password123';

        $errors = $this->validator->validate($request);

        self::assertCount(1, $errors);
        self::assertSame("l'email n'est pas valide.", $errors[0]->getMessage());
    }

    public function testRejectsEmptyPassword(): void
    {
        $request = new RegisterRequest();
        $request->email = 'test@example.com';
        $request->password = '';
        $request->passwordConfirmation = '';

        $errors = $this->validator->validate($request);

        self::assertCount(3, $errors);
        self::assertSame("le mot de passe est requis", $errors[0]->getMessage());
        self::assertSame("le mot de passe doit contenir au moins 8 caractères.", $errors[1]->getMessage());
        self::assertSame("la confirmation du mot de passe est requise", $errors[2]->getMessage());
    }

    public function testRejectsShortPassword(): void
    {
        $request = new RegisterRequest();
        $request->email = 'test@example.com';
        $request->password = 'short';
        $request->passwordConfirmation = 'short';

        $errors = $this->validator->validate($request);

        self::assertCount(1, $errors);
        self::assertSame("le mot de passe doit contenir au moins 8 caractères.",
        $errors[0]->getMessage());
    }
}