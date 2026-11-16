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
        $user = new User();
        $tag = new Tag();

        $user->getTags()->add($tag);

        $result = $this->tagService->getAllTags($user);

        self::assertCount(1, $result);
        self::assertSame($tag, $result[0]);
    }

    // Teste la récupération de tous les tags par nom
    public function testGetAllTagsByName(): void
    {
        $tags = [new Tag(), new Tag()];

        $this->tagRepository
            ->expects($this->once())
            ->method('findBy')
            ->with(['name' => ['sport', 'musique']])
            ->willReturn($tags);

        $result = $this->tagService->getAllTagsByName([
            'SPORT',
            'MUSIQUE'
        ]);

        self::assertSame($tags, $result);
    }

    // Teste la récupération d'un tag par son ID
    public function testGetTagById(): void
    {
        $tag = new Tag();

        $this->tagRepository
            ->expects($this->once())
            ->method('find')
            ->with(1)
            ->willReturn($tag);

        $result = $this->tagService->getTagById(1);

        self::assertSame($tag, $result);
    }

    // Teste la récupération d'un tag par son nom
    public function testGetTagByName(): void
    {
        $tag = new Tag();

        $this->tagRepository
            ->expects($this->once())
            ->method('findOneBy')
            ->with(['name' => 'sport'])
            ->willReturn($tag);

        $result = $this->tagService->getTagByName('SPORT');

        self::assertSame($tag, $result);
    }

    // Teste la création d'un nouveau tag
    public function testCreateTag(): void
    {
        $user = new User();

        $this->tagRepository
            ->expects($this->once())
            ->method('findOneBy')
            ->with(['name' => 'sport'])
            ->willReturn(null);

        $this->entityManager
            ->expects($this->once())
            ->method('persist')
            ->with($this->isInstanceOf(Tag::class));

        $this->entityManager
            ->expects($this->once())
            ->method('flush');

        $result = $this->tagService->createTag('Sport', $user);

        self::assertInstanceOf(Tag::class, $result);
        self::assertSame('Sport', $result->getName());
        self::assertSame($user, $result->getCreator());
    }

    // Teste la création d'un tag qui existe déjà, ce qui devrait lancer une exception
    public function testCreateTagThrowsExceptionWhenTagAlreadyExists(): void
    {
        $user = new User();
        $existingTag = new Tag();

        $this->tagRepository
            ->expects($this->once())
            ->method('findOneBy')
            ->with(['name' => 'sport'])
            ->willReturn($existingTag);

        $this->entityManager
            ->expects($this->never())
            ->method('persist');

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Tag already exists');

        $this->tagService->createTag('Sport', $user);
    }

    // Teste la mise à jour d'un tag existant
    public function testUpdateTag(): void
    {
        $tag = new Tag();

        $this->tagRepository
            ->expects($this->once())
            ->method('findOneBy')
            ->with(['name' => 'musique'])
            ->willReturn(null);

        $this->tagRepository
            ->expects($this->once())
            ->method('save')
            ->with($tag, true);

        $result = $this->tagService->updateTag(
            $tag,
            'Musique',
            '#FF0000'
        );

        self::assertSame($tag, $result);
        self::assertSame('Musique', $tag->getName());
    }

    // Teste la mise à jour d'un tag qui existe déjà, ce qui devrait lancer une exception
    public function testUpdateTagThrowsExceptionWhenTagAlreadyExists(): void
    {
        $tag = new Tag();
        $existingTag = new Tag();

        $this->tagRepository
            ->expects($this->once())
            ->method('findOneBy')
            ->with(['name' => 'musique'])
            ->willReturn($existingTag);

        $this->tagRepository
            ->expects($this->never())
            ->method('save');

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Tag already exists');

        $this->tagService->updateTag($tag, 'Musique', null);
    }

    // Teste la suppression d'un tag
    public function testDeleteTag(): void
    {
        $tag = new Tag();

        $this->tagRepository
            ->expects($this->once())
            ->method('remove')
            ->with($tag, true);

        $this->tagService->deleteTag($tag);
    }
}
