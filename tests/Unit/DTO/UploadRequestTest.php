<?php

namespace App\Tests\Unit\DTO;

use App\DTO\UploadRequest;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class UploadRequestTest extends KernelTestCase
{
    private ValidatorInterface $validator;

    protected function setUp(): void
    {
        self::bootKernel();

        $this->validator = static::getContainer()
            ->get(ValidatorInterface::class);
    }

    public function testValidUploadRequest(): void
    {
        $request = new UploadRequest();
        $request->file = new UploadedFile(
            __DIR__ . '/test_files/test.txt',
            'test.txt',
            'text/plain',
            null,
            true
        );
        $request->expiration_time = 5;
        $request->password = 'password123';
        $request->tags = ['tag1', 'tag2'];

        $errors = $this->validator->validate($request);

        self::assertCount(0, $errors);
    }

    public function testRejectsBlockedFileExtension(): void
    {
        $request = new UploadRequest();
        $request->file = new UploadedFile(
            __DIR__ . '/test_files/test.exe',
            'test.exe',
            'application/octet-stream',
            null,
            true
        );
        $request->expiration_time = 5;
        $request->password = 'password123';
        $request->tags = ['tag1', 'tag2'];

        $errors = $this->validator->validate($request);

        self::assertCount(1, $errors);
        self::assertSame('Cette extension de fichier est interdite.', $errors[0]->getMessage());
    }

    public function testRejectsInvalidExpirationTime(): void
    {
        $request = new UploadRequest();
        $request->file = new UploadedFile(
            __DIR__ . '/test_files/test.txt',
            'test.txt',
            'text/plain',
            null,
            true
        );
        $request->expiration_time = 10; // Invalid expiration time
        $request->password = 'password123';
        $request->tags = ['tag1', 'tag2'];

        $errors = $this->validator->validate($request);

        self::assertCount(1, $errors);
        self::assertSame("la date d'expiration doit être comprise entre 1 et 7 jours.", $errors[0]->getMessage());
    }

    public function testRejectsInvalidPassword(): void
    {
        $request = new UploadRequest();
        $request->file = new UploadedFile(
            __DIR__ . '/test_files/test.txt',
            'test.txt',
            'text/plain',
            null,
            true
        );
        $request->expiration_time = 5;
        $request->password = 'short'; // Invalid password
        $request->tags = ['tag1', 'tag2'];

        $errors = $this->validator->validate($request);

        self::assertCount(2, $errors);
        self::assertSame("le mot de passe doit contenir au moins 6 caractères.", $errors[0]->getMessage());
        self::assertSame('Le mot de passe doit contenir au moins une lettre et un chiffre.', $errors[1]->getMessage());
    }

    public function testRejectsInvalidTags(): void
    {
        $request = new UploadRequest();
        $request->file = new UploadedFile(
            __DIR__ . '/test_files/test.txt',
            'test.txt',
            'text/plain',
            null,
            true
        );
        $request->expiration_time = 5;
        $request->password = 'password123';
        $request->tags = ['tag1', '', str_repeat('a', 31)]; // Invalid tags

        $errors = $this->validator->validate($request);

        self::assertCount(3, $errors);
        self::assertSame("This value should not be blank.", $errors[0]->getMessage());
        self::assertSame("Chaque tag doit contenir au moins 1 caractère.", $errors[1]->getMessage());
        self::assertSame("Chaque tag ne doit pas dépasser 30 caractères.", $errors[2]->getMessage());
    }

    public function testRejectsEmptyFile(): void
    {
        $request = new UploadRequest();
        $request->file = null; // No file provided
        $request->expiration_time = 5;
        $request->password = 'password123';
        $request->tags = ['tag1', 'tag2'];

        $errors = $this->validator->validate($request);

        self::assertCount(1, $errors);
        self::assertSame("le fichier est requis", $errors[0]->getMessage());
    }

    public function testRejectsEmptyExpirationTime(): void
    {
        $request = new UploadRequest();
        $request->file = new UploadedFile(
            __DIR__ . '/test_files/test.txt',
            'test.txt',
            'text/plain',
            null,
            true
        );
        $request->expiration_time = 0; // Invalid expiration time
        $request->password = 'password123';
        $request->tags = ['tag1', 'tag2'];

        $errors = $this->validator->validate($request);

        self::assertCount(1, $errors);
        self::assertSame("la date d'expiration doit être comprise entre 1 et 7 jours.", $errors[0]->getMessage());
    }

}