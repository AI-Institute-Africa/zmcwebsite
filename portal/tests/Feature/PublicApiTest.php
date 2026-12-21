<?php

namespace Tests\Feature;

use Tests\TestCase;

class PublicApiTest extends TestCase
{
    public function test_fee_schedule_comes_from_config(): void
    {
        $res = $this->getJson('/api/v1/fees')
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.currency', 'USD')
            ->assertJsonCount(8, 'data.media_house.types');

        $this->assertEquals((float) config('fees.accreditation.new'), $res->json('data.accreditation.local_new'));
        $this->assertEquals((float) config('fees.media_house.application_fee'), $res->json('data.media_house.application_fee'));
    }

    public function test_directory_exposes_only_the_requested_public_practitioner_fields(): void
    {
        $holder = $this->makeUser();
        $this->makeRecord($holder, [
            'first_name' => 'Tendai',
            'surname' => 'Moyo',
            'accreditation_number' => 'ACC20260001',
            'category' => 'Journalist',
            'nationality' => 'Zimbabwean',
            'expires_at' => '2027-06-30',
            'designation' => 'Senior Reporter',
            'organisation' => 'Secret Employer Ltd',
        ]);

        $res = $this->getJson('/api/v1/accredited-practitioners?search=Moyo')->assertOk();
        $row = $res->json('data.0');

        $this->assertEqualsCanonicalizing(['full_name', 'category', 'region', 'country', 'expires_at'], array_keys($row));
        $this->assertSame('Journalist', $row['category']);
        $this->assertSame('Local', $row['region']);
        $this->assertSame('Zimbabwean', $row['country']);
        $this->assertSame('2027-06-30', $row['expires_at']);
        $this->assertStringNotContainsString('Secret Employer', $res->getContent());
        $this->assertStringNotContainsString('ACC20260001', $res->getContent());
        $this->assertStringNotContainsString('Senior Reporter', $res->getContent());
    }

    public function test_directory_search_no_longer_matches_accreditation_number_or_employer(): void
    {
        $holder = $this->makeUser();
        $this->makeRecord($holder, ['accreditation_number' => 'ACC20269999', 'organisation' => 'Hidden Employer']);

        $this->getJson('/api/v1/accredited-practitioners?search=ACC20269999')->assertOk()->assertJsonPath('meta.total', 0);
        $this->getJson('/api/v1/accredited-practitioners?search=Hidden')->assertOk()->assertJsonPath('meta.total', 0);
    }

    public function test_directory_page_size_is_capped(): void
    {
        $this->getJson('/api/v1/accredited-practitioners?per_page=500')->assertOk()->assertJsonPath('meta.per_page', 50);
    }

    public function test_verify_endpoint_no_longer_leaks_nationality_or_employer(): void
    {
        $holder = $this->makeUser();
        $this->makeRecord($holder, ['accreditation_number' => 'ACC20261234', 'nationality' => 'Zimbabwean', 'organisation' => 'Hidden Employer']);

        $res = $this->getJson('/api/v1/verify/accreditation/ACC20261234')->assertOk()->assertJsonPath('valid', true);
        $data = $res->json('data');

        foreach (['nationality', 'organisation', 'medium', 'certificate_no', 'issued_at'] as $removed) {
            $this->assertArrayNotHasKey($removed, $data);
        }
        foreach (['accreditation_number', 'full_name', 'status', 'expires_at', 'designation', 'category'] as $kept) {
            $this->assertArrayHasKey($kept, $data);
        }
    }

    public function test_complaint_needs_policy_acceptance(): void
    {
        $base = ['full_name' => 'Jane Doe', 'email' => 'jane@test.dev', 'subject' => 'Test', 'message' => 'A detailed complaint about a broadcast.'];

        $this->postJson('/api/v1/complaints', $base)->assertStatus(422)->assertJsonValidationErrors('accept_policies');

        $this->postJson('/api/v1/complaints', $base + ['accept_policies' => '1'])->assertSuccessful();
        $this->assertDatabaseHas('complaints', ['email' => 'jane@test.dev']);
    }

    public function test_foi_request_is_registered_with_21_working_day_deadline(): void
    {
        \Illuminate\Support\Facades\Mail::fake();
        \Illuminate\Support\Facades\Notification::fake();

        $res = $this->postJson('/api/v1/foi-requests', [
            'full_name' => 'Tendai Moyo',
            'email' => 'tendai@test.dev',
            'subject' => 'FOI Request for Access to Information - Tendai Moyo',
            'message' => 'FOI request (First Schedule). Details: minutes of the 2025 Commission meetings.',
        ])->assertCreated()->assertJsonPath('status', 'success');

        $this->assertMatchesRegularExpression('/^FOI-\d{4}-\d{6}$/', $res->json('reference'));
        $this->assertSame(now()->addWeekdays(21)->toDateString(), $res->json('response_due_at'));
        $this->assertDatabaseHas('complaints', [
            'email' => 'tendai@test.dev',
            'type' => 'foi_request',
            'reference_number' => $res->json('reference'),
            'status' => 'open',
        ]);
    }

    public function test_foi_request_requires_name_email_and_details(): void
    {
        $this->postJson('/api/v1/foi-requests', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['full_name', 'email', 'message']);
    }

    public function test_appeal_reference_is_sequential_for_the_year_and_fee_is_one_dollar(): void
    {
        \Illuminate\Support\Facades\Mail::fake();

        $base = [
            'full_name' => 'Jane Doe',
            'email' => 'jane@test.dev',
            'message' => 'Appeal against the refusal to release the requested minutes.',
        ];

        $first = $this->postJson('/api/v1/appeals', $base)->assertCreated();
        $this->assertSame(1.0, (float) $first->json('amount'));
        $second = $this->postJson('/api/v1/appeals', array_merge($base, [
            'message' => 'Appeal against the refusal to release the second document.',
        ]))->assertCreated();

        $year = now()->format('Y');
        $this->assertMatchesRegularExpression('#^ZMC/FOIA/' . $year . '/\d{3,}$#', $first->json('reference'));
        $this->assertSame(
            (int) substr($first->json('reference'), strrpos($first->json('reference'), '/') + 1) + 1,
            (int) substr($second->json('reference'), strrpos($second->json('reference'), '/') + 1),
        );
    }
}
