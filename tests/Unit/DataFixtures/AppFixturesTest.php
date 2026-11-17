<?php

namespace App\Tests\Integration\DataFixtures;

use App\DataFixtures\AppFixtures;
use App\Entity\User;
use App\Entity\Tag;
use App\Entity\Fichier;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Doctrine\Common\DataFixtures\Executor\ORMExecutor;
use Doctrine\Common\DataFixtures\Loader;
use Doctrine\Common\DataFixtures\Purger\ORMPurger;

class AppFixturesTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        self::bootKernel();

        $this->entityManager = static::getContainer()
            ->get(EntityManagerInterface::class);

        $purger = new ORMPurger($this->entityManager);
        $purger->purge();

        $loader = new Loader();
        $loader->addFixture(static::getContainer()->get(AppFixtures::class));

        $executor = new ORMExecutor($this->entityManager, $purger);
        $executor->execute($loader->getFixtures());
    }

    public function testFixturesCreateUsers(): void
    {
        $users = $this->entityManager
            ->getRepository(User::class)
            ->findAll();

        self::assertCount(2, $users);
        self::assertSame('admin@example.com', $users[0]->getEmail());
        self::assertSame('user@example.com', $users[1]->getEmail());
    }

    public function testFixturesCreateTags(): void
    {
        $tags = $this->entityManager
            ->getRepository(Tag::class)
            ->findAll();

        self::assertCount(2, $tags);
    }

    public function testFixturesCreateFichiers(): void
    {
        $fichiers = $this->entityManager
            ->getRepository(Fichier::class)
            ->findAll();

        self::assertCount(3, $fichiers);
    }
}