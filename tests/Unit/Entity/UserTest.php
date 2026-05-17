<?php

declare(strict_types=1);

namespace App\Tests\Unit\Entity;

use App\Entity\User;
use App\Enum\UserRole;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(User::class)]
class UserTest extends TestCase
{
    public function testGetRolesAlwaysIncludesRoleUser(): void
    {
        $user = new User();
        $user->setRoles([]);

        $this->assertContains('ROLE_USER', $user->getRoles());
    }

    public function testGetRolesDeduplicatesEntries(): void
    {
        $user = new User();
        $user->setRoles(['ROLE_USER', UserRole::JOBSEEKER->value, 'ROLE_USER']);

        $roles = $user->getRoles();

        $this->assertSame(array_unique($roles), $roles);
    }

    public function testGetRolesIncludesAssignedRole(): void
    {
        $user = new User();
        $user->setRoles([UserRole::EMPLOYER->value]);

        $this->assertContains(UserRole::EMPLOYER->value, $user->getRoles());
        $this->assertContains('ROLE_USER', $user->getRoles());
    }

    public function testOnPrePersistSetsBothTimestamps(): void
    {
        $user = new User();
        $before = new \DateTimeImmutable();

        $user->onPrePersist();

        $this->assertGreaterThanOrEqual($before, $user->getCreatedAt());
        $this->assertGreaterThanOrEqual($before, $user->getUpdatedAt());
    }

    public function testOnPreUpdateRefreshesUpdatedAtButNotCreatedAt(): void
    {
        $user = new User();
        $user->onPrePersist();

        $originalCreatedAt = $user->getCreatedAt();

        $user->onPreUpdate();

        $this->assertSame($originalCreatedAt, $user->getCreatedAt());
        $this->assertGreaterThanOrEqual($originalCreatedAt, $user->getUpdatedAt());
    }

    public function testGetUserIdentifierReturnsEmail(): void
    {
        $user = new User();
        $user->setEmail('test@example.com');

        $this->assertSame('test@example.com', $user->getUserIdentifier());
    }
}
