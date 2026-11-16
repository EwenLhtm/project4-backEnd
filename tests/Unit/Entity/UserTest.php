<?php

namespace App\Tests\Unit\Service;

use App\Entity\{User, Fichier, Tag};
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\MockObject\MockObject;

// Ce test unitaire vérifie le comportement de l'entité User
class UserTest extends TestCase
{
    /** @var User&MockObject */
    private User $user;

    protected function setUp(): void
    {
        $this->user = new User();
    }

    /**
     * Teste l'ajout d'informations de base à l'entité User
     */
    public function testAddBasicInfo(): void
    {
        $fichier = new Fichier();
        $tag = new Tag();

        $this->user->setEmail('test@example.com');
        $this->user->setPassword('password123');
        $this->user->addFichier($fichier);
        $this->user->addTag($tag);

        self::assertSame(null, $this->user->getId());
        self::assertSame('test@example.com', $this->user->getEmail());
        self::assertSame('password123', $this->user->getPassword());
        self::assertCount(1, $this->user->getFichiers());
        self::assertCount(1, $this->user->getTags());
        self::assertCount(1, $this->user->getRoles());
    }

    /**
     * Teste la suppression d'un fichier et d'un tag de l'entité User
     */
    public function testRemoveFichierAndTag(): void
    {
        $fichier = new Fichier();
        $tag = new Tag();

        $this->user->addFichier($fichier);
        $this->user->addTag($tag);

        self::assertCount(1, $this->user->getFichiers());
        self::assertCount(1, $this->user->getTags());

        $this->user->removeFichier($fichier);
        $this->user->removeTag($tag);

        self::assertCount(0, $this->user->getFichiers());
        self::assertCount(0, $this->user->getTags());
    }

    /**
     * Teste de userIdentifier() et eraseCredentials() de l'entité User
     */
    public function testUserIdentifierAndEraseCredentials(): void
    {
        $this->user->setEmail('test@example.com');

        self::assertSame('test@example.com', $this->user->getUserIdentifier());

        $this->user->eraseCredentials();

        self::assertNull($this->user->getPassword());
    }
}