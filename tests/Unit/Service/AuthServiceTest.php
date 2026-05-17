<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service;

use App\DTO\Request\LoginRequest;
use App\DTO\Request\RegisterRequest;
use App\DTO\Response\AuthResponse;
use App\Entity\User;
use App\Enum\UserRole;
use App\Repository\UserRepository;
use App\Service\AuthService;
use Doctrine\ORM\EntityManagerInterface;
use Gesdinet\JWTRefreshTokenBundle\Generator\RefreshTokenGeneratorInterface;
use Gesdinet\JWTRefreshTokenBundle\Model\RefreshTokenInterface;
use Gesdinet\JWTRefreshTokenBundle\Model\RefreshTokenManagerInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[CoversClass(AuthService::class)]
#[AllowMockObjectsWithoutExpectations]
class AuthServiceTest extends TestCase
{
    private EntityManagerInterface&MockObject $entityManager;
    private UserRepository&MockObject $userRepository;
    private UserPasswordHasherInterface&MockObject $passwordHasher;
    private JWTTokenManagerInterface&MockObject $jwtManager;
    private RefreshTokenGeneratorInterface&MockObject $refreshTokenGenerator;
    private RefreshTokenManagerInterface&MockObject $refreshTokenManager;
    private AuthService $authService;

    protected function setUp(): void
    {
        $this->entityManager = $this->createMock(EntityManagerInterface::class);
        $this->userRepository = $this->createMock(UserRepository::class);
        $this->passwordHasher = $this->createMock(UserPasswordHasherInterface::class);
        $this->jwtManager = $this->createMock(JWTTokenManagerInterface::class);
        $this->refreshTokenGenerator = $this->createMock(RefreshTokenGeneratorInterface::class);
        $this->refreshTokenManager = $this->createMock(RefreshTokenManagerInterface::class);

        $this->authService = new AuthService(
            $this->entityManager,
            $this->userRepository,
            $this->passwordHasher,
            $this->jwtManager,
            $this->refreshTokenGenerator,
            $this->refreshTokenManager,
        );
    }

    public function testRegisterCreatesUserAndReturnsTokens(): void
    {
        $dto = new RegisterRequest(
            email: 'new@example.com',
            password: 'password123',
            firstName: 'Jane',
            lastName: 'Doe',
            role: UserRole::JOBSEEKER,
        );

        $this->userRepository->expects($this->once())
            ->method('findOneBy')
            ->with(['email' => 'new@example.com'])
            ->willReturn(null);

        $this->passwordHasher->expects($this->once())
            ->method('hashPassword')
            ->willReturn('hashed_password');

        $this->entityManager->expects($this->once())
            ->method('persist')
            ->willReturnCallback(function (User $user): void {
                $user->onPrePersist();
                (new \ReflectionClass($user))->getProperty('id')->setValue($user, 1);
            });

        $this->entityManager->expects($this->once())->method('flush');

        $refreshTokenMock = $this->mockRefreshToken('refresh_abc');
        $this->jwtManager->method('create')->willReturn('jwt_xyz');
        $this->refreshTokenGenerator->method('createForUserWithTtl')->willReturn($refreshTokenMock);
        $this->refreshTokenManager->expects($this->once())->method('save');

        $result = $this->authService->register($dto);

        $this->assertInstanceOf(AuthResponse::class, $result);
        $this->assertSame('jwt_xyz', $result->token);
        $this->assertSame('refresh_abc', $result->refreshToken);
        $this->assertSame('new@example.com', $result->user->email);
        $this->assertSame('Jane', $result->user->firstName);
    }

    public function testRegisterThrowsOnDuplicateEmail(): void
    {
        $dto = new RegisterRequest(
            email: 'taken@example.com',
            password: 'password123',
            firstName: 'Jane',
            lastName: 'Doe',
            role: UserRole::JOBSEEKER,
        );

        $this->userRepository->method('findOneBy')->willReturn(new User());

        $this->expectException(ConflictHttpException::class);
        $this->expectExceptionMessage('Email address is already in use.');

        $this->authService->register($dto);
    }

    public function testLoginReturnsTokensForValidCredentials(): void
    {
        $dto = new LoginRequest(email: 'user@example.com', password: 'secret');
        $user = $this->buildUser();

        $this->userRepository->expects($this->once())
            ->method('findOneBy')
            ->with(['email' => 'user@example.com'])
            ->willReturn($user);
        $this->passwordHasher->expects($this->once())
            ->method('isPasswordValid')
            ->with($user, 'secret')
            ->willReturn(true);

        $refreshTokenMock = $this->mockRefreshToken('refresh_tok');
        $this->jwtManager->method('create')->willReturn('jwt_tok');
        $this->refreshTokenGenerator->method('createForUserWithTtl')->willReturn($refreshTokenMock);

        $result = $this->authService->login($dto);

        $this->assertInstanceOf(AuthResponse::class, $result);
        $this->assertSame('jwt_tok', $result->token);
        $this->assertSame('refresh_tok', $result->refreshToken);
    }

