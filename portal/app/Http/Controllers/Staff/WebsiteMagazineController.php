<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\WebsiteMagazineIssue;
use App\Support\AuditTrail;
use App\Support\FileType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * PR officer: add, edit, hide and remove the editions shown on the website's Magazine page.
 */
class WebsiteMagazineController extends Controller
{
    public function __construct()
    {
        // Also protected by the PR route group; kept here so a future route change
        // can't expose magazine management to other staff.
        $this->middleware(['auth', 'staff.portal', 'role:pr_officer|super_admin']);
    }

    public function index()
    {
        $issues = WebsiteMagazineIssue::query()
            ->orderBy('display_order')->orderByDesc('published_at')->orderByDesc('id')
            ->paginate(24);

        return view('staff.pr.magazine', compact('issues'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        if (!$request->hasFile('file') && empty($data['external_url'])) {
            throw ValidationException::withMessages([
                'file' => 'Upload the magazine PDF, or paste a link where it can be read online.',
            ]);
        }

        $issue = new WebsiteMagazineIssue($data);
        $issue->created_by = $request->user()->id;
        $issue->published_at = $this->publishedAt($data, null);
        $this->storeFiles($request, $issue);
        $issue->save();

        AuditTrail::log('website_magazine_create', $issue, ['title' => $issue->title]);

        return back()->with('success', 'Magazine edition "' . $issue->title . '" added.');
    }

    public function update(Request $request, WebsiteMagazineIssue $issue)
    {
        $data = $this->validated($request);

        $hasFileAfter = $request->hasFile('file') || $issue->file_path;
        if (!$hasFileAfter && empty($data['external_url'])) {
            throw ValidationException::withMessages([
                'file' => 'An edition needs a PDF or a link to read it online.',
            ]);
        }

        $oldFile = $issue->file_path;
        $oldCover = $issue->cover_path;

        $issue->fill($data);
        $issue->published_at = $this->publishedAt($data, $issue);

        if ($request->boolean('remove_cover') && !$request->hasFile('cover')) {
            $issue->cover_path = null;
        }
        $this->storeFiles($request, $issue);
        $issue->save();

        if ($oldFile && $oldFile !== $issue->file_path) {
            Storage::disk('public')->delete($oldFile);
        }
        if ($oldCover && $oldCover !== $issue->cover_path) {
            Storage::disk('public')->delete($oldCover);
        }

        AuditTrail::log('website_magazine_update', $issue, ['title' => $issue->title]);

        return back()->with('success', 'Magazine edition updated.');
    }

    public function destroy(WebsiteMagazineIssue $issue)
    {
        $title = $issue->title;
        foreach ([$issue->file_path, $issue->cover_path] as $path) {
            if ($path) {
                Storage::disk('public')->delete($path);
            }
        }
        $issue->delete();

        AuditTrail::log('website_magazine_delete', null, ['title' => $title]);

        return back()->with('success', 'Magazine edition "' . $title . '" removed from the website.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'issue_label' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'external_url' => ['nullable', 'url', 'max:2048'],
            'display_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'published_at' => ['nullable', 'date'],
            'is_published' => ['nullable', 'boolean'],
            'cover' => $this->imageUploadRules(10240, ['jpg', 'jpeg', 'png', 'webp']),
            'file' => $this->uploadFileRules(['pdf'], 51200),
            'remove_cover' => ['nullable', 'boolean'],
        ]);

        unset($data['cover'], $data['file'], $data['remove_cover']);

        $data['description'] = isset($data['description']) ? trim(strip_tags($data['description'])) ?: null : null;
        $data['display_order'] = (int) ($data['display_order'] ?? 0);
        $data['is_published'] = (bool) ($data['is_published'] ?? false);

        return $data;
    }

    private function publishedAt(array $data, ?WebsiteMagazineIssue $issue)
    {
        if (!$data['is_published']) {
            return $issue?->published_at; // keep the original date so re-publishing does not reorder it
        }

        return !empty($data['published_at']) ? $data['published_at'] : ($issue?->published_at ?? now());
    }

    private function storeFiles(Request $request, WebsiteMagazineIssue $issue): void
    {
        if ($request->hasFile('cover')) {
            $cover = $request->file('cover');
            $issue->cover_path = $this->storePublicContentFile($cover, 'content/magazine/covers', FileType::safeHashName($cover));
        }

        if ($request->hasFile('file')) {
            $pdf = $request->file('file');
            $issue->file_path = $this->storePublicContentFile($pdf, 'content/magazine', FileType::safeHashName($pdf));
            $issue->file_original_name = $pdf->getClientOriginalName();
            $issue->file_size_bytes = $pdf->getSize();
        }
    }
}
