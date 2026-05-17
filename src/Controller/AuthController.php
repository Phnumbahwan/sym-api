<?php

declare(strict_types=1);

namespace App\Controller;

use App\DTO\Request\LoginRequest;
use App\DTO\Request\RefreshTokenRequest;
use App\DTO\Request\RegisterRequest;
use App\DTO\Response\UserResponse;
use App\Entity\User;
use App\Service\AuthService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/v1/auth')]
class AuthController extends AbstractController
{
    public function __construct(private readonly AuthService $authService) {}

    #[Route('/register', methods: ['POST'])]
    public function register(#[MapRequestPayload] RegisterRequest $dto): JsonResponse
    {
        $response = $this->authService->register($dto);

        return $this->json($response, Response::HTTP_CREATED);
    }

    #[Route('/login', methods: ['POST'])]
    public function login(#[MapRequestPayload] LoginRequest $dto): JsonResponse
    {
        $response = $this->authService->login($dto);

        return $this->json($response);
    }

    #[Route('/refresh', methods: ['POST'])]
    public function refresh(#[MapRequestPayload] RefreshTokenRequest $dto): JsonResponse
    {
        $response = $this->authService->refresh($dto->refreshToken);

        return $this->json($response);
    }

    #[Route('/logout', methods: ['POST'])]
    public function logout(#[MapRequestPayload] RefreshTokenRequest $dto): JsonResponse
    {
        $this->authService->logout($dto->refreshToken);

        return $this->json(null, Response::HTTP_NO_CONTENT);
    }

    #[Route('/me', methods: ['GET'])]
    public function me(#[CurrentUser] User $user): JsonResponse
    {
        return $this->json(UserResponse::fromEntity($user));
    }
}
