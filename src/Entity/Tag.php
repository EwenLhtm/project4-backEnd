<?php

namespace App\Entity;

use App\Repository\TagRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: TagRepository::class)]
class Tag
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Groups(['fichier:read'])]
    private ?string $name = null;

    #[ORM\ManyToOne(inversedBy: 'tags')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $Creator = null;

    /**
     * @var Collection<int, Fichier>
     */
    #[ORM\ManyToMany(targetEntity: Fichier::class, inversedBy: 'tags')]
    private Collection $Fichiers;

    public function __construct()
    {
        $this->Fichiers = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getCreator(): ?User
    {
        return $this->Creator;
    }

    public function setCreator(?User $Creator): static
    {
        $this->Creator = $Creator;

        return $this;
    }

    /**
     * @return Collection<int, Fichier>
     */
    public function getFichiers(): Collection
    {
        return $this->Fichiers;
    }

    public function addFichier(Fichier $fichier): static
    {
        if (!$this->Fichiers->contains($fichier)) {
            $this->Fichiers->add($fichier);
        }

        return $this;
    }

    public function removeFichier(Fichier $fichier): static
    {
        $this->Fichiers->removeElement($fichier);

        return $this;
    }
}
