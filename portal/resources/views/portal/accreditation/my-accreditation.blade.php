@extends('layouts.portal')

@section('title', 'My Accreditation')
@section('page_title', 'MY ACCREDITATION')

@section('content')
@php
  $AS = \App\Support\ApplicationStatus::class;
  // The application the practitioner should be following right now (newest one that is submitted and not finished).
  $tracked = $applications->first(fn ($a) => !$a->is_draft && !$AS::isClosed($a->status) && $AS::stage($a->status) < count($AS::TRACK_STEPS) - 1)
          ?? $applications->first(fn ($a) => !$a->is_draft && !$AS::isClosed($a->status));
@endphp
<div id="my-accreditation-page">
  <x-applicant.page-header title="My Accreditation" subtitle="Your accreditation details, renewal and the progress of your applications." icon="ri-shield-user-line"
    :crumbs="['Dashboard' => route('accreditation.home'), 'My Accreditation' => null]">
    @if($record)
      <a href="{{ route('accreditation.digital-id') }}" class="btn btn-dark btn-sm"><i class="ri-id-card-line me-1" aria-hidden="true"></i> Digital ID</a>
    @endif
  </x-applicant.page-header>

  @if($tracked)
    <section class="za-card mb-3" aria-labelledby="za-track-h">
      <h2 class="za-card__title" id="za-track-h"><i class="ri-route-line" aria-hidden="true"></i> Where your application is
        <span class="ms-auto d-flex align-items-center gap-2 flex-wrap">
          <span class="small text-muted fw-normal">{{ $tracked->reference }} &middot; {{ ucfirst((string) $tracked->request_type) }}</span>
          <x-applicant.status-chip :status="$tracked->status" />
        </span>
      </h2>
      <x-applicant.status-tracker :status="$tracked->status" />
      @if($AS::isReturned($tracked->status))
        <div class="mt-3">
          <a href="{{ route('accreditation.applications.edit', $tracked) }}" class="btn btn-dark btn-sm"><i class="ri-edit-2-line me-1" aria-hidden="true"></i> Fix the highlighted items and resubmit</a>
        </div>
      @else
        <div class="za-note za-note--lock mt-3"><i class="ri-lock-line" aria-hidden="true"></i>
          <span>Your application is submitted and locked. You can't edit it unless ZMC sends it back for a correction. You'll be notified if that happens.</span>
        </div>
      @endif
    </section>
  @endif

  @if(!$record)
    <div class="alert alert-info">
      <i class="ri-information-line me-1" aria-hidden="true"></i>
      You don't have an accreditation record yet. Once an application is approved and issued it appears here.
      <a href="{{ route('accreditation.new') }}" class="alert-link">Start an application</a>.
    </div>
  @else
    @php
      $expired = $daysLeft !== null && $daysLeft < 0;
      $soon = $daysLeft !== null && $daysLeft >= 0 && $daysLeft <= 60;
    @endphp

    @if($expired)
      <div class="alert alert-danger" role="alert"><strong>Your accreditation expired {{ abs($daysLeft) }} day(s) ago.</strong> Renew it to continue working as an accredited practitioner.</div>
    @elseif($soon)
      <div class="alert alert-warning" role="status"><strong>Your accreditation expires in {{ $daysLeft }} day(s).</strong> Renew now to avoid a gap.</div>
    @endif

    <div class="row g-3">
      <div class="col-lg-7">
        <section class="za-card h-100" aria-labelledby="za-details-h">
          <h2 class="za-card__title" id="za-details-h">{{ $record->full_name }}</h2>
          <div class="text-muted small mb-2">{{ $record->designation ?: 'Media practitioner' }}@if($record->organisation) &middot; {{ $record->organisation }}@endif</div>
          <dl class="za-dl">
            <dt>Accreditation number</dt><dd class="fw-bold">{{ \App\Support\PractitionerCard::accreditationNumber($record->application, $record) }}</dd>
            <dt>Status</dt>
            <dd>
              @if($expired)
                <span class="zmc-chip zmc-chip--danger"><i class="ri-time-line" aria-hidden="true"></i> Expired</span>
              @elseif($record->status === 'active')
                <span class="zmc-chip zmc-chip--success"><i class="ri-checkbox-circle-line" aria-hidden="true"></i> Active</span>
              @else
                <span class="zmc-chip zmc-chip--secondary">{{ ucfirst((string) $record->status) }}</span>
              @endif
            </dd>
            <dt>Category</dt><dd>{{ $record->category ?: '—' }}</dd>
            <dt>Medium</dt><dd>{{ $record->medium ?: '—' }}</dd>
            <dt>Issued</dt><dd>{{ optional($record->issued_at)->format('d M Y') ?? '—' }}</dd>
            <dt>Expires</dt><dd>{{ optional($record->expires_at)->format('d M Y') ?? '—' }}@if($daysLeft !== null && !$expired) <span class="text-muted fw-normal">({{ $daysLeft }} days left)</span>@endif</dd>
          </dl>
        </section>
      </div>

      <div class="col-lg-5">
        <section class="za-card" aria-labelledby="za-renew-h">
          <h2 class="za-card__title" id="za-renew-h"><i class="ri-refresh-line" aria-hidden="true"></i> Renewal</h2>
          @if($renewal)
            <p class="small mb-2">
              A renewal ({{ $renewal->reference }}) is
              <strong>{{ $renewal->is_draft ? 'ready for you to confirm' : ucwords(str_replace('_', ' ', (string) $renewal->status)) }}</strong>.
            </p>
            <a href="{{ $renewal->is_draft ? route('accreditation.renewal', ['draft' => $renewal->reference]) : route('accreditation.renewals.index') }}" class="btn btn-dark btn-sm">
              {{ $renewal->is_draft ? 'Review and submit' : 'View renewals' }}
            </a>
          @else
            <p class="small text-muted mb-2">Your details are pre-filled, so you only confirm or update them.</p>
            <a href="{{ route('accreditation.renewal') }}" class="btn {{ ($soon || $expired) ? 'btn-dark' : 'btn-outline-dark' }} btn-sm">Renew accreditation</a>
          @endif
          <a href="{{ route('accreditation.replacement') }}" class="btn btn-outline-secondary btn-sm ms-1">Replace lost/damaged card</a>
        </section>

        <section class="za-card" aria-labelledby="za-org-h">
          <h2 class="za-card__title" id="za-org-h"><i class="ri-building-line" aria-hidden="true"></i> Linked organisations</h2>
          @forelse($organisations as $link)
            <div class="small">{{ $link->mediaHouse?->name ?? 'Organisation' }}@if($link->role) <span class="text-muted">&middot; {{ $link->role }}</span>@endif</div>
          @empty
            <p class="small text-muted mb-0">No organisation is linked to you.</p>
          @endforelse
        </section>
      </div>
    </div>
  @endif

  @if($applications->count())
    <section class="za-card mt-3" aria-labelledby="za-hist-h">
      <h2 class="za-card__title" id="za-hist-h"><i class="ri-history-line" aria-hidden="true"></i> Application history</h2>
      <div class="table-responsive">
        <table class="table table-sm align-middle mb-0 za-stack">
          <thead><tr><th scope="col">Reference</th><th scope="col">Type</th><th scope="col">Status</th><th scope="col">Date</th><th scope="col"><span class="za-sr">Action</span></th></tr></thead>
          <tbody>
            @foreach($applications as $a)
              <tr>
                <td data-label="Reference" class="fw-bold small">{{ $a->reference }}</td>
                <td data-label="Type">{{ ucfirst((string) $a->request_type) }}</td>
                <td data-label="Status">
                  <x-applicant.status-chip :status="$a->status" />
                </td>
                <td data-label="Date" class="small text-muted">{{ optional($a->submitted_at ?? $a->created_at)->format('d M Y') }}</td>
                <td data-label="">
                  @if($AS::isReturned($a->status))
                    <a href="{{ route('accreditation.applications.edit', $a) }}" class="btn btn-sm btn-dark">Fix &amp; resubmit</a>
                  @elseif($a->is_draft)
                    @php
                      $draftRoute = $a->request_type === 'new' ? 'accreditation.new' : ($a->request_type === 'replacement' ? 'accreditation.replacement' : 'accreditation.renewal');
                    @endphp
                    <a href="{{ route($draftRoute, ['draft' => $a->reference]) }}" class="btn btn-sm btn-outline-dark">Continue draft</a>
                  @else
                    <span class="small text-muted"><i class="ri-lock-line" aria-hidden="true"></i> Locked</span>
                  @endif
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </section>
  @endif
</div>
@endsection
