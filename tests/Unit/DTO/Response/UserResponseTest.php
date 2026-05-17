<?php

declare(strict_types=1);

namespace App\Tests\Unit\DTO\Response;

use App\DTO\Response\UserResponse;
use App\Entity\User;
use App\Enum\UserRole;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(UserResponse::class)]
class UserResponseTest extends TestCase
{
    public function testFromEntityMapsAllFields(): void
    {
        $user = $this->buildUser(
            id: 42,
            email: 'bob@example.com',
            firstName: 'Bob',
            lastName: 'Smith',
            role: UserRole::EMPLOYER,
        );

        $response = UserResponse::fromEntity($user);

        $this->assertSame(42, $response->id);
        $this->assertSame('bob@example.com', $response->email);
        $this->assertSame('Bob', $response->firstName);
        $this->assertSame('Smith', $response->lastName);
        $this->assertContains(UserRole::EMPLOYER->value, $response->roles);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T/', $response->createdAt);
    }

    public function testFromEntityRolesAlwaysContainRoleUser(): void
    {
        $user = $this->buildUser(id: 1, role: UserRole::JOBSEEKER);

        $response = UserResponse::fromEntity($user);

        $this->assertContains('ROLE_USER', $response->roles);
        $this->assertContains(UserRole::JOBSEEKER->value, $response->roles);
    }

    public function testFromEntityCreatedAtIsAtomFormat(): void
    {
        $user = $this->buildUser(id: 1);

        $response = UserResponse::fromEntity($user);

        $parsed = \DateTimeImmutable::createFromFormat(\DateTimeInterface::ATOM, $response->createdAt);
        $this->assertNotFalse($parsed);
    }

    private function buildUser(
        int $id,
        string $email = 'user@example.com',
        string $firstName = 'Alice',
        string $lastName = 'Liddell',
        UserRole $role = UserRole::JOBSEEKER,
    ): User {
        $user = new User();
        $user->setEmail($email);
        $user->setPassword('hashed');
        $user->setFirstName($firstName);
        $user->setLastName($lastName);
        $user->setRoles([$role->value]);
        $user->onPrePersist();

        (new \ReflectionClass($user))->getProperty('id')->setValue($user, $id);

        return $user;
    }
}
