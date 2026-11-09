<?php

namespace App\Controller;

use App\Entity\Fichier;
use App\Entity\User;
use App\Service\SeaweedS3Service;
use App\Service\FichierService;
use App\Repository\FichierRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Routing\Attribute\Route;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;

#[OA\Tag(name: 'Fichier')]
#[Route('/api')]
final class FichierController extends AbstractController
{
    public function __construct(
        private readonly SeaweedS3Service $seaweedS3Service,
        private readonly FichierService $fichierService,
    ){}

    #[Route('/upload', name: 'fichier_upload', methods: ['POST'])]
    #[OA\RequestBody(
        required: true,
        content: new OA\MediaType(
            mediaType: 'multipart/form-data',
            schema: new OA\Schema(
                type: 'object',
                properties: [
                    new OA\Property(property: 'file',type: 'string',format: 'binary'),
                    new OA\Property(property: 'expiration_time',type: 'integer',example: 7),
                    new OA\Property(property: 'password',type: 'string',example: 'password123'),
                    new OA\Property(property: 'tags',type: 'array',items: new OA\Items(type: 'string'),example: ['tag1', 'tag2'])
                ]
            )
        )
    )]
    #[OA\Response(
        response: 200,
        description: 'File uploaded successfully',
        content: new OA\JsonContent(
            type: 'object',
            properties: [
                new OA\Property(property: 'message', type: 'string', example: 'Fichier enregistré avec succès'),
                new OA\Property(property: 'fichier', ref: new Model( type: Fichier::class, groups: ['fichier:read']))
            ]
        )
    )]
    public function upload(Request $request): JsonResponse
    {
        $file = $request->files->get('file');

        // Récupère l'utilisateur connecté à partir de l'ID fourni dans la requête
        $user = $this->getUser(); // Récupère l'utilisateur connecté

        // Vérifie si le fichier est trouvé
        if (!$file) {
            return new JsonResponse(['error' => 'Aucun fichier fourni'], 400);
        }

        try {
            // Récupère le nom original du fichier et sa taille
            $fileName = $file->getClientOriginalName();
            $size = $file->getSize();

            // Vérifie si la taille du fichier dépasse la limite autorisée
            if ($size > 1024 * 1024 * 1024) { // Limite de taille de fichier à 1 Go
                return new JsonResponse(['error' => 'Le fichier est trop volumineux. La taille maximale autorisée est de 1 Go.'], 400);
            }
            // On définit la date d'expiration du fichier en fonction de l'entrée de l'utilisateur ou par défaut à 7 jours
            $expirationTime = $request->request->get('expiration_time'); // Récupère le temps d'expiration si fourni
            if ($expirationTime && $expirationTime <= 7 && $expirationTime >= 1) {
                $expirationDate = new \datetime('+' . $expirationTime . ' days');
            } else {
                $expirationDate = new \datetime('+7 days'); // Par défaut, le fichier expire dans 7 jours
            }

            // Récupère le mot de passe si fourni et vérifie sa longueur
            $password = $request->request->get('password'); // Récupère le mot de passe si fourni
            if (!$password || strlen($password) === 0) {
                $password = null; // Si aucun mot de passe n'est fourni, on le définit à null
            } else if (strlen($password) < 6) {
                return new JsonResponse(['error' => 'Le mot de passe doit contenir au moins 6 caractères.'], 400);
            }

            // On récupère le tableau de tags si fourni, sinon on le définit à un tableau vide
            $tags = $request->request->get('tags'); // Récupère les tags si fournis
            if (!$tags) {
                $tags = []; // Si aucun tag n'est fourni, on le définit à un tableau vide
            } else {
                // On vérifie que les tags sont bien un tableau
                if (!is_array($tags)) {
                    return new JsonResponse(['error' => 'Les tags doivent être fournis sous forme de tableau.'], 400);
                }
            }
            
            // Vérifie si l'extension du fichier est autorisée
            if (!Fichier::isExtensionAllowed($fileName)) {
                return new JsonResponse(['error' => 'Extension de fichier non autorisée'], 400);
            }
            
            // Génère un token unique pour le fichier
            $token = bin2hex(random_bytes(16));

            $fichier = $this->fichierService->createFichier($fileName, $token, $size, $expirationDate, false, $password, $user, $tags);

            $this->seaweedS3Service->uploadFile($token, $file->getPathname(), $file->getMimeType());

            return new JsonResponse(['message' => 'Fichier enregistré avec succès', 'fichier' => $fichier], 200);
        } catch (\Exception $e) {
            return new JsonResponse(['error' => $e->getMessage()], 500);
        }
    }
    
    #[OA\Parameter(
        name: 'token',
        in: 'path',
        description: 'Token du fichier',
        required: true,
        schema: new OA\Schema(type: 'string')
    )]
    #[OA\Response(
        response: 200,
        description: 'File downloaded successfully',
        content: new OA\JsonContent(
            type: 'object',
            properties: [
                new OA\Property(property: 'message', type: 'string', example: 'Fichier téléchargé avec succès')
            ]
        )
    )]
    #[Route('/download/{token}', name: 'fichier_download', methods: ['GET'])]
    public function download(Request $request): Response
    {
        try {
            /** @var User $user */
            $user = $this->getUser(); // Récupère l'utilisateur connecté
            $fichier = $this->fichierService->getFichierByToken($request->attributes->get('token'));

            if (!$fichier) {
                return new JsonResponse(['error' => 'Fichier non trouvé'], 404);
            }

            // Vérifie si le fichier appartient à l'utilisateur connecté
            if (!$fichier->getCreator()->contains($user)) {
                return new JsonResponse(['error' => 'Vous n\'avez pas la permission de télécharger ce fichier'], 403);
            }

            // Vérifie si le fichier est expiré
            if ($fichier->isExpired()) {
                return new JsonResponse(['error' => 'Le fichier est expiré'], 403);
            }

            // Vérifie si le fichier est protégé par un mot de passe
            if ($fichier->getPassword()) {
                $password = $request->request->get('password');
                if (!$password || !password_verify($password, $fichier->getPassword())) {
                    return new JsonResponse(['error' => 'Mot de passe incorrect ou manquant'], 403);
                }
            }

            $downloadFichier = $this->seaweedS3Service->download($fichier->getToken());

            $response = new StreamedResponse( function () use ($downloadFichier) {
                while (!$downloadFichier->eof()) {
                    echo $downloadFichier->read(1024);

                    if (connection_aborted()) {
                        break;
                    }
                }

                $downloadFichier->close();
            });

            $response->headers->set(
                'content-type',
                'application/octet-stream'
            );

            $response->headers->set(
                'content-disposition',
                HeaderUtils::makeDisposition(
                    HeaderUtils::DISPOSITION_ATTACHMENT,
                    $fichier->getName()
                )
            );

            return $response;
        }catch (\Exception $e) {
            return new JsonResponse(['error' => $e->getMessage()], 500);
        }
    }

    #[Route('/info/{token}', name: 'fichier_info', methods: ['GET'])]
    #[OA\Parameter(
        name: 'token',
        in: 'path',
        description: 'Token du fichier',
        required: true,
        schema: new OA\Schema(type: 'string')
    )]
    #[OA\Response(
        response: 200,
        description: 'File info retrieved successfully',
        content: new OA\JsonContent(
            type: 'object',
            properties: [
                new OA\Property(property: 'message', type: 'string', example: 'Fichier récupéré avec succès'),
                new OA\Property(property: 'fichier', ref: new Model( type: Fichier::class, groups: ['fichier:read']))
            ]
        )
    )]
    public function info(string $token): JsonResponse
    {
        try {
            $fichier = $this->fichierService->getFichierByToken($token);

            if (!$fichier) {
                return new JsonResponse(['error' => 'Fichier non trouvé'], 404);
            }

            return $this->json(['message' => 'Fichier récupéré avec succès', 'fichier' => $fichier], 200, [], ['groups' => 'fichier:read']);
        } catch (\Exception $e) {
            return new JsonResponse(['error' => $e->getMessage()], 500);
        }
    }

    #[Route('/history', name: 'fichier_history', methods: ['GET'])]
    #[OA\Response(
        response: 200,
        description: 'File history retrieved successfully',
        content: new OA\JsonContent(
            type: 'object',
            properties: [
                new OA\Property(property: 'message', type: 'string', example: 'Historique récupéré avec succès'),
                new OA\Property(
                    property: 'fichiers', 
                    type: 'array', 
                    items: new OA\Items(type: 'object', ref: new Model( type: Fichier::class, groups: ['fichier:read']))
                )
            ]
        )
    )]
    public function history(): JsonResponse
    {

        // Récupère l'utilisateur connecté à partir de l'ID fourni dans la requête
        /** @var User $user */
        $user = $this->getUser(); // Récupère l'utilisateur connecté

        if (!$user) {
            return new JsonResponse(['error' => 'User not found'], 404);
        }

        // Filtre les fichiers pour ne garder que ceux qui ne sont pas expirés
        $fichiers = array_filter($user->getFichiers()->toArray(), function (Fichier $fichier) {
            return !$fichier->isExpired();
        });

        return $this->json(['message' => 'Historique récupéré avec succès', 'fichiers' => $fichiers], 200, [], ['groups' => 'fichier:read']);
    }

    #[Route('/delete/{id}', name: 'fichier_delete', methods: ['DELETE'])]
    #[OA\Parameter(
        name: 'id',
        in: 'path',
        description: 'ID du fichier',
        required: true,
        schema: new OA\Schema(type: 'integer')
    )]
    #[OA\Response(
        response: 200,
        description: 'File deleted successfully',
        content: new OA\JsonContent(
            type: 'object',
            properties: [
                new OA\Property(property: 'message', type: 'string', example: 'Fichier supprimé avec succès')
            ]
        )
    )]
    public function delete(int $id): JsonResponse
    {
        try {
            /** @var User $user */
            $user = $this->getUser(); // Récupère l'utilisateur connecté
            $fichier = $this->fichierService->getFichierById($id, $user);

            if (!$fichier) {
                return new JsonResponse(['error' => 'Fichier non trouvé ou vous n\'êtes pas le créateur'], 404);
            }

            $this->seaweedS3Service->delete($fichier->getToken());
            $this->fichierService->deleteFichier($fichier, $user);

            return new JsonResponse(['message' => 'Fichier supprimé avec succès'], 200);
        } catch (\Exception $e) {
            return new JsonResponse(['error' => $e->getMessage()], 500);
        }
    }

}
