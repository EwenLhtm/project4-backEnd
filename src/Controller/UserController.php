<?php

namespace App\Controller;

use App\Service\RequestValidator;
use App\DTO\{RegisterRequest, LoginRequest};
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use OpenApi\Attributes as OA;

use App\Service\UserService;

#[OA\Tag(name: 'User')]
#[Route('/api')]
final class UserController extends AbstractController
{
    public function __construct(
        private readOnly UserService $userService,
        private readOnly RequestValidator $requestValidator,
        private readOnly JWTTokenManagerInterface $jwtManager
    ){}

    #[Route('/login', name: 'login', methods: ['POST'])]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            type: 'object',
            properties: [
                new OA\Property(property: 'email', type: 'string', example: 'jDoe@gmail.com'),
                new OA\Property(property: 'password', type: 'string', example: 'jdoemdp127')
            ]
        )
    )]
    #[OA\Response(
        response: 200,
        description: 'Login successful',
        content: new OA\JsonContent(
            type: 'object',
            properties: [
                new OA\Property(property: 'message', type: 'string', example: 'Login successful'),
                new OA\Property(property: 'token', type: 'string', example: 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...')
            ]
        )
    )]
    public function login(Request $request): JsonResponse
    {
        try {
            $data = new LoginRequest();

            $body = json_decode($request->getContent(), true);
            $data->email = $body['email'] ?? null;
            $data->password = $body['password'] ?? null;

            $this->requestValidator->validate($data);

            $user = $this->userService->login($data->email, $data->password);

            if ($user) {
                $token = $this->jwtManager->create($user);
                return new JsonResponse(['message' => 'Connexion réussie', 'token' => $token], Response::HTTP_OK);
            } else {
                return new JsonResponse(['message' => 'Identifiants invalides'], Response::HTTP_UNAUTHORIZED);
            }
        } catch (UnprocessableEntityHttpException $e) {
            return new JsonResponse(['message' => 'Données invalides', 'errors' => json_decode($e->getMessage(), true)], Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (\Exception $e) {
            return new JsonResponse(['message' => 'Une erreur est survenue: ' . $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/register', name: 'register', methods: ['POST'])]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            type: 'object',
            properties: [
                new OA\Property(property: 'email', type: 'string', example: 'jDoe@gmail.com'),
                new OA\Property(property: 'password', type: 'string', example: 'jdoemdp127'),
                new OA\Property(property: 'passwordConfirmation', type: 'string', example: 'jdoemdp127')
            ]
        )
    )]
    #[OA\Response(
        response: 201,
        description: 'Registration successful',
        content: new OA\JsonContent(
            type: 'object',
            properties: [
                new OA\Property(property: 'message', type: 'string', example: 'Registration successful'),
                new OA\Property(property: 'user', type: 'object', properties: [
                    new OA\Property(property: 'id', type: 'integer', example: 1),
                    new OA\Property(property: 'email', type: 'string', example: 'jhon.doe@example.com')
                ])
            ]
        )
    )]
    public function register(Request $request): JsonResponse
    {
        try {
            $data = new RegisterRequest();

            $body = json_decode($request->getContent(), true);

            if (!is_array($body)) {
                return new JsonResponse(['message' => 'Le JSON est invalide'], Response::HTTP_BAD_REQUEST);
            }

            $data->email = $body['email'] ?? null;
            $data->password = $body['password'] ?? null;
            $data->passwordConfirmation = $body['passwordConfirmation'] ?? null;
            
            $this->requestValidator->validate($data);

            if ($this->userService->getUserByEmail($data->email)) {
                return new JsonResponse(['message' => "L'email existe déjà"], Response::HTTP_CONFLICT);
            }

            $user = $this->userService->register($data->email, $data->password);

            return new JsonResponse(['message' => 'Enregistrement réussi', 'user' => ['id' => $user->getId(), 'email' => $user->getEmail()]], Response::HTTP_CREATED);
        } catch (UnprocessableEntityHttpException $e) {
            return new JsonResponse(['message' => 'Données invalides', 'errors' => json_decode($e->getMessage(), true)], Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (\Exception $e) {
            return new JsonResponse(['message' => 'Une erreur est survenue: ' . $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
