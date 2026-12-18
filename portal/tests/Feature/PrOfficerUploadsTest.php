<?php

namespace Tests\Feature;

use App\Models\WebsiteDownload;
use App\Models\WebsiteMediaItem;
use Illuminate\Http\UploadedFile;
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

    public function test_pr_workspace_pages_render(): void
    {
        $pr = $this->pr();

        foreach ([
            '/staff/pr',
            '/staff/pr/gallery',
            '/staff/pr/magazine',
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

    public function test_reports_and_documents_rejects_an_unsupported_file_type(): void
    {
        $res = $this->actingAs($this->pr())->withSession(['active_staff_role' => 'pr_officer'])
            ->post(route('staff.pr.downloads.store'), [
                'title' => 'Executable',
                'category' => 'organizational_documents',
                'file' => UploadedFile::fake()->createWithContent('payload.exe', "MZ\x90\x00"),
            ]);

        $res->assertSessionHasErrors('file');
        $this->assertDatabaseMissing('website_downloads', ['title' => 'Executable']);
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
