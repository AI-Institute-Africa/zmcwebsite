@extends('layouts.portal')
@section('title', 'Production')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <h1 class="fw-bold mb-1">{{ $application->reference }}</h1>
    <div class="text-muted">{{ strtoupper($application->application_type) }} • {{ str_replace('_',' ', $application->status) }}</div>
  </div>
  <div class="d-flex align-items-center gap-2">
    <form action="{{ route('staff.production.unlock', $application) }}" method="POST" class="d-inline">
       @csrf
       <button class="btn btn-sm btn-outline-warning">
         <i class="ri-lock-unlock-line me-1"></i> Release & Back
       </button>
    </form>
    <a href="{{ route('staff.production.dashboard') }}" class="btn btn-secondary">Back</a>
  </div>
</div>

@if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
@if($errors->any())
  <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

@php
  $cardTemplates = $approvedCardTemplates ?? collect();
  $certificateTemplates = $approvedCertificateTemplates ?? collect();
@endphp

<div class="row g-3">
  <div class="col-lg-7">
    @include('staff.partials.application_details_card', ['application' => $application])
    @include('staff.partials.custom_fields_display', ['application' => $application])

    @include('staff.partials.documents_attachments_card', ['application' => $application])

    @include('staff.partials.application_comments', ['application' => $application])
  </div>

  <div class="col-lg-5">
    <div class="card">
      <div class="card-header fw-bold">Production Actions</div>
      <div class="card-body">
        <div class="text-muted small mb-3">
          Generate the accreditation card (media practitioners) or certificate (mass media). QR codes are added for verification.
        </div>

        @if($application->status === \App\Models\Application::PRODUCTION_QUEUE)
        <div class="alert alert-info">
          Review the application and documents. If everything is correct, approve it for generation.
        </div>
        <form method="POST" action="{{ route('staff.production.applications.approve', $application) }}" class="mb-3">
          @csrf
          <button class="btn btn-primary w-100"><i class="ri-check-double-line me-1"></i>Approve Application for Generation</button>
        </form>
        @else
          @if($application->application_type === 'accreditation')
          <form method="POST" action="{{ route('staff.production.applications.generate_card', $application) }}" class="mb-3">
            @csrf
            <label class="form-label fw-semibold">Design Studio template</label>
            <select name="template_id" class="form-select mb-2">
              <option value="">Use latest approved template</option>
              @foreach($cardTemplates as $template)
                <option value="{{ $template->id }}">{{ $template->name }}</option>
              @endforeach
            </select>
            <label class="form-label fw-semibold">Media practitioner type code</label>
            <input class="form-control mb-2" name="journalist_type_code" placeholder="e.g. JV" value="{{ old('journalist_type_code','JV') }}" required>
            <button class="btn btn-success w-100"><i class="ri-id-card-line me-1"></i>Generate Accreditation Card (PDF)</button>
          </form>
          @else
          <form method="POST" action="{{ route('staff.production.applications.generate_certificate', $application) }}" class="mb-3">
            @csrf
            <label class="form-label fw-semibold">Design Studio template</label>
            <select name="template_id" class="form-select mb-2">
              <option value="">Use latest approved template</option>
              @foreach($certificateTemplates as $template)
                <option value="{{ $template->id }}">{{ $template->name }}</option>
              @endforeach
            </select>
            <button class="btn btn-success w-100"><i class="ri-award-line me-1"></i>Generate Certificate (PDF)</button>
          </form>
          <a href="{{ route('staff.production.applications.certificate.preview', $application) }}" class="btn btn-outline-success w-100 mb-2">
            <i class="ri-file-edit-line me-1"></i>Preview / edit / re-download certificate
          </a>
          <a href="{{ route('staff.production.applications.certificate.download', $application) }}" class="btn btn-outline-dark w-100 mb-2">
            <i class="ri-download-2-line me-1"></i>Download certificate (PDF)
          </a>
          @endif

          @if($application->status === \App\Models\Application::ISSUED)
            <button class="btn btn-secondary w-100" disabled><i class="ri-checkbox-circle-line me-1"></i>Completed / Issued</button>
          @elseif($application->status === \App\Models\Application::PRINTED)
            <form method="POST" action="{{ route('staff.production.applications.issue', $application) }}">
              @csrf
              <button class="btn btn-outline-success w-100"><i class="ri-checkbox-circle-line me-1"></i>Mark as Done / Issued</button>
            </form>
          @else
            <button class="btn btn-secondary w-100" disabled><i class="ri-printer-line me-1"></i>Available after printing</button>
          @endif
        @endif

      </div>
    </div>
  </div>
</div>
<div class="mt-3">@include('staff.partials.application-timeline', ['application' => $application])</div>
@endsection
