<?php

namespace App\Service;

use App\Entity\Fichier;
use App\Entity\User;
use App\Repository\FichierRepository;
use Doctrine\ORM\EntityManagerInterface;

class FichierService
{

    public function __construct(
        private readonly FichierRepository $fichierRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly TagService $tagService,
        private readonly SeaweedS3Service $seaweedS3Service
    ){}

    public function getAllFichiers(User $user): array
    {
        return $this->fichierRepository->findBy(['creator' => $user]);
    }

    public function getFichierById(int $id, User $user): ?Fichier
    {
        $fichier = $this->fichierRepository->find($id);

        if ($fichier && !$fichier->getCreator()->contains($user)) {
            return null; // L'utilisateur n'est pas le créateur du fichier
        }

        return $fichier;
    }

    public function getFichierByToken(string $token): ?Fichier
    {
        return $this->fichierRepository->findOneBy(['url_token' => $token]);
    }

    public function createFichier(string $name, string $token, int $size, \DateTime $expiration_date, bool $isExpired, ?string $password, ?User $user, array $tags): Fichier
    {
        $fichier = new Fichier();
        $fichier->setName($name);
        $fichier->setToken($token);
        $fichier->setUrlToken(bin2hex(random_bytes(5))); // Génère un token aléatoire pour l'URL
        $fichier->setSize($size);
        $fichier->setUploadDate(new \DateTime());
        $fichier->setExpirationDate($expiration_date);
        $fichier->setIsExpired($isExpired);

        // Vérifie si un mot de passe est fourni et si oui, on le crypté avant de le stocker
        if ($password) {
            $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
            $fichier->setPassword($hashedPassword);
        } else {
            $fichier->setPassword(null);
        }
        
        if ($user) {
            $fichier->addCreator($user);
        }

        $this->entityManager->persist($fichier);

        foreach ($tags as $tagName) {
            $tag = $this->tagService->getTagByName($tagName);
            if (!$tag) {
                $tag = $this->tagService->createTag($tagName, $user);
            }

            if ($fichier->getTags()->contains($tag)) {
                continue; // Le tag est déjà associé au fichier, on passe au suivant
            }

            $fichier->addTag($tag);
        }
        
        $this->entityManager->flush();

        return $fichier;
    }

    public function updateFichier(Fichier $fichier, User $user, string $name, string $token, int $size, \DateTime $expiration_date, bool $isExpired, ?string $password, array $tags): Fichier
    {
        if (!$fichier->getCreator()->contains($user)) {
            throw new \Exception("L'utilisateur n'est pas le créateur du fichier.");
        }

        $fichier->setName($name);
        $fichier->setToken($token);
        $fichier->setSize($size);
        $fichier->setExpirationDate($expiration_date);
        $fichier->setIsExpired($isExpired);

        // Vérifie si un mot de passe est fourni et si oui, on le crypté avant de le stocker
        if ($password) {
            $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
            $fichier->setPassword($hashedPassword);
        }

        // Gestion des tags
        foreach ($tags as $tagName) {
            $tag = $this->tagService->getTagByName($tagName);
            if (!$tag) {
                $tag = $this->tagService->createTag($tagName, $user);
            }

            if (!$fichier->getTags()->contains($tag)) {
                $fichier->addTag($tag); // Ajoute le tag au fichier si ce n'est pas déjà fait
            }
        }

        $this->fichierRepository->save($fichier, true);

        return $fichier;
    }

    public function deleteFichier(Fichier $fichier, User $user): void
    {
        if (!$fichier->getCreator()->contains($user)) {
            throw new \Exception("L'utilisateur n'est pas le créateur du fichier.");
        }

        $this->fichierRepository->remove($fichier, true);
    }

    public function autoDelete(Fichier $fichier): void
    {
        $fichier->setIsExpired(true);
        $this->fichierRepository->save($fichier, true);

        // Supprime le fichier du stockage SeaweedFS
        $this->seaweedS3Service->delete($fichier->getToken());
    }
}