    public function testLoginThrowsWhenUserNotFound(): void
    {
        $dto = new LoginRequest(email: 'ghost@example.com', password: 'secret');

        $this->userRepository->method('findOneBy')->willReturn(null);

        $this->expectException(UnauthorizedHttpException::class);
        $this->expectExceptionMessage('Invalid credentials.');

        $this->authService->login($dto);
    }

    public function testLoginThrowsOnWrongPassword(): void
    {
        $dto = new LoginRequest(email: 'user@example.com', password: 'wrong');

        $this->userRepository->method('findOneBy')->willReturn($this->buildUser());
        $this->passwordHasher->method('isPasswordValid')->willReturn(false);

        $this->expectException(UnauthorizedHttpException::class);
        $this->expectExceptionMessage('Invalid credentials.');

        $this->authService->login($dto);
    }

    public function testRefreshRotatesTokensAndReturnsNew(): void
    {
        $user = $this->buildUser();
        $existing = $this->mockRefreshToken('old_token', valid: true, username: 'user@example.com');

        $this->refreshTokenManager->expects($this->once())->method('get')->with('old_token')->willReturn($existing);
        $this->userRepository->method('findOneBy')->willReturn($user);
        $this->refreshTokenManager->expects($this->once())->method('delete')->with($existing);

        $newRefresh = $this->mockRefreshToken('new_token');
        $this->jwtManager->method('create')->willReturn('new_jwt');
        $this->refreshTokenGenerator->method('createForUserWithTtl')->willReturn($newRefresh);

        $result = $this->authService->refresh('old_token');

        $this->assertSame('new_jwt', $result->token);
        $this->assertSame('new_token', $result->refreshToken);
    }

    public function testRefreshThrowsWhenTokenNotFound(): void
    {
        $this->refreshTokenManager->method('get')->willReturn(null);

        $this->expectException(UnauthorizedHttpException::class);
        $this->expectExceptionMessage('Invalid or expired refresh token.');

        $this->authService->refresh('nonexistent');
    }

    public function testRefreshThrowsWhenTokenExpired(): void
    {
        $expired = $this->mockRefreshToken('expired', valid: false);
        $this->refreshTokenManager->method('get')->willReturn($expired);

        $this->expectException(UnauthorizedHttpException::class);
        $this->expectExceptionMessage('Invalid or expired refresh token.');

        $this->authService->refresh('expired');
    }

    public function testRefreshThrowsWhenUserNotFound(): void
    {
        $token = $this->mockRefreshToken('tok', valid: true, username: 'deleted@example.com');
        $this->refreshTokenManager->method('get')->willReturn($token);
        $this->userRepository->method('findOneBy')->willReturn(null);

        $this->expectException(UnauthorizedHttpException::class);
        $this->expectExceptionMessage('User not found.');

        $this->authService->refresh('tok');
    }

    public function testLogoutDeletesExistingToken(): void
    {
        $token = $this->createMock(RefreshTokenInterface::class);
        $this->refreshTokenManager->expects($this->once())->method('get')->with('tok')->willReturn($token);
        $this->refreshTokenManager->expects($this->once())->method('delete')->with($token);

        $this->authService->logout('tok');
    }

    public function testLogoutDoesNothingWhenTokenNotFound(): void
    {
        $this->refreshTokenManager->method('get')->willReturn(null);
        $this->refreshTokenManager->expects($this->never())->method('delete');

        $this->authService->logout('nonexistent');
    }

    private function buildUser(int $id = 1): User
    {
        $user = new User();
        $user->setEmail('user@example.com');
        $user->setPassword('hashed');
        $user->setFirstName('Jane');
        $user->setLastName('Doe');
        $user->setRoles([UserRole::JOBSEEKER->value]);
        $user->onPrePersist();

        (new \ReflectionClass($user))->getProperty('id')->setValue($user, $id);

        return $user;
    }

    private function mockRefreshToken(
        string $token,
        bool $valid = true,
        string $username = 'user@example.com',
    ): RefreshTokenInterface&MockObject {
        $mock = $this->createMock(RefreshTokenInterface::class);
        $mock->method('getRefreshToken')->willReturn($token);
        $mock->method('isValid')->willReturn($valid);
        $mock->method('getUsername')->willReturn($username);

        return $mock;
    }
}
