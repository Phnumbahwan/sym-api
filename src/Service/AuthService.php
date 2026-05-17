<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\Request\LoginRequest;
use App\DTO\Request\RegisterRequest;
use App\DTO\Response\AuthResponse;
use App\DTO\Response\UserResponse;
use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Gesdinet\JWTRefreshTokenBundle\Generator\RefreshTokenGeneratorInterface;
use Gesdinet\JWTRefreshTokenBundle\Model\RefreshTokenManagerInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AuthService
{
    private const REFRESH_TOKEN_TTL = 604800; // 7 days

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserRepository $userRepository,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly JWTTokenManagerInterface $jwtManager,
        private readonly RefreshTokenGeneratorInterface $refreshTokenGenerator,
        private readonly RefreshTokenManagerInterface $refreshTokenManager,
    ) {
    }

    public function register(RegisterRequest $dto): AuthResponse
    {
        if ($this->userRepository->findOneBy(['email' => $dto->email]) !== null) {
            throw new ConflictHttpException('Email address is already in use.');
        }

        $user = new User();
        $user->setEmail($dto->email);
        $user->setPassword($this->passwordHasher->hashPassword($user, $dto->password));
        $user->setFirstName($dto->firstName);
        $user->setLastName($dto->lastName);
        $user->setRoles([$dto->role->value]);

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $this->issueTokens($user);
    }

    public function login(LoginRequest $dto): AuthResponse
    {
        $user = $this->userRepository->findOneBy(['email' => $dto->email]);

        if ($user === null || !$this->passwordHasher->isPasswordValid($user, $dto->password)) {
            throw new UnauthorizedHttpException('', 'Invalid credentials.');
        }

        return $this->issueTokens($user);
    }

    public function refresh(string $refreshTokenString): AuthResponse
    {
        $refreshToken = $this->refreshTokenManager->get($refreshTokenString);

        if ($refreshToken === null || !$refreshToken->isValid()) {
            throw new UnauthorizedHttpException('', 'Invalid or expired refresh token.');
        }

        $user = $this->userRepository->findOneBy(['email' => $refreshToken->getUsername()]);

        if ($user === null) {
            throw new UnauthorizedHttpException('', 'User not found.');
        }

        $this->refreshTokenManager->delete($refreshToken);

        return $this->issueTokens($user);
    }

    public function logout(string $refreshTokenString): void
    {
        $refreshToken = $this->refreshTokenManager->get($refreshTokenString);

        if ($refreshToken !== null) {
            $this->refreshTokenManager->delete($refreshToken);
        }
    }

    private function issueTokens(User $user): AuthResponse
    {
        $jwt = $this->jwtManager->create($user);

        $refreshToken = $this->refreshTokenGenerator->createForUserWithTtl($user, self::REFRESH_TOKEN_TTL);
        $this->refreshTokenManager->save($refreshToken);

        return new AuthResponse(
            token: $jwt,
            refreshToken: $refreshToken->getRefreshToken(),
            user: UserResponse::fromEntity($user),
        );
    }
}
