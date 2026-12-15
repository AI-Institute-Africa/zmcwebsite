@extends('layouts.portal')

@section('title', 'Magazine')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
        <div>
            <a href="{{ route('staff.pr.dashboard') }}" class="btn btn-sm btn-light border rounded-pill mb-3">
                <i class="ri-arrow-left-line me-1"></i> Back to Dashboard
            </a>
            <h1 class="h3 fw-bold mb-1">Magazine</h1>
            <p class="text-muted mb-0">Add, edit, hide or remove the editions shown on the website's Magazine page (Media &rarr; Magazine).</p>
        </div>
    </div>

    @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
    @if(session('error')) <div class="alert alert-danger">{{ session('error') }}</div> @endif
    @if($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <section class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-white border-0 py-3">
            <h2 class="h5 fw-bold mb-1">Add a magazine edition</h2>
            <p class="small text-muted mb-0">
                <strong>Magazine PDF:</strong> up to 50 MB. <strong>Cover image:</strong> JPG, PNG or WebP, up to 10 MB (shown on the website).
                You can also paste a link where it can be read online (for example Issuu) instead of, or as well as, the PDF.
            </p>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('staff.pr.magazine.store') }}" enctype="multipart/form-data" class="row g-3">
                @csrf
                <div class="col-md-6"><label class="form-label" for="mag-title">Title <span class="text-danger">*</span></label><input id="mag-title" name="title" required maxlength="200" class="form-control" value="{{ old('title') }}" placeholder="e.g. ZMC Magazine"></div>
                <div class="col-md-3"><label class="form-label" for="mag-issue">Issue / edition</label><input id="mag-issue" name="issue_label" maxlength="120" class="form-control" value="{{ old('issue_label') }}" placeholder="e.g. Issue 3, December 2026"></div>
                <div class="col-md-3"><label class="form-label" for="mag-date">Publication date</label><input id="mag-date" name="published_at" type="date" class="form-control" value="{{ old('published_at', now()->format('Y-m-d')) }}"></div>
                <div class="col-md-6"><label class="form-label" for="mag-file">Magazine PDF</label><input id="mag-file" name="file" type="file" accept="application/pdf,.pdf" class="form-control"></div>
                <div class="col-md-6"><label class="form-label" for="mag-cover">Cover image</label><input id="mag-cover" name="cover" type="file" accept="image/jpeg,image/png,image/webp" class="form-control"></div>
                <div class="col-md-6"><label class="form-label" for="mag-link">Read-online link <span class="text-muted small">(optional)</span></label><input id="mag-link" name="external_url" type="url" maxlength="2048" class="form-control" value="{{ old('external_url') }}" placeholder="https://issuu.com/..."></div>
                <div class="col-md-3"><label class="form-label" for="mag-order">Display order</label><input id="mag-order" name="display_order" type="number" min="0" class="form-control" value="{{ old('display_order', 0) }}"><div class="form-text">Lower numbers first; equal numbers show newest first.</div></div>
                <div class="col-md-3 d-flex align-items-center">
                    <input type="hidden" name="is_published" value="0">
                    <div class="form-check form-switch mt-md-4"><input class="form-check-input" type="checkbox" name="is_published" value="1" id="mag-pub" checked><label class="form-check-label" for="mag-pub">Publish on the website now</label></div>
                </div>
                <div class="col-12"><label class="form-label" for="mag-desc">Short description <span class="text-muted small">(optional)</span></label><textarea id="mag-desc" name="description" rows="2" maxlength="2000" class="form-control" placeholder="What is in this edition?">{{ old('description') }}</textarea></div>
                <div class="col-12 d-flex justify-content-end"><button class="btn btn-primary px-4" type="submit"><i class="ri-upload-2-line me-1"></i>Add edition</button></div>
            </form>
        </div>
    </section>

    <section>
        <div class="d-flex justify-content-between align-items-center mb-3"><h2 class="h5 fw-bold mb-0">Editions</h2><span class="text-muted small">{{ $issues->total() }} {{ \Illuminate\Support\Str::plural('edition', $issues->total()) }}</span></div>
        <div class="row g-3">
            @forelse($issues as $issue)
                <div class="col-sm-6 col-lg-4 col-xl-3">
                    <div class="card h-100 border-0 shadow-sm rounded-4 overflow-hidden">
                        @if($issue->coverUrl())
                            <img src="{{ $issue->coverUrl() }}" class="card-img-top" style="height:220px;object-fit:cover" alt="Cover of {{ $issue->title }}">
                        @else
                            <div class="d-flex align-items-center justify-content-center bg-light text-muted" style="height:220px"><i class="ri-book-open-line fs-1"></i></div>
                        @endif
                        <div class="card-body">
                            <h3 class="h6 mb-1">{{ $issue->title }}</h3>
                            <div class="small text-muted">
                                @if($issue->issue_label){{ $issue->issue_label }} &middot; @endif
                                {{ $issue->published_at ? $issue->published_at->format('j M Y') : 'No date' }}
                                @unless($issue->is_published) &middot; <span class="badge bg-secondary">Hidden from website</span> @endunless
                            </div>
                            <div class="small text-muted mt-1">
                                @if($issue->file_path)<i class="ri-file-pdf-line"></i> PDF{{ $issue->fileSizeLabel() ? ' &middot; ' . $issue->fileSizeLabel() : '' }}@endif
                                @if($issue->external_url)<i class="ri-links-line ms-1"></i> Read online link @endif
                            </div>
                            <div class="d-flex flex-wrap gap-2 mt-3">
                                @if($issue->fileUrl())
                                    <a class="btn btn-sm btn-outline-secondary" href="{{ $issue->fileUrl() }}" target="_blank" rel="noopener"><i class="ri-eye-line"></i> View</a>
                                @endif
                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editIssue{{ $issue->id }}"><i class="ri-edit-line"></i> Edit</button>
                                <form method="POST" action="{{ route('staff.pr.magazine.destroy', $issue) }}" onsubmit="return confirm('Remove this edition from the website? The PDF and cover will be deleted. This cannot be undone.')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" type="submit"><i class="ri-delete-bin-line"></i> Delete</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12 text-center text-muted p-5 bg-white rounded-4 shadow-sm">No magazine editions yet. The website shows "Coming soon" until you add one.</div>
            @endforelse
        </div>
        @if($issues->hasPages())<div class="mt-4">{{ $issues->links() }}</div>@endif
    </section>

    @foreach($issues as $issue)
        <div class="modal fade" id="editIssue{{ $issue->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <form class="modal-content" method="POST" action="{{ route('staff.pr.magazine.update', $issue) }}" enctype="multipart/form-data">
                    @csrf @method('PUT')
                    <div class="modal-header">
                        <h2 class="modal-title h5">Edit magazine edition</h2>
                        <button class="btn-close" data-bs-dismiss="modal" type="button" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6"><label class="form-label">Title <span class="text-danger">*</span></label><input name="title" required maxlength="200" class="form-control" value="{{ $issue->title }}"></div>
                            <div class="col-md-3"><label class="form-label">Issue / edition</label><input name="issue_label" maxlength="120" class="form-control" value="{{ $issue->issue_label }}"></div>
                            <div class="col-md-3"><label class="form-label">Publication date</label><input name="published_at" type="date" class="form-control" value="{{ $issue->published_at?->format('Y-m-d') }}"></div>
                            <div class="col-md-6">
                                <label class="form-label">Replace PDF <span class="text-muted small">(optional)</span></label>
                                <input name="file" type="file" accept="application/pdf,.pdf" class="form-control">
                                @if($issue->file_path)<div class="form-text">Current: {{ $issue->file_original_name ?: 'PDF' }}</div>@endif
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Replace cover image <span class="text-muted small">(optional)</span></label>
                                <input name="cover" type="file" accept="image/jpeg,image/png,image/webp" class="form-control">
                                @if($issue->cover_path)
                                    <div class="form-check mt-1"><input class="form-check-input" type="checkbox" name="remove_cover" value="1" id="rmcover{{ $issue->id }}"><label class="form-check-label small" for="rmcover{{ $issue->id }}">Remove the current cover</label></div>
                                @endif
                            </div>
                            <div class="col-md-6"><label class="form-label">Read-online link</label><input name="external_url" type="url" maxlength="2048" class="form-control" value="{{ $issue->external_url }}"></div>
                            <div class="col-md-3"><label class="form-label">Display order</label><input name="display_order" type="number" min="0" class="form-control" value="{{ $issue->display_order }}"></div>
                            <div class="col-md-3 d-flex align-items-end">
                                <input type="hidden" name="is_published" value="0">
                                <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_published" value="1" id="pubissue{{ $issue->id }}" @checked($issue->is_published)><label class="form-check-label" for="pubissue{{ $issue->id }}">Published on website</label></div>
                            </div>
                            <div class="col-12"><label class="form-label">Short description</label><textarea name="description" rows="2" maxlength="2000" class="form-control">{{ $issue->description }}</textarea></div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-light" data-bs-dismiss="modal" type="button">Cancel</button>
                        <button class="btn btn-primary" type="submit">Save changes</button>
                    </div>
                </form>
            </div>
        </div>
    @endforeach
</div>
@endsection
