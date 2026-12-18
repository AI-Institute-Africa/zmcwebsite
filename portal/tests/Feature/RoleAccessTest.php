<?php

namespace Tests\Feature;

use App\Models\User;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    private function multiRoleUser(): User
    {
        $user = $this->makeUser(['account_type' => 'staff', 'profile_data' => null]);

        foreach (['accreditation_officer', 'registrar'] as $roleName) {
            Role::findOrCreate($roleName, 'web');
            $user->assignRole($roleName);
        }

        return $user;
    }

    public function test_logged_in_as_officer_cannot_open_the_registrar_dashboard(): void
    {
        $user = $this->multiRoleUser();

        $this->actingAs($user)->withSession(['active_staff_role' => 'accreditation_officer']);

        $this->get(route('staff.officer.dashboard'))->assertOk();
        $this->get(route('staff.registrar.dashboard'))->assertRedirect(route('staff.login'));
    }

    public function test_logged_in_as_registrar_cannot_open_the_officer_dashboard(): void
    {
        $user = $this->multiRoleUser();

        $this->actingAs($user)->withSession(['active_staff_role' => 'registrar']);

        $this->get(route('staff.registrar.dashboard'))->assertOk();
        $this->get(route('staff.officer.dashboard'))->assertRedirect(route('staff.login'));
    }
}
