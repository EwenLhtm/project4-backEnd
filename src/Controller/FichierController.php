<?php

namespace App\Controller;

use App\Service\SeaweedS3Service;
use App\Service\FichierService;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api')]
final class FichierController extends AbstractController
{
    public function __construct(
        private readonly SeaweedS3Service $seaweedS3Service,
        private readonly FichierService $fichierService,
        private readonly UserRepository $userRepository
    ){}

    #[Route('/upload', name: 'fichier_upload', methods: ['POST'])]
    public function upload(Request $request): JsonResponse
    {
        $file = $request->files->get('file');

        // Récupère l'utilisateur connecté à partir de l'ID fourni dans la requête
        // TODO : Récupérer l'utilisateur connecté à partir du token d'authentification
        $user = $this->userRepository->find($request->request->get('user_id')); // Récupère l'utilisateur connecté

        if (!$file) {
            return new JsonResponse(['error' => 'No file provided'], 400);
        }

        try {
            $fileName = $file->getClientOriginalName();
            $size = $file->getSize();
            $expirationDate = new \datetime('+7 days'); // Par défaut, le fichier expire dans 7 jours
            $password = $request->request->get('password'); // Récupère le mot de passe si fourni

            // Génère un token unique pour le fichier
            $token = bin2hex(random_bytes(16));

            $fichier = $this->fichierService->createFichier($fileName, $token, $size, $expirationDate, false, $password, $user);

            $this->seaweedS3Service->uploadFile($token, $file->getPathname(), $file->getMimeType());

            return new JsonResponse(['message' => 'Fichier enregistré avec succès', 'fichier' => $fichier], 200);
        } catch (\Exception $e) {
            return new JsonResponse(['error' => $e->getMessage()], 500);
        }
    }

}
