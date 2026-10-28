<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;

use App\Service\UserService;

#[Route('/api')]
final class UserController extends AbstractController
{
    public function __construct(
        private readOnly UserService $userService,
        private readOnly JWTTokenManagerInterface $jwtManager
    ){}

    #[Route('/login', name: 'login', methods: ['POST'])]
    public function login(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $email = $data['email'] ?? '';
        $password = $data['password'] ?? '';

        try {
            $user = $this->userService->login($email, $password);

            if ($user) {
                $token = $this->jwtManager->create($user);
                return new JsonResponse(['message' => 'Login successful', 'token' => $token], Response::HTTP_OK);
            } else {
                return new JsonResponse(['message' => 'Invalid credentials'], Response::HTTP_UNAUTHORIZED);
            }
        } catch (\Exception $e) {
            return new JsonResponse(['message' => 'An error occurred: ' . $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/register', name: 'register', methods: ['POST'])]
    public function register(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $email = $data['email'] ?? '';
        $password = $data['password'] ?? '';

        if (empty($email) || empty($password)) {
            return new JsonResponse(['message' => 'Email and password are required'], Response::HTTP_BAD_REQUEST);
        }

        try {
            if ($this->userService->getUserByEmail($email)) {
                return new JsonResponse(['message' => 'Email already exists'], Response::HTTP_CONFLICT);
            }

            $user = $this->userService->register($email, $password);

            return new JsonResponse(['message' => 'Registration successful', 'user' => ['id' => $user->getId(), 'email' => $user->getEmail()]], Response::HTTP_CREATED);
        } catch (\Exception $e) {
            return new JsonResponse(['message' => 'An error occurred: ' . $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    #[Route('/debug-auth-header', methods: ['GET'])]
    public function debugAuthHeader(
        \Symfony\Component\HttpFoundation\Request $request
    ): \Symfony\Component\HttpFoundation\JsonResponse {
        return $this->json([
            'authorization_present' => $request->headers->has('Authorization'),
            'bearer_present' => str_starts_with(
                (string) $request->headers->get('Authorization'),
                'Bearer '
            ),
        ]);
    }
}
