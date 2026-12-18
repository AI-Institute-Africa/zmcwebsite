<?php

namespace Tests\Feature;

use App\Models\WebsiteDownload;
use App\Models\WebsiteMediaItem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PrOfficerUploadsTest extends TestCase
{
    private const PNG_1X1 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    private function pr()
    {
        return $this->makeStaff('pr_officer');
    }

    private function pdf(string $name = 'report.pdf', int $paddingBytes = 0): UploadedFile
    {
        $content = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n";
        if ($paddingBytes > 0) {
            $content .= str_repeat("\n", $paddingBytes);
        }

        return UploadedFile::fake()->createWithContent($name, $content);
    }

    private function png(string $name = 'photo.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode(self::PNG_1X1));
    }

    /**
     * A real on-disk PDF of the requested size, so a large upload is not
     * limited by PHP's memory while the test runs.
     */
    private function largePdf(int $bytes, string $name = 'annual-report.pdf'): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'zmc-upload-');
        $handle = fopen($path, 'wb');
        fwrite($handle, "%PDF-1.4\n");
        fseek($handle, $bytes - 1);
        fwrite($handle, "\n");
        fclose($handle);

        return new UploadedFile($path, $name, 'application/pdf', null, true);
    }

    public function test_pr_workspace_pages_render(): void
    {
        $pr = $this->pr();

        foreach ([
            '/staff/pr',
            '/staff/pr/gallery',
            '/staff/pr/magazine',
            '/staff/pr/documents',
            '/staff/pr/website-people',
            '/staff/pr/subscribers',
            '/staff/pr/website-settings',
        ] as $url) {
            $this->actingAs($pr)->withSession(['active_staff_role' => 'pr_officer'])
                ->get($url)->assertOk();
        }
    }

    public function test_pr_can_upload_a_document_to_reports_and_documents(): void
    {
        $res = $this->actingAs($this->pr())->withSession(['active_staff_role' => 'pr_officer'])
            ->post(route('staff.pr.downloads.store'), [
                'title' => 'Annual Report 2026',
                'description' => 'Published annual report',
                'category' => 'organizational_documents',
                'file' => $this->pdf(),
                'is_published' => 1,
            ]);

        $res->assertRedirect();
        $res->assertSessionHasNoErrors();

        $download = WebsiteDownload::where('title', 'Annual Report 2026')->first();
        $this->assertNotNull($download);
        $this->assertNotNull($download->file_path);
        $this->assertSame('report.pdf', $download->file_original_name);
        $this->assertSame('application/pdf', $download->file_mime);
    }

    public function test_reports_and_documents_accepts_a_file_over_the_old_20_mb_limit(): void
    {
        // 21 MB of padding after a valid PDF header: rejected under the old
        // 20480 KB rule, accepted under the 100 MB rule.
        $res = $this->actingAs($this->pr())->withSession(['active_staff_role' => 'pr_officer'])
            ->post(route('staff.pr.downloads.store'), [
                'title' => 'Large Annual Report',
                'category' => 'organizational_documents',
                'file' => $this->pdf('large-report.pdf', 21 * 1024 * 1024),
                'is_published' => 1,
            ]);

        $res->assertRedirect();
        $res->assertSessionHasNoErrors();
        $this->assertDatabaseHas('website_downloads', ['title' => 'Large Annual Report']);
    }

    public function test_reports_and_documents_accepts_a_100_mb_document(): void
    {
        $res = $this->actingAs($this->pr())->withSession(['active_staff_role' => 'pr_officer'])
            ->post(route('staff.pr.downloads.store'), [
                'title' => '100 MB Annual Report',
                'category' => 'organizational_documents',
                'file' => $this->largePdf(100 * 1024 * 1024),
                'is_published' => 1,
            ]);

        $res->assertRedirect();
        $res->assertSessionHasNoErrors();

        $download = WebsiteDownload::where('title', '100 MB Annual Report')->first();
        $this->assertNotNull($download);
        $this->assertSame(100 * 1024 * 1024, (int) $download->file_size_bytes);

        if ($download->file_path) {
            Storage::disk('public')->delete($download->file_path);
        }
    }

    public function test_pr_can_create_several_documents_and_move_one_to_another_section(): void
    {
        $pr = $this->pr();

        foreach (['Registration Form', 'FOIA Guidelines'] as $i => $title) {
            $res = $this->actingAs($pr)->withSession(['active_staff_role' => 'pr_officer'])
                ->post(route('staff.pr.downloads.store'), [
                    'title' => $title,
                    'category' => $i === 0 ? 'registration_accreditation_forms' : 'foia_forms',
                    'file' => $this->pdf($i === 0 ? 'registration.pdf' : 'foia.pdf'),
                    'is_published' => 1,
                ]);
            $res->assertRedirect();
            $res->assertSessionHasNoErrors();
        }

        $this->assertSame(2, WebsiteDownload::whereIn('title', ['Registration Form', 'FOIA Guidelines'])->count());

        $download = WebsiteDownload::where('title', 'Registration Form')->firstOrFail();
        $res = $this->actingAs($pr)->withSession(['active_staff_role' => 'pr_officer'])
            ->put(route('staff.pr.downloads.update', $download), [
                'title' => 'Registration Form',
                'category' => 'legislation',
                'is_published' => 1,
            ]);

        $res->assertRedirect();
        $res->assertSessionHasNoErrors();
        $this->assertSame('legislation', $download->fresh()->category);
    }

    public function test_reports_and_documents_rejects_an_unsupported_file_type(): void
    {
        $pr = $this->pr();

        $res = $this->from(route('staff.pr.documents'))
            ->actingAs($pr)->withSession(['active_staff_role' => 'pr_officer'])
            ->post(route('staff.pr.downloads.store'), [
                'title' => 'Executable',
                'category' => 'organizational_documents',
                'file' => UploadedFile::fake()->createWithContent('payload.exe', "MZ\x90\x00"),
            ]);

        $res->assertRedirect(route('staff.pr.documents'));
        $res->assertSessionHasErrors('file');
        $this->assertDatabaseMissing('website_downloads', ['title' => 'Executable']);

        // The failure must be visible on the page, not silent.
        $this->actingAs($pr)->withSession(['active_staff_role' => 'pr_officer'])
            ->get(route('staff.pr.documents'))
            ->assertOk()
            ->assertSee('The last action could not be saved.');
    }

    public function test_pr_can_upload_pictures_to_the_gallery(): void
    {
        $res = $this->actingAs($this->pr())->withSession(['active_staff_role' => 'pr_officer'])
            ->post(route('staff.pr.gallery.store'), [
                'type' => 'image',
                'title' => '2026 Media Awards',
                'album' => '2026 Media Awards',
                'files' => [$this->png(), $this->png()],
            ]);

        $res->assertRedirect();
        $res->assertSessionHasNoErrors();
        $this->assertSame(2, WebsiteMediaItem::where('title', '2026 Media Awards')->count());
    }

    public function test_pr_can_insert_an_inline_image_in_a_story(): void
    {
        $this->actingAs($this->pr())->withSession(['active_staff_role' => 'pr_officer'])
            ->postJson(route('staff.pr.images.upload'), ['image' => $this->png('inline.png')])
            ->assertOk()
            ->assertJsonStructure(['url', 'path'])
            ->assertJsonPath('url', fn ($url) => str_contains($url, '/storage/content/news/inline/'));
    }
}
