<?php

namespace App\Service;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UserService
{
    public function __construct(
        private UserRepository $userRepository,
        private UserPasswordHasherInterface $passwordHasher,
        private EntityManagerInterface $entityManager
    ){}

    public function login(string $email, string $password): ?User
    {
        $user = $this->userRepository->findOneBy(['email' => mb_strtolower(trim($email))]);

        if ($user && $this->passwordHasher->isPasswordValid($user, $password)) {
            return $user;
        }

        return null;
    }

    public function register(string $email, string $password): User
    {
        $user = new User();
        $user->setEmail(mb_strtolower(trim($email)));
        $user->setPassword(
            $this->passwordHasher->hashPassword($user, $password)
        );

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }

    public function getUserByEmail(string $email): ?User
    {
        return $this->userRepository->findOneBy(['email' => mb_strtolower(trim($email))]);
    }
}