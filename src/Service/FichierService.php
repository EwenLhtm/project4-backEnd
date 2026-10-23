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
        private readonly EntityManagerInterface $entityManager
    ){}

    public function getAllFichiers(User $user): array
    {
        return $this->fichierRepository->findBy(['creator' => $user]);
    }

    public function getFichierById(int $id): ?Fichier
    {
        // TODO : Avoir uniquement le fichier si il appartient à l'utilisateur connecté
        return $this->fichierRepository->find($id);
    }

    public function createFichier(string $name, string $token, int $size, \DateTime $expiration_date, bool $isExpired, ?string $password, User $user, array $tags): Fichier
    {
        $fichier = new Fichier();
        $fichier->setName($name);
        $fichier->setToken($token);
        $fichier->setSize($size);
        $fichier->setExpirationDate($expiration_date);
        $fichier->setIsExpired($isExpired);
        $fichier->setPassword($password);
        $fichier->addCreator($user);

        foreach ($tags as $tag) {
            $fichier->addTag($tag);
        }

        $this->entityManager->persist($fichier);
        $this->entityManager->flush();

        return $fichier;
    }

    public function updateFichier(Fichier $fichier, string $name, string $token, int $size, \DateTime $expiration_date, bool $isExpired, ?string $password): Fichier
    {
        // TODO : Modifier uniquement le fichier si il appartient à l'utilisateur connecté
        $fichier->setName($name);
        $fichier->setToken($token);
        $fichier->setSize($size);
        $fichier->setExpirationDate($expiration_date);
        $fichier->setIsExpired($isExpired);
        $fichier->setPassword($password);

        $this->fichierRepository->save($fichier, true);

        return $fichier;
    }

    public function deleteFichier(Fichier $fichier): void
    {
        // TODO : Supprimer uniquement le fichier si il appartient à l'utilisateur connecté
        $this->fichierRepository->remove($fichier, true);
    }
}