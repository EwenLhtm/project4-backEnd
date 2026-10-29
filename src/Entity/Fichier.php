<?php

namespace App\Entity;

use App\Repository\FichierRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: FichierRepository::class)]
class Fichier
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['fichier:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Groups(['fichier:read'])]
    private ?string $name = null;

    #[ORM\Column(length: 255)]
    #[Groups(['fichier:read'])]
    private ?string $token = null;

    #[ORM\Column(length: 255)]
    #[Groups(['fichier:read'])]
    private ?string $url_token = null;

    #[ORM\Column]
    #[Groups(['fichier:read'])]
    private ?int $size = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    #[Groups(['fichier:read'])]
    private ?\DateTime $upload_date = null;

    #[ORM\Column]
    #[Groups(['fichier:read'])]
    private ?\DateTime $expiration_date = null;

    #[ORM\Column]
    #[Groups(['fichier:read'])]
    private ?bool $isExpired = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $password = null;

    /**
     * @var Collection<int, User>
     */
    #[ORM\ManyToMany(targetEntity: User::class, inversedBy: 'fichiers')]
    private Collection $creator;

    /**
     * @var Collection<int, Tag>
     */
    #[ORM\OneToMany(targetEntity: Tag::class, mappedBy: 'fichier')]
    private Collection $tags;

    public function __construct()
    {
        $this->creator = new ArrayCollection();
        $this->tags = new ArrayCollection();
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

    public function getToken(): ?string
    {
        return $this->token;
    }

    public function setToken(string $token): static
    {
        $this->token = $token;

        return $this;
    }

    public function getUrlToken(): ?string
    {
        return $this->url_token;
    }

    public function setUrlToken(string $url_token): static
    {
        $this->url_token = $url_token;

        return $this;
    }

    public function getSize(): ?int
    {
        return $this->size;
    }

    public function setSize(int $size): static
    {
        $this->size = $size;

        return $this;
    }

    public function getUploadDate(): ?\DateTime
    {
        return $this->upload_date;
    }

    public function setUploadDate(\DateTime $upload_date): static
    {
        $this->upload_date = $upload_date;

        return $this;
    }

    public function getExpirationDate(): ?\DateTime
    {
        return $this->expiration_date;
    }

    public function setExpirationDate(\DateTime $expiration_date): static
    {
        $this->expiration_date = $expiration_date;

        return $this;
    }

    public function isExpired(): ?bool
    {
        return $this->isExpired;
    }

    public function setIsExpired(bool $isExpired): static
    {
        $this->isExpired = $isExpired;

        return $this;
    }

    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(?string $password): static
    {
        $this->password = $password;

        return $this;
    }

    /**
     * @return Collection<int, User>
     */
    public function getCreator(): Collection
    {
        return $this->creator;
    }

    public function addCreator(User $creator): static
    {
        if (!$this->creator->contains($creator)) {
            $this->creator->add($creator);
        }

        return $this;
    }

    public function removeCreator(User $creator): static
    {
        $this->creator->removeElement($creator);

        return $this;
    }

    /**
    * @return Collection<int, Tag>
    */
    public function getTags(): Collection
    {
        return $this->tags;
    }

    public function addTag(Tag $tag): static
    {
        if (!$this->tags->contains($tag)) {
            $this->tags->add($tag);
            $tag->setFichier($this);
        }

        return $this;
    }

    public function removeTag(Tag $tag): static
    {
        if ($this->tags->removeElement($tag)) {
            // set the owning side to null (unless already changed)
            if ($tag->getFichier() === $this) {
                $tag->setFichier(null);
            }
        }

        return $this;
    }

    /**
     * Vérifie si l'extension d'un fichier est autorisée.
     *
     * @param string $filename Le nom du fichier.
     * @return bool True si l'extension est autorisée, false sinon.
     */
    public static function isExtensionAllowed(string $filename): bool
    {
        $BLOCKED_EXTENSIONS = [
            // Exécutables Windows
            'exe', 'msi', 'com', 'scr', 'pif',

            // Scripts Windows
            'bat', 'cmd', 'ps1', 'vbs', 'vbe', 'wsf', 'wsh',

            // Scripts et exécutables système
            'sh', 'bash', 'bin', 'dll', 'sys', 'so',

            // Scripts web potentiellement dangereux
            'php', 'phtml', 'phar', 'cgi', 'pl', 'py',

            // Fichiers de raccourcis et d'installation
            'lnk', 'reg', 'hta', 'jar',
        ];

        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        return !in_array($extension, $BLOCKED_EXTENSIONS);
    }


}
