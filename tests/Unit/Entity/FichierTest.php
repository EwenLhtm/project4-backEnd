<?php

namespace App\Test\Unit\Entity;

use App\Entity\{Fichier, Tag, User};
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\MockObject\MockObject;

// Ce test unitaire vérifie le comportement de l'entité Fichier
class FichierTest extends TestCase
{
    /** @var Fichier&MockObject */
    private Fichier $fichier;

    protected function setUp(): void
    {
        $this->fichier = new Fichier();
    }

    /**
     * Teste de l'ajout d'informations de base à l'entité Fichier
     */
    public function testAddBasicInfo(): void
    {
        $date = new \DateTime();
        $expirationDate = new \DateTime('+14 days');

        $this->fichier->setName('test.txt');
        $this->fichier->setSize(2048);
        $this->fichier->setUploadDate($date);
        $this->fichier->setExpirationDate($expirationDate);
        $this->fichier->setIsExpired(false);
        $this->fichier->setPassword(null);
        $this->fichier->setToken('abc123');
        $this->fichier->setUrlToken('abc123');

        self::assertSame(null, $this->fichier->getId());
        self::assertSame('test.txt', $this->fichier->getName());
        self::assertSame(2048, $this->fichier->getSize());
        self::assertSame($date, $this->fichier->getUploadDate());
        self::assertSame($expirationDate, $this->fichier->getExpirationDate());
        self::assertFalse($this->fichier->isExpired());
        self::assertNull($this->fichier->getPassword());
        self::assertSame('abc123', $this->fichier->getToken());
        self::assertSame('abc123', $this->fichier->getUrlToken());
    }

    /**
     * Test de removeTag() et removeCreator() de l'entité Fichier
     */
    public function testRemoveTagAndCreator(): void
    {
        $user = new User();
        $tag = new Tag();

        $this->fichier->addCreator($user);
        $this->fichier->addTag($tag);

        self::assertCount(1, $this->fichier->getCreator());
        self::assertCount(1, $this->fichier->getTags());

        $this->fichier->removeCreator($user);
        $this->fichier->removeTag($tag);

        self::assertCount(0, $this->fichier->getCreator());
        self::assertCount(0, $this->fichier->getTags());
    }

}