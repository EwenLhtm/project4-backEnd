<?php

namespace App\Tests\Unit\Service;

use App\Entity\{Tag, User, Fichier};
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\MockObject\MockObject;

// Ce test unitaire vérifie le comportement de l'entité Tag
class TagTest extends TestCase
{
    /** @var Tag&MockObject */
    private Tag $tag;

    protected function setUp(): void
    {
        $this->tag = new Tag();
    }

    /**
     * Teste l'ajout d'informations de base à l'entité Tag
     */
    public function testAddBasicInfo(): void
    {
        $User = new User();
        $Fichier = new Fichier();

        $this->tag->setName('Test Tag');
        $this->tag->setCreator($User);
        $this->tag->addFichier($Fichier);

        self::assertSame(null, $this->tag->getId());
        self::assertSame('Test Tag', $this->tag->getName());
        self::assertSame($User, $this->tag->getCreator());
        self::assertCount(1, $this->tag->getFichiers());
    }

    /**
     * Teste la suppression d'un fichier de l'entité Tag
     */
    public function testRemoveFichier(): void
    {
        $Fichier = new Fichier();

        $this->tag->addFichier($Fichier);

        self::assertCount(1, $this->tag->getFichiers());

        $this->tag->removeFichier($Fichier);

        self::assertCount(0, $this->tag->getFichiers());
    }
}