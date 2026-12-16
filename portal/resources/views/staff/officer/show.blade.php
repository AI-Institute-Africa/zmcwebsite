@extends('layouts.portal')
@section('title', 'Application Details')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
  <a href="{{ url()->previous() }}" class="btn btn-sm btn-outline-dark">
    <i class="ri-arrow-left-line me-1"></i> Back
  </a>
  <div>
    @php
      $name = ($application->application_type === 'registration') 
        ? ($application->form_data['org_name'] ?? $application->form_data['organization_name'] ?? $application->applicant?->name)
        : (($application->form_data['first_name'] ?? '') . ' ' . ($application->form_data['surname'] ?? '') ?: $application->applicant?->name);
    @endphp
    <h1 class="fw-bold mb-0">{{ $application->reference }}</h1>
    <div class="fw-bold text-dark my-1" style="font-size: var(--font-size-lg);"><i class="ri-user-line me-1"></i> {{ $name }}</div>
    <div class="text-muted small text-uppercase">
      {{ str_replace('_', ' ', $application->application_type) }} • {{ $application->request_type }} • {{ $application->journalist_scope ?? $application->residency_type ?? 'local' }}
    </div>
  </div>
  <div class="d-flex align-items-center gap-2">
    <form action="{{ route('staff.officer.applications.unlock', $application) }}" method="POST" class="d-inline">
       @csrf
       <button class="btn btn-sm btn-outline-warning">
         <i class="ri-lock-unlock-line me-1"></i> Release & Back
       </button>
    </form>
    @if($application->documents->isNotEmpty())
      <a href="{{ route('staff.officer.applications.zip-download', $application) }}" class="btn btn-sm btn-outline-primary">
        <i class="ri-file-zip-line me-1"></i> Download uploads
      </a>
    @endif
    <a href="{{ route('staff.officer.dashboard') }}" class="btn btn-secondary d-none d-md-inline">Dashboard</a>
  </div>
</div>

@if(session('success'))
  <div class="alert alert-success">{{ session('success') }}</div>
@endif

@if(session('error'))
  <div class="alert alert-danger">{{ session('error') }}</div>
@endif

@if($errors->any())
  <div class="alert alert-danger">
    <ul class="mb-0">
      @foreach($errors->all() as $error)
        <li>{{ $error }}</li>
      @endforeach
    </ul>
  </div>
@endif

