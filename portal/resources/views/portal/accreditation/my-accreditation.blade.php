@extends('layouts.portal')

@section('title', 'My Accreditation')
@section('page_title', 'MY ACCREDITATION')

@section('content')
<div id="my-accreditation-page">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="fw-bold text-dark m-0" style="font-size:18px;">My Accreditation</h1>
    @if($record)
      <a href="{{ route('accreditation.digital-id') }}" class="btn btn-dark btn-sm"><i class="ri-id-card-line me-1"></i> Digital ID</a>
    @endif
  </div>

  @if(!$record)
    <div class="alert alert-info">
      <i class="ri-information-line me-1"></i>
      You don't have an accreditation record yet. Once an application is approved and issued it appears here.
      <a href="{{ route('accreditation.new') }}" class="alert-link">Start an application</a>.
    </div>
  @else
    @php
      $expired = $daysLeft !== null && $daysLeft < 0;
      $soon = $daysLeft !== null && $daysLeft >= 0 && $daysLeft <= 60;
    @endphp

    @if($expired)
      <div class="alert alert-danger"><strong>Your accreditation expired {{ abs($daysLeft) }} day(s) ago.</strong> Renew it to continue working as an accredited practitioner.</div>
    @elseif($soon)
      <div class="alert alert-warning"><strong>Your accreditation expires in {{ $daysLeft }} day(s).</strong> Renew now to avoid a gap.</div>
    @endif

    <div class="row g-3">
      <div class="col-lg-7">
        <div class="form-container">
          <div class="form-steps-container">
            <h2 class="fw-bold" style="font-size:16px;">{{ $record->full_name }}</h2>
            <div class="text-muted small mb-3">{{ $record->designation ?: 'Media practitioner' }}@if($record->organisation) &middot; {{ $record->organisation }}@endif</div>
            <table class="table table-sm mb-0">
              <tbody>
                <tr><th scope="row" class="fw-normal text-muted" style="width:38%">Accreditation number</th><td class="fw-bold">{{ $record->accreditation_number ?? '—' }}</td></tr>
                <tr><th scope="row" class="fw-normal text-muted">Status</th><td><span class="badge text-bg-{{ $record->status === 'active' && !$expired ? 'success' : 'secondary' }}">{{ $expired ? 'Expired' : ucfirst($record->status) }}</span></td></tr>
                <tr><th scope="row" class="fw-normal text-muted">Category</th><td>{{ $record->category ?: '—' }}</td></tr>
                <tr><th scope="row" class="fw-normal text-muted">Medium</th><td>{{ $record->medium ?: '—' }}</td></tr>
                <tr><th scope="row" class="fw-normal text-muted">Issued</th><td>{{ optional($record->issued_at)->format('d M Y') ?? '—' }}</td></tr>
                <tr><th scope="row" class="fw-normal text-muted">Expires</th><td>{{ optional($record->expires_at)->format('d M Y') ?? '—' }}@if($daysLeft !== null && !$expired) <span class="text-muted">({{ $daysLeft }} days left)</span>@endif</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="col-lg-5">
        <div class="form-container mb-3">
          <div class="form-steps-container">
            <h2 class="fw-bold" style="font-size:15px;">Renewal</h2>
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
          </div>
        </div>

        <div class="form-container">
          <div class="form-steps-container">
            <h2 class="fw-bold" style="font-size:15px;">Linked organisations</h2>
            @forelse($organisations as $link)
              <div class="small">{{ $link->mediaHouse?->name ?? 'Organisation' }}@if($link->role) <span class="text-muted">&middot; {{ $link->role }}</span>@endif</div>
            @empty
              <p class="small text-muted mb-0">No organisation is linked to you.</p>
            @endforelse
          </div>
        </div>
      </div>
    </div>
  @endif

  @if($applications->count())
    <div class="form-container mt-3">
      <div class="form-steps-container">
        <h2 class="fw-bold" style="font-size:15px;">Application history</h2>
        <div class="table-responsive">
          <table class="table table-sm align-middle mb-0">
            <thead><tr><th>Reference</th><th>Type</th><th>Status</th><th>Date</th></tr></thead>
            <tbody>
              @foreach($applications as $a)
                <tr>
                  <td class="fw-bold small">{{ $a->reference }}</td>
                  <td>{{ ucfirst((string) $a->request_type) }}</td>
                  <td><span class="badge text-bg-secondary">{{ $a->is_draft ? 'Draft' : ucwords(str_replace('_', ' ', (string) $a->status)) }}</span></td>
                  <td class="small text-muted">{{ optional($a->submitted_at ?? $a->created_at)->format('d M Y') }}</td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </div>
    </div>
  @endif
</div>
@endsection
