@extends('layouts.portal')
@section('title', 'Appeal Details')
@section('content')
@php
  $authUser = auth()->user();
  $isOwner = $appeal->isOwnedBy($authUser);
  $ownerName = $appeal->handler?->name;
  $canManage = $isOwner
      || $authUser?->hasAnyRole(['super_admin','director'])
      || (!$appeal->handled_by && $authUser?->hasAnyRole(['public_info_compliance','super_admin','director']));
@endphp
<div class="zmc-dashboard-wrapper" style="font-family:'Inter', sans-serif;">

  <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
      <a href="{{ route('staff.appeals.index') }}" class="text-decoration-none text-muted mb-2 d-inline-block"><i class="ri-arrow-left-line me-1"></i>Back to Appeals</a>
      <h1 class="fw-bold m-0" style="color:#0f172a;">Appeal: {{ $appeal->reference() }}</h1>
      <div class="text-muted small">Submitted on {{ $appeal->created_at->format('d M Y, H:i') }}</div>
    </div>
    <div class="d-flex gap-2 align-items-center">
      <span class="badge bg-secondary fs-6">{{ strtoupper(str_replace('_', ' ', $appeal->status)) }}</span>
      @if($appeal->payment_status === 'paid')
        <span class="badge bg-success fs-6">PAID</span>
      @endif
      @if($canManage)
        <a href="{{ route('staff.appeals.pdf', $appeal) }}" class="btn btn-sm btn-outline-dark"><i class="ri-file-pdf-line me-1"></i>Download form (PDF)</a>
      @endif
    </div>
  </div>

  @if(session('success'))
    <div class="alert alert-success"><i class="ri-check-line me-2"></i>{{ session('success') }}</div>
  @endif
  @if(session('error'))
    <div class="alert alert-danger"><i class="ri-error-warning-line me-2"></i>{{ session('error') }}</div>
  @endif
  @if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
  @endif

  <div class="row g-4">
    <div class="col-lg-8">
      {{-- Applicant Info --}}
      <div class="zmc-card mb-4">
        <h2 class="fw-bold mb-3 border-bottom pb-2">Applicant Information</h2>
        <div class="row g-3">
          <div class="col-md-4"><div class="text-muted small">Full Name</div><div class="fw-bold">{{ $appeal->full_name }}</div></div>
          <div class="col-md-4"><div class="text-muted small">Email Address</div><div class="fw-bold">{{ $appeal->email }}</div></div>
          <div class="col-md-4"><div class="text-muted small">Phone Number</div><div class="fw-bold">{{ $appeal->phone ?? 'N/A' }}</div></div>
        </div>
      </div>

      {{-- Appeal Details --}}
      <div class="zmc-card mb-4">
        <h3 class="fw-bold mb-3 border-bottom pb-2">Appeal Details</h3>
        <div class="row g-3">
          <div class="col-md-6"><div class="text-muted small">Category</div><div class="fw-bold text-primary">{{ $appeal->category->name ?? 'Uncategorized' }}</div></div>
          <div class="col-12"><div class="text-muted small">Title/Subject</div><div class="fw-bold">{{ $appeal->subject }}</div></div>
          <div class="col-12">
            <div class="text-muted small mb-1">Appeal Description</div>
            <div class="p-3 bg-light rounded" style="white-space: pre-wrap;">{{ $appeal->message }}</div>
          </div>
          @if($appeal->attachment_path)
            <div class="col-12">
              <div class="text-muted small mb-1">Uploaded Document</div>
              <a href="{{ Storage::url($appeal->attachment_path) }}" target="_blank" class="btn btn-sm btn-outline-dark">
                <i class="ri-file-download-line me-1"></i> {{ $appeal->attachment_original_name ?? 'Download Attachment' }}
              </a>
            </div>
          @endif
        </div>
      </div>

      {{-- Communications --}}
      <div class="zmc-card mb-4">
        <h4 class="fw-bold mb-3 border-bottom pb-2">Communication History</h4>
        @if($appeal->communications->count() > 0)
          <div class="list-group list-group-flush">
            @foreach($appeal->communications as $comm)
              <div class="list-group-item px-0">
                <div class="d-flex justify-content-between">
                  <div class="fw-bold text-dark">{{ $comm->subject }}</div>
                  <div class="small text-muted">{{ $comm->sent_at?->format('d M Y, H:i') }}</div>
                </div>
                <div class="small text-muted mb-2">Sent by: {{ $comm->sender->name ?? 'System' }} | Status: <span class="badge bg-light text-dark">{{ $comm->delivery_status }}</span></div>
                <div class="p-2 bg-light rounded small" style="white-space: pre-wrap;">{{ $comm->body }}</div>
                @if(!empty($comm->attachments))
                  <div class="mt-2 d-flex flex-wrap gap-2">
                    @foreach($comm->attachments as $attachment)
                      <a href="{{ Storage::url($attachment['path'] ?? '') }}" target="_blank" class="btn btn-sm btn-outline-secondary">
                        <i class="ri-attachment-line me-1"></i>{{ $attachment['name'] ?? 'Attachment' }}
                      </a>
                    @endforeach
                  </div>
                @endif
                @if(!empty($comm->signature))
                  <div class="mt-2 small text-muted d-flex align-items-center gap-2">
                    <span>Signed by {{ $comm->signature['name'] ?? '' }}{{ !empty($comm->signature['designation']) ? ', '.$comm->signature['designation'] : '' }}</span>
                    @if(!empty($comm->signature['path']))
                      <img src="{{ Storage::url($comm->signature['path']) }}" alt="Signature" style="height:32px; max-width:140px; object-fit:contain;">
                    @endif
                  </div>
                @endif
              </div>
            @endforeach
          </div>
        @else
          <div class="text-muted text-center py-3">No communications sent yet.</div>
        @endif
      </div>
    </div>

    {{-- Officer Actions Sidebar --}}
    <div class="col-lg-4">
      {{-- Handling officer --}}
      <div class="zmc-card mb-4 border-top border-4 border-primary">
        <h5 class="fw-bold mb-3">Case Handler</h5>
        <div class="d-flex justify-content-between align-items-center mb-2">
          <span class="text-muted small">Handling officer</span>
          <span class="fw-bold">{{ $ownerName ?: 'Unclaimed' }}</span>
        </div>
        @if($appeal->claimed_at)
          <div class="small text-muted mb-3">Claimed {{ $appeal->claimed_at->diffForHumans() }}</div>
        @endif
        @if(!$canManage)
          <div class="alert alert-secondary mb-0 small"><i class="ri-lock-line me-1"></i>Only the handling officer can act on this appeal.</div>
        @endif
      </div>

      @if($canManage)
        <div class="zmc-card mb-4 border-top border-4 border-primary">
          <h5 class="fw-bold mb-3">Update Status</h5>
          <form method="POST" action="{{ route('staff.appeals.update_status', $appeal) }}">
            @csrf @method('PATCH')
            <select name="status" class="form-select form-select-sm zmc-input mb-2">
              <option value="open" {{ $appeal->status === 'open' ? 'selected' : '' }}>Submitted</option>
              <option value="in_progress" {{ $appeal->status === 'in_progress' ? 'selected' : '' }}>In Progress</option>
              <option value="under_review" {{ $appeal->status === 'under_review' ? 'selected' : '' }}>Under Review</option>
              <option value="awaiting_information" {{ $appeal->status === 'awaiting_information' ? 'selected' : '' }}>Awaiting Information</option>
              <option value="response_sent" {{ $appeal->status === 'response_sent' ? 'selected' : '' }}>Response Sent</option>
              <option value="closed" {{ $appeal->status === 'closed' ? 'selected' : '' }}>Closed</option>
            </select>
            <button class="btn btn-sm btn-dark w-100" type="submit">Update status</button>
          </form>
        </div>
      @endif

      {{-- Payments Info --}}
      <div class="zmc-card mb-4 border-top border-4 border-success">
        <h6 class="fw-bold mb-3">Payment Info</h6>
        <div class="small">
          <div class="d-flex justify-content-between mb-2"><span class="text-muted">Status:</span><span class="fw-bold">{{ strtoupper($appeal->payment_status ?? 'UNPAID') }}</span></div>
          <div class="d-flex justify-content-between mb-2"><span class="text-muted">Paynow Ref:</span><span class="fw-bold">{{ $appeal->payment_ref ?? 'N/A' }}</span></div>
          <div class="d-flex justify-content-between mb-2"><span class="text-muted">Amount:</span><span class="fw-bold">{{ $appeal->payment_currency ?? 'USD' }} {{ number_format((float) ($appeal->payment_amount ?? 0), 2) }}</span></div>
        </div>
        @if($appeal->appealPayments->isNotEmpty())
          <hr>
          <div class="small fw-bold mb-2">Transaction attempts</div>
          @foreach($appeal->appealPayments->sortByDesc('id') as $attempt)
            <div class="small d-flex justify-content-between gap-2 mb-1">
              <span>{{ $attempt->reference }} · {{ $attempt->currency }} {{ number_format((float) $attempt->amount, 2) }}</span>
              <span>{{ strtoupper($attempt->status) }}</span>
            </div>
          @endforeach
        @endif
      </div>

      @if($canManage)
        {{-- Internal Notes --}}
        <div class="zmc-card mb-4 border-top border-4 border-warning">
          <h6 class="fw-bold mb-3">Internal Notes</h6>
          <form method="POST" action="{{ route('staff.appeals.add_note', $appeal) }}">
            @csrf
            <textarea name="internal_notes" class="form-control zmc-input mb-2" rows="4" placeholder="Add private notes...">{{ $appeal->internal_notes }}</textarea>
            <button type="submit" class="btn btn-sm btn-dark w-100">Save Notes</button>
          </form>
        </div>

        {{-- Send Response --}}
        <div class="zmc-card border-top border-4 border-info">
          <h6 class="fw-bold mb-3">Send Response to Applicant</h6>
          <form method="POST" action="{{ route('staff.appeals.communicate', $appeal) }}" enctype="multipart/form-data">
            @csrf
            <div class="mb-2">
              <input type="text" name="subject" class="form-control form-control-sm zmc-input" placeholder="Subject" value="Response to your FOIA appeal: {{ $appeal->reference() }}" required>
            </div>
            <div class="mb-2">
              <textarea name="body" class="form-control zmc-input" rows="5" placeholder="Write the response to the applicant (optional if you attach a letter)"></textarea>
            </div>
            <div class="mb-2">
              <label class="form-label small mb-1">Response letter or supporting documents (optional)</label>
              <input type="file" name="attachments[]" multiple class="form-control form-control-sm zmc-input" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.xlsx,.csv">
            </div>

            @include('partials.signature_pad', ['uid' => 'appeal-'.$appeal->id, 'user' => $authUser])

            <div class="form-check mt-3">
              <input type="checkbox" name="finalise" value="1" class="form-check-input" id="appeal-finalise" checked>
              <label class="form-check-label small" for="appeal-finalise">Finalise appeal (marks it response sent)</label>
            </div>
            <button type="submit" class="btn btn-sm btn-info w-100 text-white mt-2"><i class="ri-mail-send-line me-1"></i>Send Response</button>
          </form>
        </div>
      @endif
    </div>
  </div>
</div>

@include('partials.signature_script')
@endsection
