@extends('layouts.portal')
@section('title', 'Paid via Upload')

@section('content')
<div class="zmc-dashboard-wrapper">
  <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
    <div>
      <h1 class="fw-bold m-0" style="font-size: var(--font-size-2xl); color:#1e293b;">Paid via Upload</h1>
      <div class="text-muted mt-1" style="font-size: var(--font-size-base);">Payment proofs uploaded by applicants, kept for audit like the PayNow payments.</div>
    </div>
    <a href="{{ route('staff.accounts.paynow.transactions') }}" class="btn btn-white border shadow-sm btn-sm px-3"><i class="ri-bank-card-line me-1"></i> Paid via PayNow</a>
  </div>

  <form method="GET" class="zmc-card mb-3">
    <div class="row g-2 align-items-end">
      <div class="col-md-4">
        <label class="form-label small fw-semibold">Search</label>
        <input class="form-control" name="search" value="{{ request('search') }}" placeholder="Reference or applicant">
      </div>
      <div class="col-md-2">
        <label class="form-label small fw-semibold">Payment status</label>
        <select class="form-select" name="status">
          <option value="">All</option>
          @foreach(['paid' => 'Paid', 'pending' => 'Pending', 'rejected' => 'Rejected'] as $val => $label)
            <option value="{{ $val }}" @selected(request('status') === $val)>{{ $label }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label small fw-semibold">From</label>
        <input type="date" class="form-control" name="from" value="{{ request('from') }}">
      </div>
      <div class="col-md-2">
        <label class="form-label small fw-semibold">To</label>
        <input type="date" class="form-control" name="to" value="{{ request('to') }}">
      </div>
      <div class="col-md-2 d-grid">
        <button class="btn btn-dark"><i class="ri-filter-3-line me-1"></i> Filter</button>
      </div>
    </div>
  </form>

  <div class="zmc-card p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr>
            <th>Reference</th><th>Applicant</th><th>Amount</th><th>Uploaded</th><th>Proof</th>
            <th>Status</th><th>Verified by</th><th>Marked paid by</th><th>Receipt</th><th class="text-end">Action</th>
          </tr>
        </thead>
        <tbody>
          @forelse($applications as $app)
            @php
              $verifiedBy = $app->paymentSubmissions->whereNotNull('verified_by')->sortByDesc('verified_at')->first()?->verifier?->name;
              $paidBy = $app->payments->where('status', 'paid')->sortByDesc('confirmed_at')->first()?->recorder?->name;
              $amount = $app->paymentSubmissions->sortByDesc('created_at')->first()?->amount ?? $app->proof_amount_paid;
            @endphp
            <tr>
              <td class="fw-bold">{{ $app->reference }}</td>
              <td>{{ $app->applicant?->name ?? '—' }}</td>
              <td>{{ $amount !== null ? number_format((float) $amount, 2) : '—' }}</td>
              <td>{{ optional($app->payment_proof_uploaded_at)->format('d M Y H:i') ?? '—' }}</td>
              <td>
                <a class="btn btn-sm zmc-icon-btn btn-outline-info" href="{{ route('staff.applications.file', ['application' => $app->id, 'kind' => 'proof']) }}" target="_blank" rel="noopener" title="View proof"><i class="ri-attachment-2"></i></a>
              </td>
              <td>
                <span class="badge bg-light text-dark border">{{ $app->proof_status ?: ($app->payment_status ?: 'uploaded') }}</span>
              </td>
              <td>{{ $verifiedBy ?? '—' }}</td>
              <td>{{ $paidBy ?? '—' }}</td>
              <td>{{ $app->receipt_number ?? '—' }}</td>
              <td class="text-end">
                <a class="btn btn-sm zmc-icon-btn btn-outline-primary" href="{{ route('staff.accounts.applications.show', $app->id) }}" title="Open"><i class="ri-arrow-right-up-line"></i></a>
              </td>
            </tr>
          @empty
            <tr><td colspan="10" class="text-center text-muted p-4">No uploaded payment proofs found.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    <div class="p-3">{{ $applications->links() }}</div>
  </div>
</div>
@endsection
