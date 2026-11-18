<?php

namespace App\Test\Unit\Controller;

use App\Entity\User;
use App\Service\RequestValidator;
use App\Service\UserService;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

class UserControllerTest extends WebTestCase
{
    private $client;
    private $userService;
    private $requestValidator;
    private $jwtManager;

    protected function setUp(): void
    {
        $this->client = static::createClient();

        $this->userService = $this->createMock(UserService::class);
        $this->requestValidator = $this->createMock(RequestValidator::class);
        $this->jwtManager = $this->createMock(JWTTokenManagerInterface::class);

        static::getContainer()->set(UserService::class, $this->userService);
        static::getContainer()->set(RequestValidator::class, $this->requestValidator);
        static::getContainer()->set(JWTTokenManagerInterface::class, $this->jwtManager);
    }

    private function postJson(string $uri, array $data): void
    {
        $this->client->request(
            'POST',
            $uri,
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($data)
        );
    }

    // LOGIN

    public function testLoginSuccess(): void
    {
        $user = $this->createMock(User::class);

        $this->userService
            ->expects(self::once())
            ->method('login')
            ->with('test@example.com', 'password123')
            ->willReturn($user);

        $this->jwtManager
            ->expects(self::once())
            ->method('create')
            ->with($user)
            ->willReturn('fake-jwt-token');

        $this->postJson('/api/login', [
            'email' => 'test@example.com',
            'password' => 'password123',
        ]);

        self::assertResponseStatusCodeSame(Response::HTTP_OK);

        $response = json_decode($this->client->getResponse()->getContent(), true);

        self::assertSame('Connexion réussie', $response['message']);
        self::assertSame('fake-jwt-token', $response['token']);
    }

    public function testLoginInvalidCredentials(): void
    {
        $this->userService
            ->expects(self::once())
            ->method('login')
            ->willReturn(null);

        $this->postJson('/api/login', [
            'email' => 'test@example.com',
            'password' => 'wrong-password',
        ]);

        self::assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);
    }

    public function testLoginValidationError(): void
    {
        $this->requestValidator
            ->expects(self::once())
            ->method('validate')
            ->willThrowException(
                new \Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException(
                    '{"email":"l\'email est requis"}'
                )
            );

        $this->postJson('/api/login', []);

        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    public function testLoginInternalError(): void
    {
        $this->userService
            ->method('login')
            ->willThrowException(new \Exception('Database error'));

        $this->postJson('/api/login', [
            'email' => 'test@example.com',
            'password' => 'password123',
        ]);

        self::assertResponseStatusCodeSame(Response::HTTP_INTERNAL_SERVER_ERROR);
    }

    // REGISTER

    public function testRegisterSuccess(): void
    {
        $user = $this->createMock(User::class);

        $user->method('getId')->willReturn(1);
        $user->method('getEmail')->willReturn('test@example.com');

        $this->userService
            ->expects(self::once())
            ->method('getUserByEmail')
            ->with('test@example.com')
            ->willReturn(null);

        $this->userService
            ->expects(self::once())
            ->method('register')
            ->with('test@example.com', 'password123')
            ->willReturn($user);

        $this->postJson('/api/register', [
            'email' => 'test@example.com',
            'password' => 'password123',
            'passwordConfirmation' => 'password123',
        ]);

        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);

        $response = json_decode($this->client->getResponse()->getContent(), true);

        self::assertSame('Enregistrement réussi', $response['message']);
        self::assertSame(1, $response['user']['id']);
        self::assertSame('test@example.com', $response['user']['email']);
    }

    public function testRegisterRejectsInvalidJson(): void
    {
        $this->client->request(
            'POST',
            '/api/register',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            '{invalid-json'
        );

        self::assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);
    }

    public function testRegisterRejectsExistingEmail(): void
    {
        $user = $this->createMock(User::class);

        $this->userService
            ->expects(self::once())
            ->method('getUserByEmail')
            ->willReturn($user);

        $this->userService
            ->expects(self::never())
            ->method('register');

        $this->postJson('/api/register', [
            'email' => 'test@example.com',
            'password' => 'password123',
            'passwordConfirmation' => 'password123',
        ]);

        self::assertResponseStatusCodeSame(Response::HTTP_CONFLICT);
    }

    public function testRegisterValidationError(): void
    {
        $this->requestValidator
            ->expects(self::once())
            ->method('validate')
            ->willThrowException(
                new \Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException(
                    '{"email":"l\'email est requis"}'
                )
            );

        $this->postJson('/api/register', [
            'email' => '',
            'password' => 'password123',
            'passwordConfirmation' => 'password123',
        ]);

        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    public function testRegisterInternalError(): void
    {
        $this->userService
            ->method('getUserByEmail')
            ->willThrowException(new \Exception('Database error'));

        $this->postJson('/api/register', [
            'email' => 'test@example.com',
            'password' => 'password123',
            'passwordConfirmation' => 'password123',
        ]);

        self::assertResponseStatusCodeSame(Response::HTTP_INTERNAL_SERVER_ERROR);
    }
}
