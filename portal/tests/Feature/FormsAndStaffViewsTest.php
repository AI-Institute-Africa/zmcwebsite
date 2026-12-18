<?php

namespace Tests\Feature;

use App\Models\AccreditationRecord;
use App\Models\Application;
use App\Models\DocumentAuthenticityCheck;
use App\Models\LevyRecord;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class FormsAndStaffViewsTest extends TestCase
{
    // ------------------------------------------------------------------ pages render

    public function test_practitioner_form_pages_render(): void
    {
        $user = $this->makeUser();
        $this->makeRecord($user);

        $new = $this->actingAs($user)->get('/portal/accreditation/new')->assertOk();
        foreach (['Place and Country of Birth', 'Highest Academic Qualifications', 'Have you ever been convicted of a crime?',
                  'Telephone in Zimbabwe', 'Editor/Publisher', 'Reference Letter / Testimonial Letter', 'Online Work Links', 'Type of accreditation sought'] as $text) {
            $new->assertSee($text, false);
        }
        $new->assertDontSee('Letters of Accreditation', false)->assertDontSee('Driver', false)->assertDontSee('past_work_link_desc', false);

        $this->actingAs($user)->get('/portal/accreditation/renewal')->assertOk()->assertSee('Contact person');
        $this->actingAs($user)->get('/portal/accreditation/replacement')->assertOk();
    }

    public function test_media_house_form_pages_render(): void
    {
        $org = $this->makeOrg();

        $this->actingAs($org)->get('/media-house/registration/new')->assertOk();
        $this->actingAs($org)->get('/media-house/registration/new/ap1')->assertOk()
            ->assertSee('Shareholding Structure', false)->assertSee('Titles Published, Frequency and Circulation', false)->assertSee('ceo_address', false);
        $this->actingAs($org)->get('/media-house/registration/new/ap2')->assertOk()
            ->assertSee('Chief Executive Officer', false)->assertSee('ap2_media_type', false)->assertSee('q_insolvent_d', false);
        $this->actingAs($org)->get('/media-house/registration/new/ap4')->assertOk()
            ->assertSee('rep_office_mailing_address', false)->assertSee('ap4_wholly_owned', false)
            ->assertSee('zmcFormReviewModal', false)->assertSee('Instructions on how to complete this form', false)->assertSee('declaration_signatory', false);
        $this->actingAs($org)->get('/media-house/registration/levy/new')->assertOk()
            ->assertSee('Financial year ended', false)->assertSee('News Agency', false)->assertSee('Declaration and Signature', false);
        $this->actingAs($org)->get('/media-house/registration/levy')->assertOk();
    }

    public function test_otp_pages_render(): void
    {
        $user = $this->makeUser(['phone_country_code' => '+263', 'phone_number' => '771234567', 'account_status' => 'pending_verification']);
        $session = ['applicant_otp_user_id' => $user->id, 'applicant_otp_channel' => 'email', 'applicant_otp_verifying' => true];

        $this->withSession($session)->get('/verify-otp/choose')->assertOk()->assertSee('Phone (SMS / WhatsApp)')->assertSee('***');
        $this->withSession($session)->get('/verify-otp')->assertOk()->assertSee('Enter verification code');
    }

    // ------------------------------------------------------------------ AP3 server rules

    private function ap3(array $form, string $scope = 'local')
    {
        $user = $this->makeUser();

        return $this->actingAs($user)->postJson('/portal/accreditation/submit', ['journalist_scope' => $scope, 'form_data' => json_encode($form)]);
    }

    public function test_ap3_local_requires_the_conviction_answer_birth_place_and_editor_endorsement(): void
    {
        $this->ap3([])->assertStatus(422)->assertJsonPath('message', fn ($m) => str_contains($m, 'convicted'));
        $this->ap3(['q_convicted' => 'yes'])->assertStatus(422)->assertJsonPath('message', fn ($m) => str_contains($m, 'details of the conviction'));
        $this->ap3(['q_convicted' => 'no', 'employment_type' => 'employed'])->assertStatus(422)->assertJsonPath('message', fn ($m) => str_contains($m, 'Editor/Publisher'));
        $this->ap3(['q_convicted' => 'no', 'employment_type' => 'freelancer'])->assertStatus(422)->assertJsonPath('message', fn ($m) => str_contains($m, 'place and country of birth'));
        $this->ap3(['q_convicted' => 'no', 'employment_type' => 'freelancer', 'birth_place' => 'Harare'])->assertStatus(422)->assertJsonPath('message', fn ($m) => str_contains($m, 'declaration'));
    }

    public function test_ap3_foreign_does_not_ask_the_local_only_questions_but_needs_the_term(): void
    {
        $this->ap3(['employment_type' => 'freelancer', 'birth_place' => 'Nairobi'], 'foreign')
            ->assertStatus(422)->assertJsonPath('message', fn ($m) => str_contains($m, 'foreign or temporary') && !str_contains($m, 'convicted'));
    }

    // ------------------------------------------------------------------ AP5 (practitioner)

    public function test_practitioner_ap5_requires_contact_details(): void
    {
        $user = $this->makeUser();
        $base = ['request_type' => 'renewal', 'practitioner_type' => 'freelancer', 'surname' => 'Moyo', 'first_name' => 'Tendai', 'gender' => 'male',
                 'dob' => '1990-01-01', 'nationality' => 'Zimbabwean', 'accreditation_number' => 'ACC1', 'declaration_confirmed' => '1'];

        $this->actingAs($user)->postJson('/portal/accreditation/renewals/submit', $base)
            ->assertStatus(422)->assertJsonValidationErrors(['contact_person', 'contact_phone', 'contact_address', 'mailing_address']);

        $this->actingAs($user)->postJson('/portal/accreditation/renewals/submit', $base + [
            'contact_person' => 'Tendai Moyo', 'contact_phone' => '0771234567', 'contact_address' => '1 Main St', 'mailing_address' => 'PO Box 1',
            'has_changes' => 'no',
        ])->assertOk()->assertJsonPath('success', true);

        $this->assertSame(1, Application::where('applicant_user_id', $user->id)->where('request_type', 'renewal')->count());
    }

    public function test_practitioner_ap5_requires_change_details_when_changes_declared(): void
    {
        $user = $this->makeUser();
        $payload = ['request_type' => 'renewal', 'practitioner_type' => 'freelancer', 'surname' => 'Moyo', 'first_name' => 'Tendai', 'gender' => 'male',
                    'dob' => '1990-01-01', 'nationality' => 'Zimbabwean', 'accreditation_number' => 'ACC1', 'declaration_confirmed' => '1',
                    'contact_person' => 'T', 'contact_phone' => '1', 'contact_address' => 'a', 'mailing_address' => 'b', 'has_changes' => 'yes'];

        $this->actingAs($user)->postJson('/portal/accreditation/renewals/submit', $payload)
            ->assertStatus(422)->assertJsonPath('message', fn ($m) => str_contains($m, 'describe the changes'));
    }

    // ------------------------------------------------------------------ media house submit (AP1/AP2/AP4)

    private function mhSubmit(array $form)
    {
        return $this->actingAs($this->makeOrg())->postJson('/media-house/registration/submit', ['collection_region' => 'harare', 'form_data' => json_encode($form)]);
    }

    public function test_media_house_submit_requires_the_declaration(): void
    {
        foreach (['AP1', 'AP2', 'AP4'] as $type) {
            $this->mhSubmit(['form_type' => $type, 'declaration_agreed' => false])
                ->assertStatus(422)->assertJsonPath('message', fn ($m) => str_contains($m, 'declaration'));
        }
    }

    public function test_ap4_now_asks_for_the_documents_its_form_actually_uploads(): void
    {
        $res = $this->mhSubmit(['form_type' => 'AP4', 'registration_scope' => 'foreign', 'declaration_agreed' => true])->assertStatus(422);
        $message = $res->json('message');

        $this->assertStringContainsString('Letter from the parent organisation', $message);
        $this->assertStringNotContainsString('rep_office_letter', $message);
    }

    public function test_media_house_cannot_create_a_second_live_registration_application(): void
    {
        $org = $this->makeOrg();
        $payload = [
            'collection_region' => 'harare',
            'form_data' => json_encode(['form_type' => 'AP2', 'declaration_agreed' => true]),
        ];

        $this->actingAs($org)->postJson('/media-house/registration/submit', $payload)->assertSuccessful();

        $this->actingAs($org)->postJson('/media-house/registration/submit', $payload)
            ->assertStatus(409)
            ->assertJsonPath('success', false);

        $this->assertSame(1, Application::where('applicant_user_id', $org->id)
            ->where('application_type', 'registration')
            ->where('is_draft', false)
            ->count());
    }

    // ------------------------------------------------------------------ AP6 levy

    private function levyPayload(array $over = []): array
    {
        return array_merge([
            'entity_name' => 'Daily News Ltd', 'postal_address' => 'P.O. Box 1, Harare', 'business_address' => '1 Main St, Harare', 'telephone' => '0242000000', 'media_category' => 'Newspaper', 'financial_year' => (string) now()->subYear()->year, 'financial_year_end' => now()->subMonths(2)->toDateString(),
            'currency' => 'USD', 'gross_annual_turnover' => '100000', 'signatory_name' => 'A. Owner', 'declaration_confirmed' => '1',
            'documents' => ['audited_financials' => UploadedFile::fake()->create('fs.pdf', 100, 'application/pdf')],
        ], $over);
    }

    public function test_levy_requires_signatory_declaration_and_year_end(): void
    {
        $org = $this->makeOrg();
        $this->actingAs($org)->postJson('/media-house/registration/levy', $this->levyPayload(['signatory_name' => '', 'declaration_confirmed' => '', 'financial_year_end' => '']))
            ->assertStatus(422)->assertJsonValidationErrors(['signatory_name', 'declaration_confirmed', 'financial_year_end']);

        $this->actingAs($org)->postJson('/media-house/registration/levy', $this->levyPayload(['financial_year_end' => now()->addMonth()->toDateString()]))
            ->assertStatus(422)->assertJsonValidationErrors(['financial_year_end']);
    }

    public function test_levy_is_recorded_with_the_declaration_and_correct_amount(): void
    {
        $org = $this->makeOrg();
        $this->actingAs($org)->postJson('/media-house/registration/levy', $this->levyPayload())->assertSuccessful();

        $levy = LevyRecord::where('user_id', $org->id)->first();
        $this->assertNotNull($levy);
        $this->assertEquals(round(100000 * (float) config('fees.media_house.levy_rate'), 2), (float) $levy->levy_amount);
        $this->assertSame('A. Owner', $levy->form_data['signatory_name']);
        $this->assertSame(now()->subMonths(2)->toDateString(), $levy->form_data['financial_year_end']);
        $this->assertTrue($levy->form_data['policies_accepted']);
    }

    // ------------------------------------------------------------------ officer payloads

    public function test_officer_details_payload_carries_risk_authenticity_and_employer_flags(): void
    {
        $practitioner = $this->makeUser();
        $record = $this->makeRecord($practitioner, ['meta' => ['employer_left' => ['media_house_user_id' => $this->makeOrg(['name' => 'Daily News Ltd'])->id, 'left_on' => '2026-11-01', 'reason' => 'resigned']]]);
        $app = $this->makeApplication($practitioner, ['request_type' => 'renewal', 'form_data' => ['first_name' => 'Tendai', 'surname' => 'Moyo']]);
        $doc = \App\Models\ApplicationDocument::create(['application_id' => $app->id, 'doc_type' => 'passport_photo', 'file_path' => 'x.png', 'mime' => 'image/png', 'status' => 'pending', 'is_current' => true, 'version' => 1]);
        DocumentAuthenticityCheck::create(['application_document_id' => $doc->id, 'application_id' => $app->id, 'doc_type' => 'passport_photo', 'risk' => 'high', 'score' => 60,
            'signals' => [['code' => 'ai_generation_metadata', 'label' => 'File metadata declares AI generation', 'weight' => 60, 'source' => 'rules']]]);

        $officer = $this->makeStaff('registrar');
        $json = $this->actingAs($officer)->withSession(['active_staff_role' => 'registrar'])
            ->getJson(route('staff.applications.details', $app))->assertOk()->json('application');

        $this->assertSame('resigned', $json['employer_left']['reason']);
        $this->assertSame('Daily News Ltd', $json['employer_left']['media_house']);
        $this->assertCount(1, $json['authenticity_flags']);
        $this->assertSame('high', $json['authenticity_flags'][0]['risk']);
        $this->assertSame('high', $json['risk_summary']['level'], 'score is 35 (flag) + 25 (departure) = 60');
        $this->assertSame(60, $json['risk_summary']['score']);
    }

    public function test_the_public_portal_details_endpoint_carries_the_same_flags(): void
    {
        $practitioner = $this->makeUser();
        $this->makeRecord($practitioner, ['meta' => ['employer_left' => ['media_house_user_id' => 0, 'left_on' => '2026-11-01', 'reason' => 'dismissed']]]);
        $app = $this->makeApplication($practitioner, ['form_data' => ['first_name' => 'A']]);

        $officer = $this->makeStaff('registrar');
        $json = $this->actingAs($officer)->withSession(['active_staff_role' => 'registrar'])
            ->getJson(route('portal.applications.details', $app))->assertOk()->json('application');

        $this->assertSame('dismissed', $json['employer_left']['reason']);
        $this->assertArrayHasKey('risk_summary', $json);
        $this->assertArrayHasKey('authenticity_flags', $json);
    }

    public function test_officer_details_card_shows_banners_and_new_fields(): void
    {
        $practitioner = $this->makeUser();
        $this->makeRecord($practitioner, ['meta' => ['employer_left' => ['media_house_user_id' => 0, 'left_on' => '2026-11-01', 'reason' => 'resigned']]]);
        $this->makeApplication($practitioner, ['status' => Application::OFFICER_REJECTED]); // earlier rejection: 25 + 15 = 40 (medium)
        $app = $this->makeApplication($practitioner, ['form_data' => [
            'first_name' => 'Tendai', 'surname' => 'Moyo', 'birth_place' => 'Harare', 'previous_media_card_no' => 'OLD-123', 'cell' => '0771',
            'past_work_link_url_1' => 'https://example.com/a',
        ]]);

        $html = view('staff.partials.application_details_card', ['application' => $app->fresh()])->render();

        $this->assertStringContainsString('Employer reports departure', $html);
        $this->assertStringContainsString('Risk summary', $html);
        $this->assertStringContainsString('OLD-123', $html);
        $this->assertStringContainsString('Place &amp; Country of Birth', $html);
        $this->assertStringContainsString('https://example.com/a', $html);
        $this->assertStringNotContainsString('<th>Description</th>', $html, 'the retired description column is hidden');
    }

    public function test_officer_details_card_still_shows_legacy_descriptions_and_licence(): void
    {
        $practitioner = $this->makeUser();
        $app = $this->makeApplication($practitioner, ['form_data' => [
            'first_name' => 'Old', 'surname' => 'Record', 'drivers_licence_no' => 'DL-777',
            'past_work_link_url_1' => 'https://example.com/old', 'past_work_link_desc_1' => 'Old article',
        ]]);

        $html = view('staff.partials.application_details_card', ['application' => $app->fresh()])->render();

        $this->assertStringContainsString('DL-777', $html);
        $this->assertStringContainsString('Old article', $html);
        $this->assertStringContainsString('Description', $html);
    }

    public function test_risk_banner_is_hidden_when_the_level_is_low(): void
    {
        $practitioner = $this->makeUser();
        $this->makeRecord($practitioner, ['meta' => ['employer_left' => ['media_house_user_id' => 0, 'left_on' => '2026-11-01', 'reason' => 'resigned']]]);
        $app = $this->makeApplication($practitioner, ['form_data' => ['first_name' => 'A']]);

        $html = view('staff.partials.application_details_card', ['application' => $app->fresh()])->render();

        $this->assertStringContainsString('Employer reports departure', $html);
        $this->assertStringNotContainsString('Risk summary', $html, 'a single 25-point signal is "low" and not shown as a risk banner');
    }
}
