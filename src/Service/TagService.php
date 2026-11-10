<?php

namespace App\Service;

use App\Entity\{Tag, User};
use App\Repository\TagRepository;
use Doctrine\ORM\EntityManagerInterface;

class TagService
{

    public function __construct(
        private readonly TagRepository $tagRepository,
        private readonly EntityManagerInterface $entityManager
    ){}

    public function getAllTags(User $user): array
    {
        return $user->getTags()->toArray();
    }

    public function getAllTagsByName(array $names): array
    {
        return $this->tagRepository->findBy(['name' => array_map('strtolower', $names)]);
    }

    public function getTagById(int $id): ?Tag
    {
        return $this->tagRepository->find($id);
    }

    public function getTagByName(string $name): ?Tag
    {
        return $this->tagRepository->findOneBy(['name' => strtolower($name)]);
    }

    public function createTag(string $name, User $user): Tag
    {
        if ($this->tagRepository->findOneBy(['name' => strtolower($name)])) {
            throw new \InvalidArgumentException('Tag already exists');
        }

        $tag = new Tag();
        $tag->setName($name);
        $tag->setCreator($user);

        $this->entityManager->persist($tag);
        $this->entityManager->flush();

        return $tag;
    }

    public function updateTag(Tag $tag, string $name, ?string $color): Tag
    {
        if ($this->tagRepository->findOneBy(['name' => strtolower($name)])) {
            throw new \InvalidArgumentException('Tag already exists');
        }
        $tag->setName($name);

        $this->tagRepository->save($tag, true);

        return $tag;
    }

    public function deleteTag(Tag $tag): void
    {
        $this->tagRepository->remove($tag, true);
    }
}