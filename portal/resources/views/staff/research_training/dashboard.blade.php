@extends('layouts.portal')

@section('title', $page === 'register' ? 'Complaints Register' : 'Complaints Dashboard')

@section('content')
<div class="container-fluid py-4" style="font-family:Inter,sans-serif;background:#f8fafc;min-height:100vh;">
  @if(session('success'))<div class="alert alert-success border-0 shadow-sm">{{ session('success') }}</div>@endif
  @if(session('error'))<div class="alert alert-danger border-0 shadow-sm">{{ session('error') }}</div>@endif
  @if($errors->any())<div class="alert alert-danger border-0 shadow-sm"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

  <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
    <div>
      <h1 class="fw-bold mb-1">{{ $page === 'register' ? 'Complaints Register' : 'Complaints Dashboard' }}</h1>
      <p class="text-muted mb-0">{{ $page === 'register' ? 'Central register of complaints received, handled and resolved.' : 'Monitor and resolve complaints submitted through the ZMC website.' }}</p>
    </div>
    <div class="d-flex gap-2">
      <a href="{{ route('staff.research.export', request()->query()) }}" class="btn btn-success"><i class="ri-download-line me-1"></i>Export register</a>
      <a href="{{ route('staff.research.reports') }}" class="btn btn-outline-dark"><i class="ri-bar-chart-line me-1"></i>Reports</a>
    </div>
  </div>

  <div class="row g-3 mb-4">
    @foreach([['Total complaints',$stats['total'],'primary','ri-inbox-line'],['New',$stats['open'],'warning','ri-notification-3-line'],['In progress',$stats['in_progress'],'info','ri-loader-4-line'],['Resolved',$stats['resolved'],'success','ri-checkbox-circle-line'],['Overdue',$stats['overdue'],'danger','ri-alarm-warning-line']] as [$label,$value,$color,$icon])
      <div class="col-6 col-xl">
        <div class="card border-0 shadow-sm rounded-4 h-100">
          <div class="card-body d-flex align-items-center gap-3">
            <div class="rounded-3 bg-{{ $color }} bg-opacity-10 text-{{ $color }} p-3"><i class="{{ $icon }} fs-4"></i></div>
            <div>
              <div class="small text-muted text-uppercase">{{ $label }}</div>
              <div class="h3 mb-0 fw-bold">{{ number_format($value) }}</div>
            </div>
          </div>
        </div>
      </div>
    @endforeach
  </div>

  <div class="card border-0 shadow-sm rounded-4 mb-3">
    <div class="card-body">
      <form method="GET" class="row g-2 align-items-end">
        <div class="col-12 col-lg-4"><label class="form-label small text-muted">Search register</label><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Reference, name, email or subject"></div>
        <div class="col-6 col-lg-2"><label class="form-label small text-muted">Status</label><select name="status" class="form-select"><option value="">All statuses</option>@foreach(['open'=>'New','in_progress'=>'In progress','resolved'=>'Resolved','closed'=>'Closed'] as $key=>$label)<option value="{{ $key }}" @selected(request('status')===$key)>{{ $label }}</option>@endforeach</select></div>
        <div class="col-6 col-lg-2"><label class="form-label small text-muted">Priority</label><select name="priority" class="form-select"><option value="">All priorities</option>@foreach(['low','normal','high','urgent'] as $priority)<option value="{{ $priority }}" @selected(request('priority')===$priority)>{{ ucfirst($priority) }}</option>@endforeach</select></div>
        <div class="col-12 col-lg-2"><button class="btn btn-dark w-100"><i class="ri-filter-line me-1"></i>Filter</button></div>
        <div class="col-12 col-lg-2"><a href="{{ route('staff.research.'.($page === 'register' ? 'register' : 'dashboard')) }}" class="btn btn-light border w-100">Reset</a></div>
      </form>
    </div>
  </div>

  <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr><th class="px-4">Complaint</th><th>Received</th><th>Status</th><th>Priority</th><th>Handling officer</th><th>Due</th><th class="text-end px-4">Action</th></tr>
        </thead>
        <tbody>
          @forelse($complaints as $complaint)
            @php
              $priority = $complaint->priority ?: 'normal';
            @endphp
            <tr>
              <td class="px-4">
                <div class="fw-semibold">{{ $complaint->subject ?: 'Public complaint' }}</div>
                <div class="small text-muted">{{ $complaint->reference() }} · {{ $complaint->full_name }} · {{ $complaint->email }}</div>
                <div class="small text-muted text-truncate" style="max-width:360px;">{{ $complaint->message }}</div>
              </td>
              <td class="small text-muted">{{ $complaint->created_at?->format('d M Y') }}<br>{{ $complaint->created_at?->diffForHumans() }}</td>
              <td><span class="badge bg-{{ $complaint->status === 'open' ? 'warning text-dark' : ($complaint->status === 'in_progress' ? 'primary' : ($complaint->status === 'resolved' ? 'success' : 'secondary')) }}">{{ ucfirst(str_replace('_',' ',$complaint->status)) }}</span></td>
              <td><span class="badge bg-{{ ['urgent'=>'danger','high'=>'warning','normal'=>'info','low'=>'secondary'][$priority] ?? 'info' }}{{ $priority === 'normal' ? ' text-dark' : '' }}">{{ ucfirst($priority) }}</span></td>
              <td class="small">{{ $complaint->handler?->name ?: 'Unclaimed' }}</td>
              <td class="small {{ $complaint->response_due_at && $complaint->response_due_at->isPast() && !in_array($complaint->status,['resolved','closed']) ? 'text-danger fw-bold' : '' }}">{{ $complaint->response_due_at?->format('d M Y') ?: 'Not set' }}</td>
              <td class="text-end px-4"><button class="btn btn-sm btn-dark" data-bs-toggle="modal" data-bs-target="#complaint-{{ $complaint->id }}"><i class="ri-eye-line me-1"></i>View</button></td>
            </tr>
          @empty
            <tr><td colspan="7" class="text-center text-muted py-5">No complaints match these filters.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    <div class="p-3">{{ $complaints->links() }}</div>
  </div>
