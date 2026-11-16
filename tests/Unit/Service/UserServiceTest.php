<?php

namespace App\Tests\Unit\Service;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Service\UserService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use PHPUnit\Framework\MockObject\MockObject;

// Ce test vérifie le fonctionnement du service utilisateur, notamment la connexion, l'enregistrement et la récupération d'utilisateurs par email
class UserServiceTest extends TestCase
{
    /** @var UserRepository&MockObject */
    private UserRepository $userRepository;
    /** @var UserPasswordHasherInterface&MockObject */
    private UserPasswordHasherInterface $passwordHasher;
    /** @var EntityManagerInterface&MockObject */
    private EntityManagerInterface $entityManager;
    /** @var UserService&MockObject */
    private UserService $userService;

    protected function setUp(): void
    {
        $this->userRepository = $this->createMock(UserRepository::class);
        $this->passwordHasher = $this->createMock(UserPasswordHasherInterface::class);
        $this->entityManager = $this->createMock(EntityManagerInterface::class);

        $this->userService = new UserService(
            $this->userRepository,
            $this->passwordHasher,
            $this->entityManager
        );
    }

    // test pour la connexion avec des identifiants valides
    public function testLoginWithValidCredentials(): void
    {
        $user = new User();

        $this->userRepository
            ->expects(self::once())
            ->method('findOneBy')
            ->with(['email' => 'test@example.com'])
            ->willReturn($user);

        $this->passwordHasher
            ->expects(self::once())
            ->method('isPasswordValid')
            ->with($user, 'Password123')
            ->willReturn(true);

        $result = $this->userService->login(
            '  TEST@EXAMPLE.COM ',
            'Password123'
        );

        self::assertSame($user, $result);
    }

    // test pour la connexion avec un mot de passe invalide
    public function testLoginWithInvalidPassword(): void
    {
        $user = new User();

        $this->userRepository
            ->expects(self::once())
            ->method('findOneBy')
            ->willReturn($user);

        $this->passwordHasher
            ->expects(self::once())
            ->method('isPasswordValid')
            ->with($user, 'WrongPassword')
            ->willReturn(false);

        $result = $this->userService->login(
            'test@example.com',
            'WrongPassword'
        );

        self::assertNull($result);
    }

    // test pour la connexion avec un email inconnu
    public function testLoginWithUnknownEmail(): void
    {
        $this->userRepository
            ->expects(self::once())
            ->method('findOneBy')
            ->with(['email' => 'unknown@example.com'])
            ->willReturn(null);

        // Le hasher ne doit pas être appelé si l'utilisateur n'existe pas.
        $this->passwordHasher
            ->expects(self::never())
            ->method('isPasswordValid');

        $result = $this->userService->login(
            'unknown@example.com',
            'Password123'
        );

        self::assertNull($result);
    }

    // test pour l'enregistrement d'un nouvel utilisateur
    public function testRegisterCreatesAndPersistsUser(): void
    {
        $this->passwordHasher
            ->expects(self::once())
            ->method('hashPassword')
            ->with(
                self::isInstanceOf(User::class),
                'Password123'
            )
            ->willReturn('hashed-password');

        $this->entityManager
            ->expects(self::once())
            ->method('persist')
            ->with(self::isInstanceOf(User::class));

        $this->entityManager
            ->expects(self::once())
            ->method('flush');

        $result = $this->userService->register(
            '  TEST@EXAMPLE.COM ',
            'Password123'
        );

        self::assertInstanceOf(User::class, $result);
        self::assertSame('test@example.com', $result->getEmail());
        self::assertSame('hashed-password', $result->getPassword());
    }

    // test pour la récupération d'un utilisateur par email
    public function testGetUserByEmailReturnsUser(): void
    {
        $user = new User();

        $this->userRepository
            ->expects(self::once())
            ->method('findOneBy')
            ->with(['email' => 'test@example.com'])
            ->willReturn($user);

        $result = $this->userService->getUserByEmail(
            '  TEST@EXAMPLE.COM '
        );

        self::assertSame($user, $result);
    }

    // test pour la récupération d'un utilisateur par email qui n'existe pas
    public function testGetUserByEmailReturnsNullWhenNotFound(): void
    {
        $this->userRepository
            ->expects(self::once())
            ->method('findOneBy')
            ->with(['email' => 'unknown@example.com'])
            ->willReturn(null);

        $result = $this->userService->getUserByEmail(
            'unknown@example.com'
        );

        self::assertNull($result);
    }
}
