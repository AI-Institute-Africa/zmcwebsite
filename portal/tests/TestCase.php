<?php

namespace Tests;

use App\Models\AccreditationRecord;
use App\Models\Application;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

abstract class TestCase extends BaseTestCase
{
    use DatabaseTransactions;

    protected function makeUser(array $attrs = []): User
    {
        static $n = 0;
        $n++;

        return User::create(array_merge([
            'name' => "Test User {$n}",
            'email' => "user{$n}-" . uniqid() . '@test.dev',
            'password' => Hash::make('Password123!'),
            'account_status' => 'active',
            'account_type' => 'public',
            'profile_data' => ['portal' => 'journalist'],
        ], $attrs));
    }

    protected function makeOrg(array $attrs = []): User
    {
        return $this->makeUser(array_merge(['profile_data' => ['portal' => 'mass_media']], $attrs));
    }

    protected function makeStaff(string $role = 'accreditation_officer'): User
    {
        $u = $this->makeUser(['account_type' => 'staff', 'profile_data' => null]);
        Role::findOrCreate($role, 'web');
        $u->assignRole($role);

        return $u;
    }

    protected function makeRecord(User $holder, array $attrs = []): AccreditationRecord
    {
        static $r = 0;
        $r++;

        return AccreditationRecord::create(array_merge([
            'holder_user_id' => $holder->id,
            'status' => 'active',
            'first_name' => 'Tendai',
            'surname' => 'Moyo' . $r,
            'accreditation_number' => 'ACC2026' . str_pad((string) $r, 4, '0', STR_PAD_LEFT) . uniqid(),
            'category' => 'Journalist',
            'designation' => 'Senior Reporter',
            'medium' => 'Print',
            'organisation' => 'Daily News',
            'nationality' => 'Zimbabwean',
            'id_number' => '63-12345' . $r . 'X50',
            'issued_at' => now()->subMonths(10)->toDateString(),
            'expires_at' => now()->addDays(30)->toDateString(),
            'accreditation_year' => (int) now()->year,
        ], $attrs));
    }

    protected function makeApplication(User $applicant, array $attrs = []): Application
    {
        static $a = 0;
        $a++;

        return Application::create(array_merge([
            'reference' => 'TEST-' . $a . '-' . uniqid(),
            'applicant_user_id' => $applicant->id,
            'application_type' => 'accreditation',
            'request_type' => 'new',
            'collection_region' => 'harare',
            'journalist_scope' => 'local',
            'form_data' => [],
            'is_draft' => false,
            'status' => Application::SUBMITTED,
        ], $attrs));
    }
}
