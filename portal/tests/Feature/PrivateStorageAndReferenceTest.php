<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Support\ReferenceSequence;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PrivateStorageAndReferenceTest extends TestCase
{
    public function test_guest_cannot_open_an_applicant_document(): void
    {
        Storage::fake('public');
        $owner = $this->makeUser();
        $app = $this->makeApplication($owner);
        Storage::disk('public')->put("documents/{$app->id}/passport.png", 'secret');

        $this->get("/storage/documents/{$app->id}/passport.png")->assertNotFound();
    }

    public function test_owner_can_open_their_document_but_another_applicant_cannot(): void
    {
        Storage::fake('public');
        $owner = $this->makeUser();
        $app = $this->makeApplication($owner);
        Storage::disk('public')->put("documents/{$app->id}/passport.png", 'secret');

        $this->actingAs($owner)->get("/storage/documents/{$app->id}/passport.png")->assertOk();

        $other = $this->makeUser();
        $this->actingAs($other)->get("/storage/documents/{$app->id}/passport.png")->assertNotFound();
    }

    public function test_payment_proof_is_visible_to_owner_and_staff_only(): void
    {
        Storage::fake('public');
        $owner = $this->makeUser();
        $app = $this->makeApplication($owner);
        $app->forceFill(['payment_proof_path' => 'payment_proofs/abc123.pdf'])->save();
        Storage::disk('public')->put('payment_proofs/abc123.pdf', 'proof');

        $this->actingAs($owner)->get('/storage/payment_proofs/abc123.pdf')->assertOk();
        $this->actingAs($this->makeStaff('accounts_payments'))->get('/storage/payment_proofs/abc123.pdf')->assertOk();
        $this->actingAs($this->makeUser())->get('/storage/payment_proofs/abc123.pdf')->assertNotFound();
    }

    public function test_complaint_attachment_is_staff_only(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('complaints/attachments/x.docx', 'doc');

        $this->actingAs($this->makeUser())->get('/storage/complaints/attachments/x.docx')->assertNotFound();
        $this->actingAs($this->makeStaff('complaints_officer'))->get('/storage/complaints/attachments/x.docx')->assertOk();
    }

    public function test_path_traversal_is_refused(): void
    {
        Storage::fake('public');
        $this->actingAs($this->makeStaff('super_admin'))
            ->get('/storage/documents/../../.env')
            ->assertNotFound();
    }

    public function test_reference_sequence_never_repeats_and_sorts_numerically(): void
    {
        $prefix = 'ZMC-TST-' . uniqid() . '-';
        $owner = $this->makeUser();
        // Existing data with a number past 9999: string sorting would pick 9999.
        $this->makeApplication($owner, ['reference' => $prefix . '9999']);
        $this->makeApplication($owner, ['reference' => $prefix . '10000']);

        $first = ReferenceSequence::next($prefix);
        $second = ReferenceSequence::next($prefix);

        $this->assertSame($prefix . '10001', $first);
        $this->assertSame($prefix . '10002', $second);
    }

    public function test_reference_sequence_hands_out_distinct_numbers_before_records_are_saved(): void
    {
        $prefix = 'ZMC-TST-' . uniqid() . '-';

        // Two submissions claim a number before either application row exists:
        // the old "highest + 1" code returned the same reference twice.
        $a = ReferenceSequence::next($prefix);
        $b = ReferenceSequence::next($prefix);

        $this->assertSame($prefix . '0001', $a);
        $this->assertSame($prefix . '0002', $b);
        $this->assertSame(2, (int) DB::table('reference_sequences')->where('prefix', $prefix)->value('last_number'));
    }
}
