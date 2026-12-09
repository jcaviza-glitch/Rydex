<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\UserRole;
use App\Models\User;
use PHPUnit\Framework\TestCase;

class UserRoleTest extends TestCase
{
    public function test_roles_have_labels(): void
    {
        $this->assertSame('Admin', UserRole::Admin->label());
        $this->assertSame('Staff', UserRole::Staff->label());
    }

    public function test_user_knows_if_they_are_an_admin(): void
    {
        $admin = new User(['role' => UserRole::Admin]);
        $staff = new User(['role' => UserRole::Staff]);

        $this->assertTrue($admin->isAdmin());
        $this->assertFalse($staff->isAdmin());
    }
}
