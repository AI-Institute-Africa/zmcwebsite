@extends('layouts.portal')
@section('title', 'Payment Review')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
  <a href="{{ url()->previous() }}" class="btn btn-sm btn-outline-dark">
    <i class="ri-arrow-left-line me-1"></i> Back
  </a>
  <div>
    <h1 class="fw-bold mb-1">{{ $application->reference }}</h1>
    <div class="text-muted">{{ strtoupper($application->application_type) }} • {{ str_replace('_',' ', $application->status) }}</div>
  </div>
  <div class="d-flex align-items-center gap-2">
    <form action="{{ route('staff.accounts.applications.unlock', $application) }}" method="POST" class="d-inline">
       @csrf
       <button class="btn btn-sm btn-outline-warning">
         <i class="ri-lock-unlock-line me-1"></i> Release & Back
       </button>
    </form>
    <a href="{{ route('staff.accounts.dashboard') }}" class="btn btn-secondary d-none d-md-inline">Dashboard</a>
  </div>
</div>

@if(session('success')) 
  <div class="alert alert-success d-flex justify-content-between align-items-center">
    <div>{{ session('success') }}</div>
    @if(session('download_receipt_url'))
      <a href="{{ session('download_receipt_url') }}" target="_blank" class="btn btn-sm btn-success border-white ms-3">
        <i class="ri-file-list-3-line me-1"></i> View Receipt
      </a>
    @endif
  </div> 
