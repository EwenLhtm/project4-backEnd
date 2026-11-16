<?php

namespace App\DataFixtures;

use App\Entity\{Fichier, User, Tag};
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Doctrine\DBAL\Connection;

class AppFixtures extends Fixture
{
    public function __construct(
        private readonly KernelInterface $kernel,
        private readonly UserPasswordHasherInterface $passwordHasher
    ){} 

    public function load(ObjectManager $manager): void
    {
        if ($this->kernel->getEnvironment() === 'test') {
            return;
        }

        /**
         * User data
         * 
         * email, password
         */
        $UserData = [
            ['admin@example.com', 'admin'],
            ['user@example.com', 'user'],
        ];

        /**
         * Tag data
         * 
         * name
         */
        $tagData = [
            ['tag1'],
            ['tag2'],
        ];

        /**
         * Fichier data
         * 
         * name, token, size, nbDaysBeforeExpiration, password
         */
        $fichierData = [
            ['test1.txt', 'token1', 100, 7, null],
            ['test2.txt', 'token2', 200, 14, 'password123'],
            ['test3.txt', 'token3', 300, 30, null],
        ];

        $UserList = [];
        $TagList = [];
        $FichierList = [];

        foreach($UserData as [$email, $password]) {
            $user = new User();
            $user->setEmail($email);
            $user->setPassword(
                $this->passwordHasher->hashPassword($user, $password)
            );
            $manager->persist($user);
            $UserList[] = $user;
        }

        foreach($tagData as [$name]) {
            $tag = new Tag();
            $tag->setName($name);
            $tag->setCreator($UserList[0]); 
            $manager->persist($tag);
            $TagList[] = $tag;
        }

        foreach($fichierData as [$name, $token, $size, $nbDaysBeforeExpiration, $password]) {
            $fichier = new Fichier();
            $fichier->setName($name);
            $fichier->setToken($token);
            $fichier->setUrlToken(bin2hex(random_bytes(5)));
            $fichier->setSize($size);
            $fichier->setUploadDate(new \DateTime());
            $fichier->setIsExpired(false);
            $fichier->setExpirationDate(
                (new \DateTime())->modify("+$nbDaysBeforeExpiration days")
            );
            if ($password !== null) {
                $fichier->setPassword(
                    password_hash($password, PASSWORD_BCRYPT)
                );
            }
            $fichier->addCreator($UserList[0]);
            $manager->persist($fichier);
            $FichierList[] = $fichier;
        }

        $manager->flush();

        $FichierList[0]->addTag($TagList[0]);
        $FichierList[1]->addTag($TagList[0]);
        $FichierList[1]->addTag($TagList[1]);

        $manager->persist($FichierList[0]);
        $manager->persist($FichierList[1]);
        $manager->flush();
    }
}