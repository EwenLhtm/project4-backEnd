<?php

namespace App\Controller;

use App\Entity\{Fichier, user};
use App\Service\{SeaweedS3Service, FichierService, RequestValidator, TagService};
use App\DTO\{UploadRequest};
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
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
        private readonly RequestValidator $requestValidator,
        private readonly TagService $tagService
    ){}

    #[Route('/upload', name: 'fichier_upload', methods: ['POST'])]
    #[OA\RequestBody(
        required: true,
        content: new OA\MediaType(
            mediaType: 'multipart/form-data',
            schema: new OA\Schema(
                type: 'object',
                properties: [
                    new OA\Property(
                        property: 'file',
                        type: 'string',
                        format: 'binary'
                    ),
                    new OA\Property(
                        property: 'expiration_time',
                        type: 'integer',
                        example: 7
                    ),
                    new OA\Property(
                        property: 'password',
                        type: 'string',
                        example: 'password123'
                    ),
                    new OA\Property(
                        property: 'tags[]',
                        type: 'array',
                        items: new OA\Items(type: 'string'),
                        example: ['tag1', 'tag2']
                    )
                ]
            ),
            encoding: [
                new OA\Encoding(
                    property: 'tags[]',
                    style: 'form',
                    explode: false
                )
            ]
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
        try {
            // Récupère l'utilisateur connecté à partir de l'ID fourni dans la requête
            $user = $this->getUser(); // Récupère l'utilisateur connecté
            
            $data = new UploadRequest();
            $file = $request->files->get('file');

            $body = $request->request->all();
            $data->file = $file ?? null;
            $data->expiration_time = $body['expiration_time'] ?? 7;
            $data->password = $body['password'] ?? null;
            $data->tags = $body['tags'] ?? [];

            $this->requestValidator->validate($data);

            // Récupère le nom original du fichier et sa taille
            $fileName = $data->file->getClientOriginalName();
            $size = $data->file->getSize();

            // Calcule la date d'expiration en fonction du temps d'expiration fourni
            $expirationDate = (new \DateTime())->modify('+' . $data->expiration_time . ' days');

            // Génère un token unique pour le fichier
            $token = bin2hex(random_bytes(16));

            $fichier = $this->fichierService->createFichier($fileName, $token, $size, $expirationDate, false, $data->password, $user, $data->tags);

            $this->seaweedS3Service->uploadFile($token, $file->getPathname(), $file->getMimeType());

            return $this->json(['message' => 'Fichier enregistré avec succès', 'fichier' => $fichier], 200, [], ['groups' => 'fichier:read']);
        } catch (UnprocessableEntityHttpException $e) {
            return new JsonResponse(['message' => 'Données invalides', 'errors' => json_decode($e->getMessage(), true)], Response::HTTP_UNPROCESSABLE_ENTITY);
        }  catch (\Exception $e) {
            return new JsonResponse(['error' => $e->getMessage()], 500);
        }
    }

    #[Route('/upload_anonymous', name: 'fichier_upload_anonymous', methods: ['POST'])]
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
    public function upload_anonymous(Request $request): JsonResponse
    {
        try {
            $user = $this->getUser(); // Récupère l'utilisateur connecté, peut être null pour un utilisateur anonyme

            if ($user) {
                return new JsonResponse(['error' => 'Vous êtes déjà connecté, utilisez l\'endpoint /upload pour les utilisateurs connectés.'], 403);
            }
            
            $data = new UploadRequest();
            $file = $request->files->get('file');

            $body = json_decode($request->getContent(), true);
            $data->file = $file ?? null;
            $data->expiration_time = $body['expiration_time'] ?? 7;
            $data->password = $body['password'] ?? null;

            $this->requestValidator->validate($data);

            // Récupère le nom original du fichier et sa taille
            $fileName = $data->file->getClientOriginalName();
            $size = $data->file->getSize();

            // Calcule la date d'expiration en fonction du temps d'expiration fourni
            $expirationDate = (new \DateTime())->modify('+' . $data->expiration_time . ' days');

            // Génère un token unique pour le fichier
            $token = bin2hex(random_bytes(16));

            $fichier = $this->fichierService->createFichier($fileName, $token, $size, $expirationDate, false, $data->password, null, []);

            $this->seaweedS3Service->uploadFile($token, $file->getPathname(), $file->getMimeType());

            return $this->json(['message' => 'Fichier enregistré avec succès', 'fichier' => $fichier], 200, [], ['groups' => 'fichier:read']);
        }catch (UnprocessableEntityHttpException $e) {
            return new JsonResponse(['message' => 'Données invalides', 'errors' => json_decode($e->getMessage(), true)], Response::HTTP_UNPROCESSABLE_ENTITY);
        }  catch (\Exception $e) {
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
    #[Route('/download/{token}', name: 'fichier_download', methods: ['POST'])]
    public function download(Request $request): Response
    {
        try {
            // /** @var User $user */
            // $user = $this->getUser(); // Récupère l'utilisateur connecté
            $fichier = $this->fichierService->getFichierByToken($request->attributes->get('token'));

            if (!$fichier) {
                return new JsonResponse(['error' => 'Fichier non trouvé'], 404);
            }

            // Vérifie si le fichier est expiré
            if ($fichier->isExpired()) {
                return new JsonResponse(['error' => 'Le fichier est expiré'], 403);
            }

            // Vérifie si le fichier est protégé par un mot de passe
            if ($fichier->getPassword()) {
                $password = $request->request->get('password');
                if (!$password || !password_verify($password, $fichier->getPassword())) {
                    return new JsonResponse(['error' => 'Mot de passe incorrect ou manquant', 'test' => $password], 403);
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

            $isPassword = false;
            if ($fichier->getPassword()) {
                $isPassword = true;
            }

            return $this->json(['message' => 'Fichier récupéré avec succès', 'fichier' => $fichier, 'password' => $isPassword], 200, [], ['groups' => 'fichier:read']);
        } catch (\Exception $e) {
            return new JsonResponse(['error' => $e->getMessage()], 500);
        }
    }

    #[Route('/history', name: 'fichier_history', methods: ['GET'])]
    #[OA\Parameter(
        name: 'tags',
        in: 'query',
        description: 'Filtrer par tag',
        required: false,
        schema: new OA\Schema(type: 'string')
    )]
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
    public function history(Request $request): JsonResponse
    {
        try {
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

            $tagSearch = $request->query->get('tags');

            if ($tagSearch) {
                $tagNames = array_map('trim', explode(',', $tagSearch));

                $tags = $this->tagService->getAllTagsByName($tagNames);

                $fichiers = array_filter($fichiers, function (Fichier $fichier) use ($tags) {
                    foreach ($fichier->getTags() as $tag) {
                        foreach ($tags as $searchedTag) {
                            $sameId = $tag->getId() !== null
                                && $searchedTag->getId() !== null
                                && $tag->getId() === $searchedTag->getId();
                            $sameName = $tag->getName() === $searchedTag->getName();

                            if ($sameId || $sameName) {
                                return true;
                            }
                        }
                    }
                    return false;
                });
            }

            return $this->json(['message' => 'Historique récupéré avec succès', 'fichiers' => $fichiers], 200, [], ['groups' => 'fichier:read']);
        } catch (\Exception $e) {
            return new JsonResponse(['error' => $e->getMessage()], 500);
        }  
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