@endif
@if($errors->any())
  <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<div class="row g-3">
  <div class="col-lg-7">
    <div class="card">
      <div class="card-header fw-bold">Applicant & Application</div>
      <div class="card-body">
        <div><b>Name:</b> {{ $application->applicant?->name ?? '—' }}</div>
        <div><b>Email:</b> {{ $application->applicant?->email ?? '—' }}</div>
        <div><b>Collection region:</b> {{ $application->collection_region ?? '—' }}</div>
        <div class="mt-2"><b>Submitted:</b> {{ $application->submitted_at?->format('Y-m-d H:i') ?? '—' }}</div>
        
        @if(in_array($application->status, [\App\Models\Application::PAID_CONFIRMED]) || $application->payment_status === 'paid' || $application->proof_status === 'approved')
          <div class="mt-3">
            <a href="{{ route('staff.accounts.applications.receipt', $application) }}" class="btn btn-sm btn-outline-primary">
              <i class="ri-file-download-line me-1"></i> Download Payment Receipt (PDF)
            </a>
          </div>
        @endif

        <hr>
        @include('staff.partials.application_details_card', ['application' => $application])
        @include('staff.partials.custom_fields_display', ['application' => $application])
      </div>
    </div>

    @php
      $latestSubmission = $application->paymentSubmissions->sortByDesc('created_at')->first();
      $latestPaid = $application->payments->where('status', 'paid')->sortByDesc('confirmed_at')->first();
      $proofDoc = $application->documents->first(fn($d) => in_array($d->doc_type ?? $d->document_type ?? '', ['proof_of_payment', 'payment_proof'], true));
      $waiverDoc = $application->documents->first(fn($d) => in_array($d->doc_type ?? $d->document_type ?? '', ['payment_waiver', 'waiver'], true));
      $hasProof = $application->payment_proof_path || $proofDoc;
      $hasWaiver = $application->waiver_path || $waiverDoc;
    @endphp

    <div class="card mt-3">
      <div class="card-header fw-bold"><i class="ri-team-line me-1"></i> Documents &amp; People</div>
      <div class="card-body small">
        <div class="d-flex flex-wrap gap-2 mb-3">
          @if($hasProof)
            <a class="btn btn-sm btn-outline-info" href="{{ route('staff.applications.file', ['application' => $application->id, 'kind' => 'proof']) }}" target="_blank" rel="noopener"><i class="ri-attachment-2 me-1"></i> Payment proof</a>
          @endif
          @if($hasWaiver)
            <a class="btn btn-sm btn-outline-info" href="{{ route('staff.applications.file', ['application' => $application->id, 'kind' => 'waiver']) }}" target="_blank" rel="noopener"><i class="ri-file-paper-2-line me-1"></i> Waiver letter</a>
          @endif
          @if(!$hasProof && !$hasWaiver)
            <span class="text-muted">No payment proof or waiver attached.</span>
          @endif
        </div>

        @php
          $handler = \App\Support\ApplicationHandler::person($application);
          $people = [
            'Currently handled by' => $handler['name'],
            'Workflow stage' => $handler['summary'],
            'Assigned officer' => $application->assignedOfficer?->name ?: 'Unassigned',
            'Accounts verifier' => $latestSubmission?->verifier?->name ?: 'Not verified yet',
            'Marked paid by' => $latestPaid?->recorder?->name ?: 'Not marked paid',
            'ID processed by' => $application->printedBy?->name ?: 'Not processed',
            'ID issued by' => $application->issuedBy?->name ?: 'Not issued',
          ];
        @endphp
        @foreach($people as $label => $value)
          <div class="d-flex justify-content-between py-1 border-bottom">
            <span class="text-muted">{{ $label }}</span>
            <span class="fw-semibold text-end">{{ $value ?: 'Not recorded' }}</span>
          </div>
        @endforeach
        @if($latestPaid?->confirmed_at)
          <div class="text-muted mt-2">Payment confirmed {{ $latestPaid->confirmed_at->format('d M Y H:i') }}</div>
        @endif
      </div>
    </div>

    <div class="card mt-3">
      <div class="card-header fw-bold bg-light d-flex justify-content-between align-items-center">
        <span><i class="ri-history-line me-1"></i> Payment History for this Applicant</span>
        <span class="badge bg-white text-dark border">{{ $userPayments->count() }} found</span>
      </div>
      <div class="card-body p-0">
        @if($userPayments->count())
          <div class="table-responsive">
            <table class="table table-sm table-hover mb-0 align-middle small">
              <thead class="bg-light">
                <tr>
                  <th class="ps-3">Ref</th>
                  <th>Amount</th>
                  <th>Method</th>
                  <th>Gateway</th>
                  <th>Status</th>
                  <th>Date</th>
                </tr>
              </thead>
              <tbody>
                @foreach($userPayments as $p)
                  @php
                    $pStatus = strtolower((string)$p->status);
                    $pBadge = match(true) {
                      $pStatus === 'paid' || $pStatus === 'confirmed' => 'success',
                      $pStatus === 'reversed' || $pStatus === 'failed' => 'danger',
                      $pStatus === 'processing' => 'warning',
                      default => 'info'
                    };
                    $gateway = ucfirst($p->gateway ?? $p->method ?? 'Manual');
                    $gatewayBadge = $p->gateway === 'paynow' ? 'primary' : 'secondary';
                  @endphp
                  <tr>
                    <td class="ps-3 fw-bold">
                      {{ $p->reference }}
                      @if($p->paynow_reference)
                        <br><small class="text-muted" title="PayNow Transaction ID">{{ $p->paynow_reference }}</small>
                      @endif
                    </td>
                    <td>{{ number_format($p->amount, 2) }} {{ $p->currency ?? 'ZWL' }}</td>
                    <td class="text-capitalize">
                      @if($p->payment_method)
                        {{ $p->payment_method }}
                      @else
                        {{ $p->method ?? 'N/A' }}
                      @endif
                    </td>
                    <td>
                      <span class="badge bg-{{ $gatewayBadge }}-subtle text-{{ $gatewayBadge }} border border-{{ $gatewayBadge }}">
                        {{ $gateway }}
                      </span>
                    </td>
                    <td><span class="badge bg-{{ $pBadge }}-subtle text-{{ $pBadge }} border border-{{ $pBadge }} text-capitalize">{{ $p->status }}</span></td>
                    <td>{{ $p->created_at?->format('d M Y H:i') }}</td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        @else
          <div class="p-4 text-center text-muted small">No previous payments found for this applicant.</div>
        @endif
      </div>
    </div>

    <div class="card mt-3">
      <div class="card-header fw-bold">Documents</div>
      <div class="card-body">
        @if($application->documents && $application->documents->count())
          <div class="list-group">
            @foreach($application->documents as $doc)
              <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center"
                 href="{{ $doc->url }}" target="_blank" rel="noopener">
                <div>
                  <div class="fw-semibold">{{ $doc->original_name ?? $doc->doc_type }}</div>
                  <div class="small text-muted">{{ strtoupper($doc->doc_type) }} • Uploaded {{ $doc->created_at?->format('Y-m-d H:i') }}</div>
                </div>
                <span class="badge bg-success-subtle text-success border border-success">View</span>
              </a>
            @endforeach
          </div>
        @else
          <div class="text-muted">No documents uploaded yet.</div>
        @endif
      </div>
    </div>

    @include('staff.partials.application_comments', ['application' => $application])
  </div>

  @if(isset($previousApplications) && $previousApplications->count())
  <div class="col-12">
    <div class="card mt-3">
      <div class="card-header fw-bold d-flex justify-content-between align-items-center" data-bs-toggle="collapse" data-bs-target="#prevAppsPanel" role="button" aria-expanded="false">
        <span><i class="ri-history-line me-1"></i> Previous Applications by This Applicant ({{ $previousApplications->count() }})</span>
        <i class="ri-arrow-down-s-line"></i>
      </div>
      <div class="collapse" id="prevAppsPanel">
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
              <thead class="bg-light">
                <tr>
                  <th>Reference</th>
                  <th>Type</th>
                  <th>Request</th>
                  <th>Status</th>
                  <th>Date</th>
                </tr>
              </thead>
              <tbody>
                @foreach($previousApplications as $prevApp)
                  <tr>
                    <td class="small fw-bold">{{ $prevApp->reference }}</td>
                    <td class="small text-capitalize">{{ $prevApp->application_type ?? '—' }}</td>
                    <td>
                      @php
                        $pReqType = $prevApp->request_type ?? 'new';
                        $pReqBadge = match($pReqType) { 'renewal' => 'warning', 'replacement' => 'info', default => 'success' };
                      @endphp
                      <span class="badge bg-{{ $pReqBadge }}">{{ ucfirst($pReqType) }}</span>
                    </td>
                    <td>@include('staff.partials.status-chip', ['status' => $prevApp->status])</td>
                    <td class="small text-muted">{{ $prevApp->created_at?->format('d M Y H:i') ?? '—' }}</td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
  @endif

  @if(isset($previousPayments) && $previousPayments->count())
  <div class="col-12">
    <div class="card mt-3">
      <div class="card-header fw-bold d-flex justify-content-between align-items-center" data-bs-toggle="collapse" data-bs-target="#prevPaymentsPanel" role="button" aria-expanded="false">
        <span><i class="ri-bank-card-line me-1"></i> Previous Payments by This Applicant ({{ $previousPayments->count() }})</span>
        <i class="ri-arrow-down-s-line"></i>
      </div>
      <div class="collapse" id="prevPaymentsPanel">
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
              <thead class="bg-light">
                <tr>
                  <th>Reference</th>
                  <th>Method</th>
                  <th>Amount</th>
                  <th>Status</th>
                  <th>Date</th>
                </tr>
              </thead>
              <tbody>
                @foreach($previousPayments as $prevPayment)
                  <tr>
                    <td class="small fw-bold">{{ $prevPayment->reference }}</td>
                    <td class="small text-uppercase">{{ $prevPayment->method ?? '—' }}</td>
                    <td class="small">{{ $prevPayment->amount ?? '—' }} {{ $prevPayment->currency ?? 'USD' }}</td>
                    <td>
                      @php
                        $payBadge = match($prevPayment->status) { 'paid' => 'success', 'pending' => 'warning', 'rejected','reversed','voided' => 'danger', default => 'secondary' };
                      @endphp
                      <span class="badge bg-{{ $payBadge }}">{{ ucfirst($prevPayment->status) }}</span>
                    </td>
                    <td class="small text-muted">{{ $prevPayment->created_at?->format('d M Y H:i') ?? '—' }}</td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
  @endif

  <div class="col-lg-5">
    <div class="card">
      <div class="card-header fw-bold">Payments Actions</div>
      <div class="card-body">
        <div class="text-muted small mb-3">
          Confirm payment proof / waiver. When approved, the application is sent to the Registrar.
        </div>

        @if(in_array($application->status, ['accounts_review','awaiting_accounts_verification','returned_to_accounts','registrar_approved','registrar_approved_pending_reg_fee','pending_accounts_from_registrar']))
          <form method="POST" action="{{ route('staff.accounts.applications.paid', $application) }}" class="mb-3">
            @csrf
            <label class="form-label fw-semibold">Decision notes (optional)</label>
            <textarea class="form-control mb-2" name="decision_notes" rows="3" placeholder="e.g. Proof valid / waiver accepted"></textarea>
            <button class="btn btn-success w-100"><i class="ri-check-line me-1"></i>Confirm Payment/Waiver & Send to Registrar</button>
          </form>

          <form method="POST" action="{{ route('staff.accounts.applications.return', $application) }}">
            @csrf
            <label class="form-label fw-semibold">Rejection / Return reason</label>
            <textarea class="form-control mb-2" name="decision_notes" rows="3" required placeholder="Explain why payment/waiver is rejected"></textarea>
            <button class="btn btn-outline-danger w-100"><i class="ri-close-line me-1"></i>Return to Officer / Reject</button>
          </form>
        @else
          <div class="alert alert-info mb-0">
            This application is not currently in the payments verification stage.
          </div>
        @endif

      </div>
    </div>
  </div>
</div>
<div class="mt-3">@include('staff.partials.application-timeline', ['application' => $application])</div>
@endsection

@if(session('download_receipt_url'))
<!-- Receipt Preview Modal -->
<div class="modal fade" id="receiptModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title">Payment Receipt</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body p-0" style="height: 80vh;">
        <iframe src="{{ session('download_receipt_url') }}" width="100%" height="100%" style="border: none;"></iframe>
      </div>
      <div class="modal-footer">
        <a href="{{ session('download_receipt_url') }}?download=1" class="btn btn-primary">Download PDF</a>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>
@endif

@push('scripts')
<script>
  document.addEventListener('DOMContentLoaded', function() {
    @if(session('download_receipt_url'))
      // Show the receipt modal automatically
      var myModal = new bootstrap.Modal(document.getElementById('receiptModal'));
      myModal.show();
    @endif
  });
</script>
@endpush
