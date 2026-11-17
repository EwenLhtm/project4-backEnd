<?php

namespace App\Tests\Unit\Service;

use App\Entity\Tag;
use App\Entity\User;
use App\Repository\TagRepository;
use App\Service\TagService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\MockObject\MockObject;

class TagServiceTest extends TestCase
{
    /** @var TagRepository&MockObject */
    private TagRepository $tagRepository;
    /** @var EntityManagerInterface&MockObject */
    private EntityManagerInterface $entityManager;
    /** @var TagService&MockObject */
    private TagService $tagService;

    protected function setUp(): void
    {
        $this->tagRepository = $this->createMock(TagRepository::class);
        $this->entityManager = $this->createMock(EntityManagerInterface::class);

        $this->tagService = new TagService(
            $this->tagRepository,
            $this->entityManager
        );
    }

    // Teste la récupération de tous les tags pour un utilisateur donné
    public function testGetAllTags(): void
    {
        // Crée un utilisateur et un tag associé
        $user = new User();
        $tag = new Tag();

        $user->getTags()->add($tag);

        // Appelle la méthode getAllTags du service et vérifie que le tag est bien récupéré
        $result = $this->tagService->getAllTags($user);

        self::assertCount(1, $result);
        self::assertSame($tag, $result[0]);
    }

    // Teste la récupération de tous les tags par nom
    public function testGetAllTagsByName(): void
    {
        // Crée un tableau de tags simulés
        $tags = [new Tag(), new Tag()];

        // Configure le mock du repository pour retourner les tags simulés lorsque la méthode findBy est appelée avec les noms spécifiés
        $this->tagRepository
            ->expects($this->once())
            ->method('findBy')
            ->with(['name' => ['sport', 'musique']])
            ->willReturn($tags);

        // Appelle la méthode getAllTagsByName du service et vérifie que les tags sont bien récupérés
        $result = $this->tagService->getAllTagsByName([
            'SPORT',
            'MUSIQUE'
        ]);

        // Vérifie que le résultat contient les tags simulés
        self::assertSame($tags, $result);
    }

    // Teste la récupération d'un tag par son ID
    public function testGetTagById(): void
    {
        // Crée un tag simulé
        $tag = new Tag();

        // Configure le mock du repository pour retourner le tag simulé lorsque la méthode find est appelée avec l'ID spécifié
        $this->tagRepository
            ->expects($this->once())
            ->method('find')
            ->with(1)
            ->willReturn($tag);

        // Appelle la méthode getTagById du service et vérifie que le tag est bien récupéré
        $result = $this->tagService->getTagById(1);

        // Vérifie que le résultat est le tag simulé
        self::assertSame($tag, $result);
    }

    // Teste la récupération d'un tag par son nom
    public function testGetTagByName(): void
    {
        // Crée un tag simulé
        $tag = new Tag();

        // Configure le mock du repository pour retourner le tag simulé lorsque la méthode findOneBy est appelée avec le nom spécifié
        $this->tagRepository
            ->expects($this->once())
            ->method('findOneBy')
            ->with(['name' => 'sport'])
            ->willReturn($tag);

        // Appelle la méthode getTagByName du service et vérifie que le tag est bien récupéré
        $result = $this->tagService->getTagByName('SPORT');

        // Vérifie que le résultat est le tag simulé
        self::assertSame($tag, $result);
    }

    // Teste la création d'un nouveau tag
    public function testCreateTag(): void
    {
        // Crée un utilisateur simulé
        $user = new User();

        // Configure le mock du repository pour retourner null lorsque la méthode findOneBy est appelée avec le nom spécifié, indiquant que le tag n'existe pas encore
        $this->tagRepository
            ->expects($this->once())
            ->method('findOneBy')
            ->with(['name' => 'sport'])
            ->willReturn(null);

        // Configure le mock de l'EntityManager pour s'assurer que la méthode persist() est appelée avec une instance de Tag
        $this->entityManager
            ->expects($this->once())
            ->method('persist')
            ->with($this->isInstanceOf(Tag::class));

        // Configure le mock de l'EntityManager pour s'assurer que la méthode flush() est appelée une fois
        $this->entityManager
            ->expects($this->once())
            ->method('flush');

        // Appelle la méthode createTag du service et vérifie que le tag est bien créé
        $result = $this->tagService->createTag('Sport', $user);

        // Vérifie que le résultat est une instance de Tag et que ses propriétés sont correctement définies
        self::assertInstanceOf(Tag::class, $result);
        self::assertSame('Sport', $result->getName());
        self::assertSame($user, $result->getCreator());
    }

