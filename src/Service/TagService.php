<?php

namespace App\Service;

use App\Entity\Tag;
use App\Repository\TagRepository;

class TagService
{
    private TagRepository $tagRepository;

    public function __construct(TagRepository $tagRepository)
    {
        $this->tagRepository = $tagRepository;
    }

    public function getAllTags(): array
    {
        return $this->tagRepository->findAll();
    }

    public function getTagById(int $id): ?Tag
    {
        return $this->tagRepository->find($id);
    }

    public function createTag(string $name, ?string $color): Tag
    {
        $tag = new Tag();
        $tag->setName($name);
        $tag->setColor($color);

        $this->tagRepository->save($tag, true);

        return $tag;
    }

    public function updateTag(Tag $tag, string $name, ?string $color): Tag
    {
        $tag->setName($name);
        $tag->setColor($color);

        $this->tagRepository->save($tag, true);

        return $tag;
    }

    public function deleteTag(Tag $tag): void
    {
        $this->tagRepository->remove($tag, true);
    }
}