<?php

namespace Tests\Feature;

use App\Jobs\IntakeAutomation\AnalyzeUploadAuthenticity;
use App\Models\AccreditationRecord;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\DocumentAuthenticityCheck;
use App\Models\MediaHouseStaff;
use App\Models\OfficerFollowUp;
use App\Notifications\ExpiryReminderNotification;
use App\Notifications\StaffExpiryDigestNotification;
use App\Services\ApplicationRiskSummary;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AutomationAndChecksTest extends TestCase
{
    // ------------------------------------------------------------------ expiry automation

    public function test_expiry_command_notifies_only_on_milestones_and_creates_one_draft_each(): void
    {
        Notification::fake();
        $org = $this->makeOrg();

        $cases = [];
        foreach ([60 => true, 45 => false, 30 => true, 7 => true, -7 => true, -8 => false] as $days => $expectNotify) {
            $holder = $this->makeUser();
            $record = $this->makeRecord($holder, ['expires_at' => now()->addDays($days)->toDateString()]);
            $cases[$days] = [$holder, $record, $expectNotify];
        }
        MediaHouseStaff::create(['media_house_user_id' => $org->id, 'journalist_user_id' => $cases[30][0]->id, 'status' => 'active']);

        $this->artisan('accreditation:process-expiries', ['--create-drafts' => true])->assertSuccessful();

        foreach ($cases as $days => [$holder, $record, $expectNotify]) {
            if ($expectNotify) {
                Notification::assertSentTo($holder, ExpiryReminderNotification::class);
            } else {
                Notification::assertNotSentTo($holder, ExpiryReminderNotification::class);
            }
            // Every record within 60 days (and not lapsed for more than 30) gets a pre-filled draft.
            $this->assertSame(1, Application::where('applicant_user_id', $holder->id)->where('request_type', 'renewal')->where('is_draft', true)->count(), "draft for {$days} days");
        }

        Notification::assertSentTo($org, StaffExpiryDigestNotification::class);

        // Running again must not duplicate drafts.
        $this->artisan('accreditation:process-expiries', ['--create-drafts' => true])->assertSuccessful();
        $this->assertSame(6, Application::whereIn('applicant_user_id', array_map(fn ($c) => $c[0]->id, $cases))->where('request_type', 'renewal')->count());
    }

    public function test_expiry_reminder_is_signed_by_the_right_desk(): void
    {
        $user = $this->makeUser();

        $accreditation = (new ExpiryReminderNotification('Accreditation', 'J1911370126P', '2026-12-31', 14))->toMail($user);
        $this->assertStringContainsString('Accreditation desk', $accreditation->salutation);
        $this->assertStringNotContainsString('Registration desk', $accreditation->salutation);

        $registration = (new ExpiryReminderNotification('Registration', 'REG-001', '2026-12-31', 14))->toMail($user);
        $this->assertStringContainsString('Registration desk', $registration->salutation);
        $this->assertStringNotContainsString('Accreditation desk', $registration->salutation);
    }

    public function test_auto_drafts_are_prefilled_and_flagged(): void
    {
        $holder = $this->makeUser();
        $record = $this->makeRecord($holder, ['first_name' => 'Chipo', 'surname' => 'Ncube', 'sex' => 'Female', 'nationality' => 'Kenyan', 'expires_at' => now()->addDays(15)->toDateString()]);

        $this->artisan('accreditation:process-expiries', ['--create-drafts' => true])->assertSuccessful();

        $draft = Application::where('applicant_user_id', $holder->id)->first();
        $this->assertNotNull($draft);
        $this->assertSame('Chipo', $draft->form_data['first_name']);
        $this->assertSame('female', $draft->form_data['gender']);
        $this->assertSame($record->accreditation_number, $draft->form_data['accreditation_number']);
        $this->assertTrue($draft->form_data['auto_renewal_draft']);
        $this->assertSame('foreign', $draft->journalist_scope, 'non-Zimbabweans get the foreign renewal fee');
    }

    public function test_dry_run_changes_nothing(): void
    {
        Notification::fake();
        $holder = $this->makeUser();
        $this->makeRecord($holder, ['expires_at' => now()->addDays(30)->toDateString()]);

        $this->artisan('accreditation:process-expiries', ['--create-drafts' => true, '--dry-run' => true])->assertSuccessful();

        Notification::assertNothingSent();
        $this->assertSame(0, Application::where('applicant_user_id', $holder->id)->count());
    }

    public function test_draft_cleaner_keeps_auto_created_renewal_drafts(): void
    {
        $user = $this->makeUser();
        $old = now()->subDays(30);

        $plain = $this->makeApplication($user, ['is_draft' => true, 'status' => Application::DRAFT, 'form_data' => ['x' => 1]]);
        $auto = $this->makeApplication($user, ['is_draft' => true, 'status' => Application::DRAFT, 'request_type' => 'renewal', 'form_data' => ['auto_renewal_draft' => true]]);
        Application::whereIn('id', [$plain->id, $auto->id])->update(['created_at' => $old]);

        $this->artisan('drafts:clean-expired')->assertSuccessful();

        $this->assertNull(Application::find($plain->id), 'an ordinary old draft is deleted');
        $this->assertNotNull(Application::find($auto->id), 'an auto-created renewal draft is kept');
    }

    // ------------------------------------------------------------------ authenticity check

    private function makeDoc(Application $app, string $path, string $mime, string $type = 'passport_photo', ?string $sha = null): ApplicationDocument
    {
        return ApplicationDocument::create([
            'application_id' => $app->id, 'doc_type' => $type, 'file_path' => $path, 'original_name' => basename($path),
            'mime' => $mime, 'size' => (int) @filesize(Storage::disk('public')->path($path)), 'sha256' => $sha,
            'status' => 'pending', 'is_current' => true, 'version' => 1,
        ]);
    }

    private function png(string $name, string $extraBytes = ''): string
    {
        if (!extension_loaded('gd') || !function_exists('imagecreatetruecolor')) {
            $this->markTestSkipped('The GD extension is not available.');
        }

        $img = imagecreatetruecolor(400, 400);
        imagefill($img, 0, 0, imagecolorallocate($img, 200, 120, 40));
        $dir = Storage::disk('public')->path('tests');
        @mkdir($dir, 0777, true);
        $full = $dir . DIRECTORY_SEPARATOR . $name;
        imagepng($img, $full);
        if ($extraBytes !== '') {
            file_put_contents($full, $extraBytes, FILE_APPEND);
        }

        return 'tests/' . $name;
    }

    public function test_clean_image_is_low_risk_and_creates_no_follow_up(): void
    {
        config(['intake-automation.authenticity.ai_enabled' => false]);
        $app = $this->makeApplication($this->makeUser());
        $doc = $this->makeDoc($app, $this->png('clean-' . uniqid() . '.png'), 'image/png');

        (new AnalyzeUploadAuthenticity($doc->id))->handle(app(\App\Services\AI\MediaAuthenticityService::class));

        $check = DocumentAuthenticityCheck::where('application_document_id', $doc->id)->first();
        $this->assertSame('low', $check->risk);
        $this->assertSame(0, OfficerFollowUp::where('type', 'verification')->where('entity_id', $doc->id)->count());
    }

    public function test_image_with_ai_generation_metadata_is_flagged_high_and_queued_for_officers(): void
    {
        config(['intake-automation.authenticity.ai_enabled' => false]);
        $app = $this->makeApplication($this->makeUser());
        $doc = $this->makeDoc($app, $this->png('ai-' . uniqid() . '.png', '<x:DigitalSourceType>trainedAlgorithmicMedia</x:DigitalSourceType>'), 'image/png');

        (new AnalyzeUploadAuthenticity($doc->id))->handle(app(\App\Services\AI\MediaAuthenticityService::class));

        $check = DocumentAuthenticityCheck::where('application_document_id', $doc->id)->first();
        $this->assertSame('high', $check->risk);
        $this->assertSame('ai_generation_metadata', $check->signals[0]['code']);
        $this->assertSame(1, OfficerFollowUp::where('type', 'verification')->where('entity_id', $doc->id)->count());

        // Re-running does not queue a second follow-up.
        (new AnalyzeUploadAuthenticity($doc->id))->handle(app(\App\Services\AI\MediaAuthenticityService::class));
        $this->assertSame(1, OfficerFollowUp::where('type', 'verification')->where('entity_id', $doc->id)->count());
    }

    public function test_same_file_from_two_applicants_is_flagged_as_duplicate(): void
    {
        config(['intake-automation.authenticity.ai_enabled' => false]);
        $sha = hash('sha256', 'same-photo-bytes-' . uniqid());
        $a = $this->makeApplication($this->makeUser());
        $b = $this->makeApplication($this->makeUser());
        $this->makeDoc($a, $this->png('d1-' . uniqid() . '.png'), 'image/png', 'passport_photo', $sha);
        $docB = $this->makeDoc($b, $this->png('d2-' . uniqid() . '.png'), 'image/png', 'passport_photo', $sha);

        (new AnalyzeUploadAuthenticity($docB->id))->handle(app(\App\Services\AI\MediaAuthenticityService::class));

        $check = DocumentAuthenticityCheck::where('application_document_id', $docB->id)->first();
        $this->assertContains('duplicate_document', array_column($check->signals, 'code'));
        $this->assertSame('medium', $check->risk);
    }

    public function test_the_same_applicant_reusing_their_own_file_is_not_flagged(): void
    {
        config(['intake-automation.authenticity.ai_enabled' => false]);
        $user = $this->makeUser();
        $sha = hash('sha256', 'own-photo-' . uniqid());
        $a = $this->makeApplication($user);
        $b = $this->makeApplication($user, ['request_type' => 'renewal']);
        $this->makeDoc($a, $this->png('o1-' . uniqid() . '.png'), 'image/png', 'passport_photo', $sha);
        $docB = $this->makeDoc($b, $this->png('o2-' . uniqid() . '.png'), 'image/png', 'passport_photo', $sha);

        (new AnalyzeUploadAuthenticity($docB->id))->handle(app(\App\Services\AI\MediaAuthenticityService::class));

        $this->assertNotContains('duplicate_document', array_column(DocumentAuthenticityCheck::where('application_document_id', $docB->id)->first()->signals, 'code'));
    }

    public function test_video_metadata_naming_a_face_swap_tool_is_flagged(): void
    {
        $app = $this->makeApplication($this->makeUser());
        $dir = Storage::disk('public')->path('tests');
        @mkdir($dir, 0777, true);
        $name = 'clip-' . uniqid() . '.mp4';
        file_put_contents($dir . DIRECTORY_SEPARATOR . $name, "\x00\x00\x00\x18ftypmp42" . str_repeat("\x00", 200) . "encoder=HeyGen avatar v2" . str_repeat("\x00", 100));
        $doc = $this->makeDoc($app, 'tests/' . $name, 'video/mp4', 'past_work_sample_1');

        (new AnalyzeUploadAuthenticity($doc->id))->handle(app(\App\Services\AI\MediaAuthenticityService::class));

        $check = DocumentAuthenticityCheck::where('application_document_id', $doc->id)->first();
        $this->assertNotNull($check, 'video files are now analysed');
        $this->assertSame('high', $check->risk);
        $this->assertFalse($check->ai_ran, 'no AI call is made for video');
    }

    public function test_non_media_files_are_not_analysed(): void
    {
        $app = $this->makeApplication($this->makeUser());
        $doc = ApplicationDocument::create(['application_id' => $app->id, 'doc_type' => 'employment_letter', 'file_path' => 'tests/none.pdf', 'mime' => 'application/pdf', 'status' => 'pending', 'is_current' => true, 'version' => 1]);

        (new AnalyzeUploadAuthenticity($doc->id))->handle(app(\App\Services\AI\MediaAuthenticityService::class));

        $this->assertNull(DocumentAuthenticityCheck::where('application_document_id', $doc->id)->first());
    }

    // ------------------------------------------------------------------ risk summary

    public function test_risk_summary_levels(): void
    {
        $svc = app(ApplicationRiskSummary::class);
        $u1 = $this->makeUser();
        $u2 = $this->makeUser();
        $nid = '63-' . random_int(1000000, 9999999) . 'X50';

        $first = $this->makeApplication($u1, ['form_data' => ['national_reg_no' => $nid]]);
        $second = $this->makeApplication($u2, ['form_data' => ['national_reg_no' => $nid]]);

        $summary = $svc->summarize($second);
        $this->assertSame(40, $summary['score']);
        $this->assertSame('medium', $summary['level']);
        $this->assertStringContainsString('National ID', $summary['signals'][0]['label']);

        // An earlier rejected application adds weight but stays advisory.
        $this->makeApplication($u2, ['status' => Application::OFFICER_REJECTED]);
        $this->assertSame(55, $svc->summarize($second)['score']);

        // Same person, same ID: not a duplicate.
        $own = $this->makeApplication($u1, ['request_type' => 'renewal', 'form_data' => ['national_reg_no' => $nid . 'Z']]);
        $this->assertSame('low', $svc->summarize($own)['level']);
    }
}