    // Teste la création d'un tag qui existe déjà, ce qui devrait lancer une exception
    public function testCreateTagThrowsExceptionWhenTagAlreadyExists(): void
    {
        // Crée un utilisateur simulé
        $user = new User();
        $existingTag = new Tag();

        // Configure le mock du repository pour retourner un tag existant lorsque la méthode findOneBy est appelée avec le nom spécifié, indiquant que le tag existe déjà
        $this->tagRepository
            ->expects($this->once())
            ->method('findOneBy')
            ->with(['name' => 'sport'])
            ->willReturn($existingTag);

        // Configure le mock de l'EntityManager pour s'assurer que la méthode persist() n'est jamais appelée, car le tag ne doit pas être créé
        $this->entityManager
            ->expects($this->never())
            ->method('persist');

        // Configure le mock de l'EntityManager pour s'assurer que la méthode flush() n'est jamais appelée, car le tag ne doit pas être créé
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Tag already exists');

        // Appelle la méthode createTag du service, ce qui devrait lancer une exception
        $this->tagService->createTag('Sport', $user);
    }

    // Teste la mise à jour d'un tag existant
    public function testUpdateTag(): void
    {
        // Crée un tag simulé
        $tag = new Tag();

        // Configure le mock du repository pour retourner null lorsque la méthode findOneBy est appelée avec le nom spécifié, indiquant que le tag n'existe pas encore
        $this->tagRepository
            ->expects($this->once())
            ->method('findOneBy')
            ->with(['name' => 'musique'])
            ->willReturn(null);

        // Configure le mock du repository pour s'assurer que la méthode save() est appelée avec le tag mis à jour
        $this->tagRepository
            ->expects($this->once())
            ->method('save')
            ->with($tag, true);

        // Appelle la méthode updateTag du service et vérifie que le tag est bien mis à jour
        $result = $this->tagService->updateTag(
            $tag,
            'Musique',
            '#FF0000'
        );

        // Vérifie que le résultat est le tag mis à jour et que ses propriétés sont correctement définies
        self::assertSame($tag, $result);
        self::assertSame('Musique', $tag->getName());
    }

    // Teste la mise à jour d'un tag qui existe déjà, ce qui devrait lancer une exception
    public function testUpdateTagThrowsExceptionWhenTagAlreadyExists(): void
    {
        // Crée un tag simulé et un tag existant
        $tag = new Tag();
        $existingTag = new Tag();

        // Configure le mock du repository pour retourner un tag existant lorsque la méthode findOneBy est appelée avec le nom spécifié, indiquant que le tag existe déjà
        $this->tagRepository
            ->expects($this->once())
            ->method('findOneBy')
            ->with(['name' => 'musique'])
            ->willReturn($existingTag);

        // Configure le mock du repository pour s'assurer que la méthode save() n'est jamais appelée, car le tag ne doit pas être mis à jour
        $this->tagRepository
            ->expects($this->never())
            ->method('save');

        // Configure le mock de l'EntityManager pour s'assurer que la méthode flush() n'est jamais appelée, car le tag ne doit pas être mis à jour
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Tag already exists');

        // Appelle la méthode updateTag du service, ce qui devrait lancer une exception
        $this->tagService->updateTag($tag, 'Musique', null);
    }

    // Teste la suppression d'un tag
    public function testDeleteTag(): void
    {
        // Crée un tag simulé
        $tag = new Tag();

        // Configure le mock du repository pour s'assurer que la méthode remove() est appelée avec le tag à supprimer
        $this->tagRepository
            ->expects($this->once())
            ->method('remove')
            ->with($tag, true);

        // Appelle la méthode deleteTag du service et vérifie que le tag est bien supprimé
        $this->tagService->deleteTag($tag);
    }
}
