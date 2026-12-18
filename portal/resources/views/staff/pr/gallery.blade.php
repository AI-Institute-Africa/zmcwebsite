@extends('layouts.portal')

@section('title', 'Gallery')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
        <div>
            <a href="{{ route('staff.pr.dashboard') }}" class="btn btn-sm btn-light border rounded-pill mb-3">
                <i class="ri-arrow-left-line me-1"></i> Back to Dashboard
            </a>
            <h1 class="h3 fw-bold mb-1">Gallery</h1>
            <p class="text-muted mb-0">Upload photos and videos to the public website. Group related photos by album or folder name.</p>
        </div>
    </div>

    @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
    @if(session('error')) <div class="alert alert-danger">{{ session('error') }}</div> @endif
    @if($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <section class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-white border-0 py-3">
            <h2 class="h5 fw-bold mb-1">Upload to Gallery</h2>
            <p class="small text-muted mb-0">Select multiple photos to create one album. The album name groups them together on the website.
                <strong>Pictures:</strong> JPG, PNG, WebP or GIF, up to 150 MB each. <strong>Video:</strong> MP4, MOV or WebM, up to 250 MB, or paste a YouTube / Vimeo link.</p>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('staff.pr.gallery.store') }}" enctype="multipart/form-data" class="row g-3">
                @csrf
                <div class="col-md-2"><label class="form-label">Media type</label><select name="type" class="form-select" id="gallery-type"><option value="image">Pictures</option><option value="video">Video</option></select></div>
                <div class="col-md-4"><label class="form-label">Album name <span class="text-muted small">(optional)</span></label><input name="album" class="form-control" placeholder="Same as Title if left empty" value="{{ old('album') }}"></div>
                <div class="col-md-6"><label class="form-label">Title</label><input name="title" required class="form-control" placeholder="e.g. 2026 Media Awards" value="{{ old('title') }}"><div class="form-text">Pictures uploaded together form one album on the website. The album is named after the Album name, or after this Title if you leave that empty.</div></div>
                <div class="col-md-8"><label class="form-label">Files <span class="text-muted small">(select multiple for an album)</span></label><input name="files[]" type="file" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif" multiple data-max-kb="256000" id="gallery-files"><div class="form-text" id="gallery-files-help">Pictures: JPG, PNG, WebP or GIF, up to 150 MB each (up to 50 at once).</div></div>
                <div class="col-md-4"><label class="form-label">Video URL <span class="text-muted small">(optional)</span></label><input name="external_url" class="form-control" placeholder="YouTube or hosted video URL"></div>
                <div class="col-12 d-none" id="gallery-caption-box">
                    <label class="form-label mb-1">Caption for each picture <span class="text-muted small">(optional)</span></label>
                    <div class="form-text mt-0 mb-2">A caption shows under that picture on the website. Tick <strong>Cover</strong> on the picture that should represent the album; leave all unticked to keep the current cover (or the first picture).</div>
                    <div id="gallery-caption-list" class="d-flex flex-column gap-2"></div>
                </div>
                <div class="col-md-3"><label class="form-label">Location <span class="text-muted small">(optional)</span></label><input name="location" class="form-control" maxlength="200" value="{{ old('location') }}" placeholder="e.g. Harare"></div>
                <div class="col-md-3"><label class="form-label">Date taken <span class="text-muted small">(optional)</span></label><input name="event_date" type="date" class="form-control" max="{{ now()->toDateString() }}" value="{{ old('event_date') }}"></div>
                <div class="col-md-6"><label class="form-label">Album description <span class="text-muted small">(optional)</span></label><textarea name="description" class="form-control" rows="2" placeholder="Short description shown once for the album or video"></textarea></div>
                <div class="col-12 d-flex justify-content-end"><button class="btn btn-primary px-4" type="submit"><i class="ri-upload-2-line me-1"></i>Upload to Gallery</button></div>
            </form>
        </div>
    </section>

    @if($albums->isNotEmpty())
    <section class="mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3"><h2 class="h5 fw-bold mb-0">Albums</h2><span class="text-muted small">{{ $albums->count() }} {{ $albums->count() === 1 ? 'album' : 'albums' }} on the website</span></div>
        <div class="row g-3">
            @foreach($albums as $album)
                <div class="col-md-6 col-xl-4"><div class="card border-0 shadow-sm rounded-4 h-100"><div class="card-body d-flex gap-3 align-items-center">
                    @if($album->cover_path)<img src="{{ asset('storage/'.$album->cover_path) }}" alt="" style="width:72px;height:72px;object-fit:cover;border-radius:12px;flex:none">@endif
                    <div class="flex-grow-1" style="min-width:0">
                        <div class="fw-semibold text-truncate" title="{{ $album->key }}">{{ $album->key }}</div>
                        <div class="small text-muted">{{ $album->count }} {{ $album->count === 1 ? 'picture' : 'pictures' }}@if($album->published < $album->count) · {{ $album->count - $album->published }} hidden @endif</div>
                        <div class="small text-muted text-truncate">@if($album->event_date){{ $album->event_date->format('j M Y') }}@endif @if($album->location)· {{ $album->location }}@endif</div>
                        <div class="d-flex gap-2 mt-2">
                            <button type="button" class="btn btn-sm btn-outline-primary js-album-edit" data-bs-toggle="modal" data-bs-target="#editAlbumModal"
                                data-album="{{ $album->key }}" data-description="{{ $album->description }}" data-location="{{ $album->location }}" data-event-date="{{ optional($album->event_date)->format('Y-m-d') }}"><i class="ri-edit-line"></i> Edit album</button>
                            <form method="POST" action="{{ route('staff.pr.gallery.album.destroy') }}" data-confirm="Delete the whole album “{{ $album->key }}” with all {{ $album->count }} {{ $album->count === 1 ? 'picture' : 'pictures' }}? This cannot be undone.">
                                @csrf @method('DELETE')
                                <input type="hidden" name="album" value="{{ $album->key }}">
                                <button class="btn btn-sm btn-outline-danger"><i class="ri-delete-bin-line"></i> Delete</button>
                            </form>
                        </div>
                    </div>
                </div></div></div>
            @endforeach
        </div>
    </section>

    <div class="modal fade" id="editAlbumModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
            <form method="POST" action="{{ route('staff.pr.gallery.album.update') }}">
                @csrf @method('PUT')
                <div class="modal-header"><h5 class="modal-title">Edit album</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
                <div class="modal-body">
                    <p class="small text-muted">Changes apply to every picture in the album.</p>
                    <input type="hidden" name="album" id="album-edit-key">
                    <div class="mb-3"><label class="form-label">Album name</label><input name="new_name" id="album-edit-name" required maxlength="100" class="form-control"></div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6"><label class="form-label">Location</label><input name="location" id="album-edit-location" maxlength="200" class="form-control"></div>
                        <div class="col-md-6"><label class="form-label">Date taken</label><input name="event_date" id="album-edit-date" type="date" max="{{ now()->toDateString() }}" class="form-control"></div>
                    </div>
                    <div><label class="form-label">Album description</label><textarea name="description" id="album-edit-description" rows="3" maxlength="2000" class="form-control"></textarea></div>
                </div>
                <div class="modal-footer"><button class="btn btn-light" data-bs-dismiss="modal" type="button">Cancel</button><button class="btn btn-primary" type="submit">Save album</button></div>
            </form>
        </div></div>
    </div>
    @endif

    <section>
        <div class="d-flex justify-content-between align-items-center mb-3"><h2 class="h5 fw-bold mb-0">Recent uploads</h2><span class="text-muted small">{{ $media->total() }} items</span></div>
        <form method="POST" action="{{ route('staff.pr.gallery.bulk') }}" id="gallery-bulk-form" class="d-flex flex-wrap align-items-center gap-2 bg-white rounded-4 shadow-sm p-2 px-3 mb-3">
            @csrf
            <label class="small d-flex align-items-center gap-1 mb-0" style="cursor:pointer"><input type="checkbox" class="form-check-input mt-0" id="gallery-select-all"> Select all on this page</label>
            <span class="small text-muted" id="gallery-selected-count">None selected</span>
            <select name="action" id="gallery-bulk-action" class="form-select form-select-sm w-auto ms-md-auto" aria-label="Action for the selected items">
                <option value="move">Move to album…</option>
                <option value="publish">Publish</option>
                <option value="unpublish">Hide from website</option>
                <option value="delete">Delete</option>
            </select>
            <input name="album" id="gallery-bulk-album" class="form-control form-control-sm w-auto" maxlength="100" placeholder="Album name" list="gallery-album-names">
            <datalist id="gallery-album-names">@foreach($albums as $album)<option value="{{ $album->key }}">@endforeach</datalist>
            <button class="btn btn-sm btn-primary" type="submit" id="gallery-bulk-apply" disabled>Apply</button>
        </form>
        <div class="row g-3">
            @forelse($media as $item)
                <div class="col-sm-6 col-lg-4 col-xl-3"><div class="card h-100 border-0 shadow-sm rounded-4 overflow-hidden">
                    <div class="position-relative">
                    @if($item->file_path)
                        @if($item->type === 'video')<video src="{{ asset('storage/'.$item->file_path) }}" class="w-100" style="height:160px;object-fit:cover" muted></video>
                        @else<img src="{{ asset('storage/'.$item->file_path) }}" class="card-img-top" style="height:160px;object-fit:cover" alt="{{ $item->title }}">@endif
                    @else<div class="d-flex align-items-center justify-content-center bg-light text-muted" style="height:160px"><i class="ri-video-line fs-1"></i></div>@endif
                    @if($item->is_cover)<span class="badge bg-warning text-dark position-absolute top-0 start-0 m-2"><i class="ri-star-fill"></i> Album cover</span>@endif
                    <label class="position-absolute top-0 end-0 m-2 bg-white rounded-2 px-2 py-1 shadow-sm d-flex align-items-center gap-1 small" style="cursor:pointer"><input type="checkbox" class="form-check-input mt-0 gallery-select" name="ids[]" value="{{ $item->id }}" form="gallery-bulk-form"> Select</label>
                    </div>
                    <div class="card-body">
                        <h3 class="h6 mb-1">{{ $item->title }}</h3>
                        <div class="small text-muted">
                            {{ ucfirst($item->type) }}@if($item->category) · {{ $item->category }}@endif @if($item->location) · <i class="ri-map-pin-line"></i> {{ $item->location }}@endif @if($item->event_date) · <i class="ri-calendar-line"></i> {{ $item->event_date->format('j M Y') }}@endif
                            @unless($item->is_published) · <span class="badge bg-secondary">Draft</span> @endunless
                        </div>
                        @if($item->caption)<div class="small fst-italic mt-1">“{{ $item->caption }}”</div>@endif
                        <div class="d-flex flex-wrap gap-2 mt-3">
                            @if($item->type === 'image')
                            <form method="POST" action="{{ route('staff.pr.gallery.cover', $item) }}">
                                @csrf
                                <button class="btn btn-sm {{ $item->is_cover ? 'btn-warning' : 'btn-outline-warning' }}" title="{{ $item->is_cover ? 'Remove as album cover' : 'Use as the cover of its album' }}"><i class="ri-star-{{ $item->is_cover ? 'fill' : 'line' }}"></i> {{ $item->is_cover ? 'Cover' : 'Set as cover' }}</button>
                            </form>
                            @endif
                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editMedia{{ $item->id }}">
                                <i class="ri-edit-line"></i> Edit
                            </button>
                            <form method="POST" action="{{ route('staff.pr.gallery.destroy', $item) }}" onsubmit="return confirm('Delete this gallery item?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger"><i class="ri-delete-bin-line"></i> Delete</button>
                            </form>
                        </div>
                    </div>
                </div></div>
            @empty
                <div class="col-12 text-center text-muted p-5 bg-white rounded-4 shadow-sm">No gallery items yet.</div>
            @endforelse
        </div>
        @if($media->hasPages())<div class="mt-4">{{ $media->links() }}</div>@endif
    </section>

    @foreach($media as $item)
        <div class="modal fade" id="editMedia{{ $item->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <form class="modal-content" method="POST" action="{{ route('staff.pr.gallery.update', $item) }}" enctype="multipart/form-data">
                    @csrf @method('PUT')
                    <div class="modal-header">
                        <h2 class="modal-title h5">Edit gallery item</h2>
                        <button class="btn-close" data-bs-dismiss="modal" type="button"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label">Media type</label>
                                <select name="type" class="form-select">
                                    <option value="image" @selected($item->type === 'image')>Picture</option>
                                    <option value="video" @selected($item->type === 'video')>Video</option>
                                </select>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label">Album / folder name</label>
                                <input name="category" class="form-control" value="{{ $item->category }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Location <span class="text-muted small">(optional)</span></label>
                                <input name="location" class="form-control" maxlength="200" value="{{ $item->location }}" placeholder="e.g. Harare, Rainbow Towers">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Date taken <span class="text-muted small">(optional)</span></label>
                                <input name="event_date" type="date" class="form-control" max="{{ now()->toDateString() }}" value="{{ optional($item->event_date)->format('Y-m-d') }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Display order</label>
                                <input name="display_order" type="number" min="0" class="form-control" value="{{ $item->display_order }}">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Title</label>
                                <input name="title" required class="form-control" value="{{ $item->title }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Replace file <span class="text-muted small">(optional)</span></label>
                                <input name="file" type="file" class="form-control" data-max-kb="256000">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Replace thumbnail <span class="text-muted small">(optional)</span></label>
                                <input name="thumbnail" type="file" accept="image/*" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Video URL <span class="text-muted small">(optional)</span></label>
                                <input name="external_url" type="url" class="form-control" value="{{ $item->external_url }}">
                            </div>
                            <div class="col-md-6 d-flex align-items-end">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_published" value="1" @checked($item->is_published) id="edit_media_pub{{ $item->id }}">
                                    <label class="form-check-label" for="edit_media_pub{{ $item->id }}">Published</label>
                                </div>
                            </div>
                            @if($item->type === 'image')
                            <div class="col-12">
                                <label class="form-label">Caption <span class="text-muted small">(optional, shown under this picture)</span></label>
                                <input name="caption" class="form-control" maxlength="300" value="{{ $item->caption }}" placeholder="e.g. Opening remarks by the Chairperson">
                            </div>
                            @endif
                            <div class="col-12">
                                <label class="form-label">Album description <span class="text-muted small">(optional)</span></label>
                                <textarea name="description" class="form-control" rows="2">{{ $item->description }}</textarea>
                            </div>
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

