@extends('layouts.portal')
@section('title', 'Payment Queue')

@section('content')
<div class="zmc-dashboard-wrapper">
  <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
    <div>
      <h1 class="fw-bold m-0" style="font-size: var(--font-size-2xl); color:#1e293b;">Payment Queue</h1>
      <div class="text-muted mt-1" style="font-size: var(--font-size-base);">Every application waiting for Accounts, with filters.</div>
    </div>
    <a href="{{ route('staff.accounts.dashboard') }}" class="btn btn-white border shadow-sm btn-sm px-3"><i class="ri-dashboard-line me-1"></i> Overview</a>
  </div>

  <ul class="nav nav-pills mb-3">
    <li class="nav-item"><a class="nav-link {{ request('view') !== 'returned' ? 'active' : '' }}" href="{{ route('staff.accounts.queue') }}">Actionable <span class="badge bg-light text-dark ms-1">{{ $queueCounts['all'] }}</span></a></li>
    <li class="nav-item"><a class="nav-link {{ request('view') === 'returned' ? 'active' : '' }}" href="{{ route('staff.accounts.queue', ['view' => 'returned']) }}">Returned for Correction <span class="badge bg-light text-dark ms-1">{{ $queueCounts['returned'] }}</span></a></li>
  </ul>

  <form method="GET" class="zmc-card mb-3">
    @if(request('view'))<input type="hidden" name="view" value="{{ request('view') }}">@endif
    <div class="row g-2 align-items-end">
      <div class="col-md-3">
        <label class="form-label small fw-semibold">Search</label>
        <input class="form-control" name="search" value="{{ request('search') }}" placeholder="Reference or applicant">
      </div>
      <div class="col-md-2">
        <label class="form-label small fw-semibold">Status</label>
        <select class="form-select" name="status">
          <option value="">All</option>
          @foreach($queueStatuses as $st)
            <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst(str_replace('_',' ', $st)) }}</option>
          @endforeach
          <option value="correction_requested" @selected(request('status') === 'correction_requested')>Correction Requested</option>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label small fw-semibold">Method</label>
        <select class="form-select" name="method">
          <option value="">All</option>
          @foreach(['paynow_reference' => 'PayNow', 'proof_upload' => 'Proof upload', 'waiver' => 'Waiver'] as $val => $label)
            <option value="{{ $val }}" @selected(request('method') === $val)>{{ $label }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-md-1">
        <label class="form-label small fw-semibold">From</label>
        <input type="date" class="form-control" name="from" value="{{ request('from') }}">
      </div>
      <div class="col-md-1">
        <label class="form-label small fw-semibold">To</label>
        <input type="date" class="form-control" name="to" value="{{ request('to') }}">
      </div>
      <div class="col-md-2">
        <label class="form-label small fw-semibold">Availability</label>
        <select class="form-select" name="lock">
          <option value="">All</option>
          <option value="available" @selected(request('lock') === 'available')>Not locked</option>
          <option value="locked" @selected(request('lock') === 'locked')>Locked</option>
        </select>
      </div>
      <div class="col-md-1 d-grid">
        <button class="btn btn-dark"><i class="ri-filter-3-line"></i></button>
      </div>
    </div>
  </form>

  <div class="zmc-card p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th>Reference</th><th>Applicant</th><th>Type</th><th>Status</th><th>Method</th>
            <th>Proof</th><th>Assigned officer</th><th>Locked by</th><th class="text-end">Action</th>
          </tr>
        </thead>
        <tbody>
          @forelse($applications as $app)
            @php
              $hasProof = $app->payment_proof_path
                || $app->documents->contains(fn($d) => in_array($d->doc_type ?? $d->document_type ?? '', ['proof_of_payment', 'payment_proof'], true));
              $isCorrection = $app->isHeldByApplicant();
              $handler = \App\Support\ApplicationHandler::person($app);
            @endphp
            <tr>
              <td class="fw-bold">{{ $app->reference }}</td>
              <td>{{ $app->applicant?->name ?? '—' }}</td>
              <td><span class="badge bg-light text-dark border">{{ strtoupper($app->application_type ?? '—') }}</span></td>
              <td>
                <span class="badge {{ $isCorrection ? 'bg-warning text-dark' : 'bg-dark' }}">{{ str_replace('_', ' ', $app->status) }}</span>
              </td>
              <td>{{ str_replace('_', ' ', $app->payment_submission_method ?? 'none') }}</td>
              <td>
                @if($hasProof)
                  <a class="btn btn-sm zmc-icon-btn btn-outline-info" href="{{ route('staff.applications.file', ['application' => $app->id, 'kind' => 'proof']) }}" target="_blank" rel="noopener" title="View proof of payment"><i class="ri-attachment-2"></i></a>
                @else
                  <span class="text-muted">—</span>
                @endif
              </td>
              <td>
                <div class="fw-semibold">{{ $handler['name'] }}</div>
                <div class="text-muted small">{{ $handler['summary'] }}</div>
              </td>
              <td>{{ $app->locked_by ? ($app->lockedBy?->name ?? '#'.$app->locked_by) : 'Not locked' }}</td>
              <td class="text-end">
                @if($isCorrection)
                  <span class="badge bg-warning text-dark" title="Frozen with the applicant until they resubmit">
                    <i class="ri-lock-line me-1"></i>Frozen with applicant
                  </span>
                @else
                  <a class="btn btn-sm zmc-icon-btn btn-outline-primary" href="{{ route('staff.accounts.applications.show', $app->id) }}" title="Open"><i class="ri-arrow-right-up-line"></i></a>
                @endif
              </td>
            </tr>
          @empty
            <tr><td colspan="9" class="text-center text-muted p-4">Nothing in this queue.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    <div class="p-3">{{ $applications->links() }}</div>
  </div>
</div>
@endsection