</div>

@foreach($complaints as $complaint)
  @php
    $authUser = auth()->user();
    $isOwner = $complaint->isOwnedBy($authUser);
    $ownerName = $complaint->handler?->name;
    $canManage = $isOwner
        || $authUser?->hasAnyRole(['super_admin','director'])
        || (!$complaint->handled_by && $authUser?->hasAnyRole(['complaints_officer','research_training','super_admin','director']));
    $canClaim = !$complaint->handled_by && $authUser?->hasAnyRole(['complaints_officer','research_training']);
  @endphp
  <div class="modal fade" id="complaint-{{ $complaint->id }}" tabindex="-1" data-claim-url="{{ $canClaim ? route('staff.research.claim', $complaint) : '' }}">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
      <div class="modal-content rounded-4 border-0 shadow">
        <div class="modal-header">
          <div>
            <div class="small text-muted">{{ $complaint->reference() }}</div>
            <h2 class="modal-title fw-bold">{{ $complaint->subject ?: 'Public complaint' }}</h2>
            <div class="small text-muted">{{ $complaint->full_name }} · {{ $complaint->email }}</div>
            <div class="small mt-1">Handling officer: <span class="fw-semibold" data-owner-name>{{ $ownerName ?: 'Unclaimed' }}</span></div>
          </div>
          <button class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="bg-light rounded-3 p-3 mb-3" style="white-space:pre-wrap;">{{ $complaint->message }}</div>

          <div class="d-flex flex-wrap gap-2 mb-3">
            @if($complaint->attachment_path)
              <a target="_blank" href="{{ route('staff.research.download', $complaint) }}" class="btn btn-outline-primary btn-sm"><i class="ri-attachment-line me-1"></i>{{ $complaint->attachment_original_name ?: 'View attachment' }}</a>
            @endif
            @if($canManage)
              <a href="{{ route('staff.research.pdf', $complaint) }}" class="btn btn-outline-dark btn-sm"><i class="ri-file-pdf-line me-1"></i>Download form (PDF)</a>
            @endif
          </div>

          <div class="alert alert-warning d-none" data-claim-notice></div>

          @if(!$canManage)
            <div class="alert alert-secondary mb-0">
              <i class="ri-lock-line me-1"></i>This complaint is being handled by <strong>{{ $ownerName ?: 'another officer' }}</strong>. Only the handling officer can respond.
            </div>
          @else
            <form method="POST" action="{{ route('staff.research.update', $complaint) }}" class="border-top pt-3 mb-4">
              @csrf @method('PATCH')
              <h3 class="h6 fw-bold">Case details</h3>
              <div class="row g-3">
                <div class="col-md-4">
                  <label class="form-label small">Status</label>
                  <select name="status" class="form-select">@foreach(['open'=>'New','in_progress'=>'In progress','resolved'=>'Resolved','closed'=>'Closed'] as $key=>$label)<option value="{{ $key }}" @selected($complaint->status === $key)>{{ $label }}</option>@endforeach</select>
                </div>
                <div class="col-md-4">
                  <label class="form-label small">Priority</label>
                  <select name="priority" class="form-select">@foreach(['low','normal','high','urgent'] as $priority)<option value="{{ $priority }}" @selected(($complaint->priority ?: 'normal') === $priority)>{{ ucfirst($priority) }}</option>@endforeach</select>
                </div>
                <div class="col-md-4">
                  <label class="form-label small">Response due</label>
                  <input type="date" name="response_due_at" class="form-control" value="{{ $complaint->response_due_at?->format('Y-m-d') }}">
                </div>
              </div>
              <button class="btn btn-dark mt-3">Save case</button>
            </form>

            <form method="POST" action="{{ route('staff.research.reply', $complaint) }}" enctype="multipart/form-data" class="border-top pt-3">
              @csrf
              <h3 class="h6 fw-bold">Send response to the complainant</h3>
              <input name="subject" class="form-control mb-2" required value="Regarding your ZMC complaint">
              <textarea name="body" rows="4" class="form-control mb-2" placeholder="Write the response to the complainant (optional if you attach a letter)"></textarea>

              <label class="form-label small">Response letter or supporting documents (optional, multiple files allowed)</label>
              <input type="file" name="attachments[]" multiple class="form-control mb-2" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.xlsx,.csv">

              @include('partials.signature_pad', ['uid' => 'complaint-'.$complaint->id, 'user' => $authUser])

              <div class="form-check mt-3">
                <input type="checkbox" name="finalise" value="1" class="form-check-input" id="finalise-{{ $complaint->id }}" checked>
                <label class="form-check-label small" for="finalise-{{ $complaint->id }}">Finalise case (marks the complaint resolved)</label>
              </div>
              <div class="form-check mb-3">
                <input type="checkbox" name="require_supporting_document" value="1" class="form-check-input" id="require-doc-{{ $complaint->id }}">
                <label class="form-check-label small" for="require-doc-{{ $complaint->id }}">Require a supporting document before sending</label>
              </div>
              <button class="btn btn-primary"><i class="ri-mail-send-line me-1"></i>Send response</button>
            </form>
          @endif
        </div>
      </div>
    </div>
  </div>
@endforeach

@include('partials.signature_script')
<script>
document.addEventListener('shown.bs.modal', function (event) {
  var modal = event.target;
  var url = modal.dataset ? modal.dataset.claimUrl : null;
  if (!url || modal.dataset.claimDone) return;
  modal.dataset.claimDone = '1';
  var token = document.querySelector('meta[name="csrf-token"]');
  fetch(url, {
    method: 'POST',
    headers: { 'X-CSRF-TOKEN': token ? token.content : '', 'Accept': 'application/json' }
  }).then(function (res) { return res.json(); }).then(function (data) {
    var owner = modal.querySelector('[data-owner-name]');
    if (owner) owner.textContent = data.owner || 'Unclaimed';
    if (!data.success) {
      var notice = modal.querySelector('[data-claim-notice]');
      if (notice) { notice.textContent = data.message; notice.classList.remove('d-none'); }
    }
  }).catch(function () {});
});
</script>
@endsection