@push('scripts')
<script>
    (function () {
        var typeSelect = document.getElementById('gallery-type');
        var fileInput = document.getElementById('gallery-files');
        var box = document.getElementById('gallery-caption-box');
        var list = document.getElementById('gallery-caption-list');
        var urls = [];

        function clearList() {
            urls.forEach(function (u) { URL.revokeObjectURL(u); });
            urls = [];
            if (list) list.innerHTML = '';
            if (box) box.classList.add('d-none');
        }

        // One row per chosen picture: small preview, caption box, and a "Cover" choice.
        function buildList() {
            clearList();
            if (!fileInput || !list || !box || (typeSelect && typeSelect.value !== 'image')) return;
            var files = Array.prototype.slice.call(fileInput.files || []);
            if (!files.length) return;
            files.forEach(function (file, i) {
                var url = URL.createObjectURL(file);
                urls.push(url);
                var row = document.createElement('div');
                row.className = 'd-flex align-items-center gap-2 border rounded-3 p-2 bg-light';
                var img = document.createElement('img');
                img.src = url; img.alt = ''; img.style.cssText = 'width:56px;height:42px;object-fit:cover;border-radius:6px;flex:none';
                var name = document.createElement('div');
                name.className = 'small text-muted text-truncate'; name.style.cssText = 'width:130px;flex:none'; name.textContent = file.name; name.title = file.name;
                var cap = document.createElement('input');
                cap.type = 'text'; cap.name = 'captions[]'; cap.maxLength = 300; cap.className = 'form-control form-control-sm'; cap.placeholder = 'Caption (optional)';
                var label = document.createElement('label');
                label.className = 'small text-nowrap mb-0 d-flex align-items-center gap-1'; label.style.flex = 'none';
                var radio = document.createElement('input');
                radio.type = 'radio'; radio.name = 'cover_index'; radio.value = String(i); radio.className = 'form-check-input mt-0';
                label.appendChild(radio); label.appendChild(document.createTextNode('Cover'));
                row.appendChild(img); row.appendChild(name); row.appendChild(cap); row.appendChild(label);
                list.appendChild(row);
            });
            box.classList.remove('d-none');
        }

        if (fileInput) fileInput.addEventListener('change', buildList);
        if (typeSelect && fileInput) typeSelect.addEventListener('change', function () {
            var isImage = this.value === 'image';
            fileInput.multiple = isImage;
            fileInput.value = '';
            fileInput.accept = isImage ? 'image/jpeg,image/png,image/webp,image/gif' : 'video/mp4,video/quicktime,video/webm';
            var help = document.getElementById('gallery-files-help');
            if (help) help.textContent = isImage ? 'Pictures: JPG, PNG, WebP or GIF, up to 150 MB each (up to 50 at once).' : 'Video: MP4, MOV or WebM, up to 250 MB. Or leave this empty and paste a YouTube / Vimeo link on the right.';
            clearList();
        });
    })();
    (function () {
        document.querySelectorAll('form[data-confirm]').forEach(function (f) {
            f.addEventListener('submit', function (e) { if (!confirm(f.dataset.confirm)) e.preventDefault(); });
        });

        // Edit-album window: fill it from the clicked album.
        document.querySelectorAll('.js-album-edit').forEach(function (btn) {
            btn.addEventListener('click', function () {
                document.getElementById('album-edit-key').value = btn.dataset.album || '';
                document.getElementById('album-edit-name').value = btn.dataset.album || '';
                document.getElementById('album-edit-location').value = btn.dataset.location || '';
                document.getElementById('album-edit-date').value = btn.dataset.eventDate || '';
                document.getElementById('album-edit-description').value = btn.dataset.description || '';
            });
        });

        // Bulk bar: count the ticked items, show the album box only for "Move", confirm before deleting.
        var form = document.getElementById('gallery-bulk-form');
        if (!form) return;
        var boxes = function () { return Array.prototype.slice.call(document.querySelectorAll('.gallery-select')); };
        var count = document.getElementById('gallery-selected-count');
        var apply = document.getElementById('gallery-bulk-apply');
        var action = document.getElementById('gallery-bulk-action');
        var album = document.getElementById('gallery-bulk-album');
        var all = document.getElementById('gallery-select-all');
        function refresh() {
            var n = boxes().filter(function (c) { return c.checked; }).length;
            count.textContent = n === 0 ? 'None selected' : n + ' selected';
            apply.disabled = n === 0;
            album.style.display = action.value === 'move' ? '' : 'none';
            album.required = action.value === 'move';
            if (all) all.checked = n > 0 && n === boxes().length;
        }
        boxes().forEach(function (c) { c.addEventListener('change', refresh); });
        if (all) all.addEventListener('change', function () { boxes().forEach(function (c) { c.checked = all.checked; }); refresh(); });
        action.addEventListener('change', refresh);
        form.addEventListener('submit', function (e) {
            var n = boxes().filter(function (c) { return c.checked; }).length;
            if (action.value === 'delete' && !confirm('Delete ' + n + ' selected ' + (n === 1 ? 'item' : 'items') + ' from the gallery? This cannot be undone.')) e.preventDefault();
        });
        refresh();
    })();
</script>
@endpush
