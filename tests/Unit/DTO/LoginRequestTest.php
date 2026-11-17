<?php

namespace App\Tests\Unit\DTO;

use App\DTO\LoginRequest;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class LoginRequestTest extends KernelTestCase
{
    private ValidatorInterface $validator;

    protected function setUp(): void
    {
        self::bootKernel();

        $this->validator = static::getContainer()
            ->get(ValidatorInterface::class);
    }

    public function testValidLoginRequest(): void
    {
        $request = new LoginRequest();
        $request->email = 'test@example.com';
        $request->password = 'password123';

        $errors = $this->validator->validate($request);

        self::assertCount(0, $errors);
    }

    public function testRejectsEmptyEmail(): void
    {
        $request = new LoginRequest();
        $request->email = '';
        $request->password = 'password123';

        $errors = $this->validator->validate($request);

        self::assertCount(1, $errors);
        self::assertSame("l'email est requis", $errors[0]->getMessage());
    }

    public function testRejectsInvalidEmail(): void
    {
        $request = new LoginRequest();
        $request->email = 'invalid-email';
        $request->password = 'password123';

        $errors = $this->validator->validate($request);

        self::assertCount(1, $errors);
        self::assertSame("l'email n'est pas valide.", $errors[0]->getMessage());
    }

    public function testRejectsEmptyPassword(): void
    {
        $request = new LoginRequest();
        $request->email = 'test@example.com';
        $request->password = '';

        $errors = $this->validator->validate($request);

        self::assertCount(1, $errors);
        self::assertSame("le mot de passe est requis", $errors[0]->getMessage());
    }

    public function testRejectsNullValues(): void
    {
        $request = new LoginRequest();

        $errors = $this->validator->validate($request);

        self::assertCount(2, $errors);
    }
}