<div class="row g-3">
  <div class="col-md-7">
    @include('staff.partials.application_details_card', ['application' => $application])
    @include('staff.partials.custom_fields_display', ['application' => $application])

    @include('staff.partials.documents_attachments_card', ['application' => $application])

    @include('staff.partials.application_comments', ['application' => $application])

    <div class="card border-0 shadow-sm mb-4">
      <div class="card-header bg-white fw-bold d-flex justify-content-between align-items-center">
        <span><i class="ri-money-dollar-circle-line me-1"></i> Payment History</span>
        <span class="badge bg-light text-dark border">{{ $userPayments->count() }} found</span>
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
                      default => 'info'
                    };
                  @endphp
                  <tr>
                    <td class="ps-3 fw-bold">{{ $p->reference }}</td>
                    <td>{{ number_format($p->amount, 2) }} {{ $p->currency }}</td>
                    <td class="text-capitalize">{{ $p->method }}</td>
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

    @php
      $lastVerified = $application->paymentSubmissions->whereNotNull('verified_by')->sortByDesc('verified_at')->first();
      $lastPaid = $application->payments->where('status', 'paid')->sortByDesc('confirmed_at')->first();
      $handler = \App\Support\ApplicationHandler::person($application);
      $people = [
        'Currently handled by' => $handler['name'],
        'Workflow stage' => $handler['summary'],
        'Assigned officer' => $application->assignedOfficer?->name ?: 'Unassigned',
        'Accounts verifier' => $lastVerified?->verifier?->name ?: 'Not verified yet',
        'Marked paid by' => $lastPaid?->recorder?->name ?: 'Not marked paid',
        'ID processed by' => $application->printedBy?->name ?: 'Not processed',
        'ID issued by' => $application->issuedBy?->name ?: 'Not issued',
      ];
    @endphp
    <div class="card border-0 shadow-sm mb-4">
      <div class="card-header bg-white fw-bold"><i class="ri-team-line me-1"></i> People on this file</div>
      <div class="card-body small">
        @foreach($people as $label => $value)
          <div class="d-flex justify-content-between py-1 border-bottom">
            <span class="text-muted">{{ $label }}</span>
            <span class="fw-semibold text-end">{{ $value ?: 'Not recorded' }}</span>
          </div>
        @endforeach
        @if($lastPaid?->confirmed_at)
          <div class="text-muted mt-2">Payment confirmed {{ $lastPaid->confirmed_at->format('d M Y H:i') }}</div>
        @endif
      </div>
    </div>
  </div>

  <div class="col-md-5">
    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white fw-bold">
        <i class="ri-settings-3-line me-1"></i> Actions
      </div>
      <div class="card-body">

        @php
          $actionableStatuses = [
            'submitted', 'submitted_with_app_fee', 'officer_review',
            'needs_correction', 'returned_from_payments', 'returned_from_registrar',
            'returned_to_officer', 'registrar_fix_request',
          ];
          $isRegistrarReturn = in_array($application->status, [
              \App\Models\Application::REGISTRAR_FIX_REQUEST,
              \App\Models\Application::RETURNED_TO_OFFICER
          ]);
        @endphp

        {{-- Banner for Registrar-returned applications --}}
        @if($isRegistrarReturn)
          <div class="alert alert-warning border-warning d-flex gap-2 mb-3" style="background:rgba(234,179,8,.08);">
            <i class="ri-arrow-go-back-line fs-5 mt-1 text-warning"></i>
            <div>
              <div class="fw-bold text-warning">Returned by Registrar</div>
              <div class="small text-muted">The Registrar has returned this application. You may return it to the applicant for corrections, or approve and re-forward to the Registrar.</div>
            </div>
          </div>
        @endif

        @if(in_array($application->status, $actionableStatuses))
          @php
            $isRegistration = ($application->application_type ?? '') === 'registration';
            $cats = $isRegistration ? \App\Models\Application::massMediaCategories() : \App\Models\Application::accreditationCategories();
            $label = $isRegistration ? 'Mass Media Category' : 'Accreditation Category';
            $approveLabel = $isRegistration ? 'Verify & Send to Registrar' : 'Approve & Send to Registrar';
          @endphp

          <form method="POST" action="{{ route('staff.officer.applications.approve', $application) }}" class="mb-3">
            @csrf
            <label class="form-label fw-semibold">{{ $label }} (required)</label>
            <select class="form-select mb-2" name="category_code" required>
              <option value="">-- Select category --</option>
              @foreach($cats as $code => $name)
                <option value="{{ $code }}" @selected(($isRegistration ? $application->media_house_category_code : $application->accreditation_category_code) === $code)>{{ $code }} - {{ $name }}</option>
              @endforeach
            </select>

            <label class="form-label fw-semibold">Approve notes (optional)</label>
            <textarea class="form-control mb-2" name="decision_notes" rows="3"></textarea>
            <button class="btn btn-success w-100">{{ $approveLabel }}</button>
          </form>

          <form method="POST" action="{{ route('staff.officer.applications.requestCorrection', $application) }}" class="mb-3">
            @csrf
            <label class="form-label fw-semibold">Return to applicant — reason (required)</label>
            <textarea class="form-control mb-2" name="notes" rows="3" required></textarea>
            @if(($application->application_type ?? '') === 'accreditation')
              <details class="mb-2 border rounded p-2 bg-light">
                <summary class="fw-semibold" style="cursor:pointer">Highlight what needs correcting <span class="text-muted fw-normal">(optional, recommended)</span></summary>
                <div class="small text-muted mt-1 mb-2">Ticked items are marked in red on the applicant's form so they know exactly what to fix.</div>
                @foreach(\App\Support\CorrectionFields::groups() as $groupLabel => $groupFields)
                  <div class="fw-semibold small mt-2">{{ $groupLabel }}</div>
                  <div class="row row-cols-1 row-cols-sm-2 g-0">
                    @foreach($groupFields as $fieldName => $fieldLabel)
                      <div class="col">
                        <label class="form-check small mb-0 d-flex align-items-start gap-2">
                          <input class="form-check-input mt-1" type="checkbox" name="correction_fields[]" value="{{ $fieldName }}">
                          <span>{{ $fieldLabel }}</span>
                        </label>
                      </div>
                    @endforeach
                  </div>
                @endforeach
              </details>
            @endif
            <button class="btn btn-warning w-100">Return to Applicant</button>
          </form>

          @if(!$isRegistrarReturn)
          <button type="button" class="btn btn-outline-warning w-100 mb-3" data-bs-toggle="modal" data-bs-target="#forwardNoApprovalModal">
            <i class="ri-arrow-right-line me-1"></i> Forward to Registrar for Review
          </button>
          @endif
        @else
          <div class="alert alert-light border">No actions available for this status.</div>
        @endif

        <hr>

        <form method="POST" action="{{ route('staff.officer.applications.message', $application) }}">
          @csrf
          <label class="form-label fw-semibold">Message applicant</label>
          <textarea class="form-control mb-2" name="message" rows="3" required></textarea>
          <button class="btn btn-primary w-100">Send Message</button>
        </form>

      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="forwardNoApprovalModal" tabindex="-1" aria-labelledby="forwardNoApprovalModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content" style="background: #000000; color: #facc15; border: 2px solid #facc15;">
      <div class="modal-header" style="border-bottom: 1px solid #facc15;">
        <h2 class="modal-title" id="forwardNoApprovalModalLabel">
          <i class="ri-alert-line me-2"></i>Forward to Registrar for Review
        </h2>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form method="POST" action="{{ route('staff.officer.applications.forward-no-approval', $application) }}">
        @csrf
        <div class="modal-body">
          <div class="alert" style="background: rgba(250, 204, 21, 0.1); border: 1px solid #facc15; color: #facc15;">
            <i class="ri-information-line me-2"></i>
            <strong>Review Request:</strong> This action forwards the application to the Registrar for a final decision. Use this for waiver submissions or other circumstances that require higher-level review before payment verification.
          </div>

          <div class="mb-3">
            <label class="form-label fw-semibold">Reason Type <span class="text-danger">*</span></label>
            <select class="form-select" id="reasonType" style="background: #1a1a1a; color: #facc15; border: 1px solid #facc15;">
              <option value="">-- Select reason type --</option>
              <option value="Waiver submitted">Waiver Submitted</option>
              <option value="Special payment arrangement">Special Payment Arrangement</option>
              <option value="Requires Registrar review">Requires Registrar Review</option>
              <option value="Complicated payment method">Complicated Payment Method</option>
              <option value="Other">Other (specify below)</option>
            </select>
          </div>

          <div class="mb-3">
            <label class="form-label fw-semibold">Detailed Reason <span class="text-danger">*</span></label>
            <textarea class="form-control" name="reason" rows="4" required 
                      style="background: #1a1a1a; color: #facc15; border: 1px solid #facc15;"
                      placeholder="Provide detailed explanation for forwarding without approval..."></textarea>
            <small class="form-text" style="color: #facc15; opacity: 0.7;">
              This reason will be visible to the Registrar and included in the audit trail.
            </small>
          </div>
        </div>
        <div class="modal-footer" style="border-top: 1px solid #facc15;">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal" style="border-color: #facc15; color: #facc15;">
            Cancel
          </button>
          <button type="submit" class="btn" style="background: #facc15; color: #000000; font-weight: 600;">
            <i class="ri-arrow-right-line me-1"></i> Forward to Registrar
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
document.getElementById('reasonType')?.addEventListener('change', function() {
  const reasonTextarea = document.querySelector('textarea[name="reason"]');
  if (this.value && this.value !== 'Other' && reasonTextarea) {
    const currentText = reasonTextarea.value.trim();
    if (!currentText || currentText === reasonTextarea.placeholder) {
      reasonTextarea.value = this.value + ': ';
      reasonTextarea.focus();
    }
  }
});
</script>

<div class="mt-3">@include('staff.partials.application-timeline', ['application' => $application])</div>
@endsection
