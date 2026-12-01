@extends('layouts.portal')

@section('title', 'Staff Management - Media House Portal')

@section('content')
<div class="zmc-dashboard-wrapper" style="font-family:'Roboto', sans-serif; color:#334155;">

  <div class="d-flex justify-content-between align-items-center mb-4">
    <div>
      <h1 class="fw-bold m-0" style="font-size:22px; color:#1e293b;">Staff Management</h1>
      <div class="text-muted mt-1" style="font-size:13px;">
        <i class="ri-information-line me-1"></i>
        Link media practitioners to your organisation.
      </div>
    </div>
    <button type="button" class="btn btn-dark btn-sm px-3" data-bs-toggle="modal" data-bs-target="#linkStaffModal">
      <i class="ri-user-add-line me-1"></i> Link Media Practitioner
    </button>
  </div>

  @if(session('success'))
    <div class="alert alert-success border-0 shadow-sm mb-4">
      {{ session('success') }}
    </div>
  @endif

  @if(session('error'))
    <div class="alert alert-danger border-0 shadow-sm mb-4">
      {{ session('error') }}
    </div>
  @endif

  <div class="zmc-card p-0 shadow-sm border-0">
    <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
      <h2 class="fw-bold m-0"><i class="ri-group-line me-2" style="color:var(--zmc-accent)"></i>Linked Staff</h2>
    </div>

    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0 zmc-mini-table">
        <thead>
          <tr>
            <th><i class="ri-user-line me-1"></i> Name</th>
            <th><i class="ri-mail-line me-1"></i> Email</th>
            <th><i class="ri-briefcase-line me-1"></i> Role</th>
            <th><i class="ri-id-card-line me-1"></i> Accreditation</th>
            <th><i class="ri-calendar-line me-1"></i> Date Linked</th>
            <th class="text-end">Action</th>
          </tr>
        </thead>
        <tbody>
          @forelse($staff as $member)
            <tr>
              <td class="fw-bold text-dark">
                {{ $member->journalist->name }}
                @if($member->status === 'pending')
                  <span class="badge text-bg-warning ms-1" title="Waiting for the practitioner to accept">Awaiting consent</span>
                @endif
              </td>
              <td>{{ $member->journalist->email }}</td>
              <td>{{ $member->role ?? '—' }}</td>
              <td class="small">
                @php $rec = $records[$member->journalist_user_id] ?? null; @endphp
                @if($rec)
                  <span class="badge text-bg-{{ $rec->status === 'active' ? 'success' : 'secondary' }}">{{ ucfirst($rec->status) }}</span>
                  <div class="text-muted">{{ $rec->accreditation_number }}@if($rec->expires_at) &middot; exp {{ $rec->expires_at->format('M Y') }}@endif</div>
                @else
                  <span class="text-muted">Not accredited</span>
                @endif
              </td>
              <td class="small text-muted">{{ $member->created_at->format('d M Y H:i') }}</td>
              <td class="text-end text-nowrap">
                @if($member->status === 'active')
                  @if($rec)
                    <a href="{{ route('mediahouse.staff.digital-id', $member) }}" class="btn btn-sm btn-outline-dark zmc-icon-btn" title="View Digital ID">
                      <i class="ri-id-card-line"></i>
                    </a>
                    <form action="{{ route('mediahouse.staff.renewals.start', $member) }}" method="POST" class="d-inline">
                      @csrf
                      <button type="submit" class="btn btn-sm btn-outline-success zmc-icon-btn" title="Renew &amp; pay for this practitioner">
                        <i class="ri-refresh-line"></i>
                      </button>
                    </form>
                  @endif
                @endif
                @if($member->status === 'active')
                <button type="button" class="btn btn-sm btn-outline-warning zmc-icon-btn" title="Report that this person has left"
                        data-bs-toggle="modal" data-bs-target="#leftStaffModal"
                        data-action="{{ route('mediahouse.staff.left', $member) }}" data-name="{{ $member->journalist->name }}">
                  <i class="ri-logout-box-r-line"></i>
                </button>
                @endif
                <form action="{{ route('mediahouse.staff.unlink', $member) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to unlink this media practitioner?')">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="btn btn-sm btn-outline-danger zmc-icon-btn" title="Unlink">
                    <i class="ri-link-unlink"></i>
                  </button>
                </form>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="6" class="text-center py-5 text-muted">No linked staff found.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  @if(isset($payments) && $payments->count())
    <div class="zmc-card p-0 shadow-sm border-0 mt-4">
      <div class="p-3 border-bottom"><h2 class="fw-bold m-0"><i class="ri-bank-card-line me-2"></i>Payments for staff</h2></div>
      <div class="table-responsive">
        <table class="table align-middle mb-0 zmc-mini-table">
          <thead><tr><th>Date</th><th>Practitioner</th><th>Reference</th><th>Amount</th><th>Status</th></tr></thead>
          <tbody>
            @foreach($payments as $p)
              <tr>
                <td class="small text-muted">{{ $p->created_at->format('d M Y H:i') }}</td>
                <td>{{ data_get($p->application?->form_data, 'first_name') }} {{ data_get($p->application?->form_data, 'surname') }}</td>
                <td class="small">{{ $p->receipt_number ?? $p->reference }}</td>
                <td>{{ $p->currency }} {{ number_format((float) $p->amount, 2) }}</td>
                <td><span class="badge text-bg-{{ $p->status === 'paid' ? 'success' : 'secondary' }}">{{ ucfirst($p->status) }}</span></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  @endif

  @if(isset($formerStaff) && $formerStaff->count())
    <div class="zmc-card p-0 shadow-sm border-0 mt-4">
      <div class="p-3 border-bottom"><h2 class="fw-bold m-0"><i class="ri-user-unfollow-line me-2"></i>Former Staff</h2></div>
      <div class="table-responsive">
        <table class="table align-middle mb-0 zmc-mini-table">
          <thead><tr><th>Name</th><th>Left on</th><th>Reason</th><th>Reported</th></tr></thead>
          <tbody>
            @foreach($formerStaff as $f)
              <tr>
                <td class="fw-bold text-dark">{{ $f->journalist->name }}</td>
                <td>{{ optional($f->left_on)->format('d M Y') ?? '—' }}</td>
                <td>{{ ucfirst(str_replace('_', ' ', (string) $f->left_reason)) }}</td>
                <td class="small text-muted">{{ optional($f->left_reported_at)->format('d M Y') }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  @endif

</div>

{{-- Staff Left Modal --}}
<div class="modal fade zmc-modal-pop" id="leftStaffModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form id="leftStaffForm" method="POST" action="#">
        @csrf
        <div class="modal-header zmc-modal-header">
          <div>
            <div class="zmc-modal-title"><i class="ri-logout-box-r-line me-2"></i>Report staff departure</div>
            <div class="zmc-modal-sub">ZMC and <strong id="leftStaffName">the practitioner</strong> will be notified.</div>
          </div>
          <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body p-4">
          <div class="mb-3">
            <label class="form-label fw-bold small text-muted" for="left_on">Last day with your organisation</label>
            <input type="date" id="left_on" name="left_on" class="form-control zmc-input" max="{{ now()->toDateString() }}" required>
          </div>
          <div class="mb-3">
            <label class="form-label fw-bold small text-muted" for="left_reason">Reason</label>
            <select id="left_reason" name="left_reason" class="form-control zmc-input" required>
              @foreach($leftReasons as $r)
                <option value="{{ $r }}">{{ ucfirst(str_replace('_', ' ', $r)) }}</option>
              @endforeach
            </select>
          </div>
          <div class="mb-0">
            <label class="form-label fw-bold small text-muted" for="left_note">Note (optional)</label>
            <textarea id="left_note" name="left_note" class="form-control zmc-input" rows="2" maxlength="1000"></textarea>
          </div>
        </div>
        <div class="modal-footer zmc-modal-footer">
          <button type="button" class="btn btn-light fw-bold px-4" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-dark fw-bold px-4">Confirm departure</button>
        </div>
      </form>
    </div>
  </div>
</div>
<script>
  document.getElementById('leftStaffModal')?.addEventListener('show.bs.modal', function (e) {
    var b = e.relatedTarget; if (!b) return;
    document.getElementById('leftStaffForm').action = b.getAttribute('data-action');
    document.getElementById('leftStaffName').textContent = b.getAttribute('data-name');
  });
</script>

{{-- Link Staff Modal --}}
<div class="modal fade zmc-modal-pop" id="linkStaffModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form action="{{ route('mediahouse.staff.link') }}" method="POST">
        @csrf
        <div class="modal-header zmc-modal-header">
          <div>
            <div class="zmc-modal-title">
              <i class="ri-user-add-line me-2" style="color:var(--zmc-accent-dark)"></i>
              Link Media Practitioner
            </div>
            <div class="zmc-modal-sub">Add a media practitioner to your organisation by email.</div>
          </div>
          <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>

        <div class="modal-body p-4">
          <div class="mb-3">
            <label class="form-label fw-bold small text-muted">Media Practitioner Email Address</label>
            <input type="email" name="email" class="form-control zmc-input" placeholder="e.g. practitioner@example.com" required>
            <div class="form-text mt-1" style="font-size:11px;">The media practitioner must already have an account on the ZMC Portal.</div>
          </div>

          <div class="mb-0">
            <label class="form-label fw-bold small text-muted">Role (Optional)</label>
            <input type="text" name="role" class="form-control zmc-input" placeholder="e.g. Senior Reporter, Sub-Editor">
          </div>
        </div>

        <div class="modal-footer zmc-modal-footer">
          <button type="button" class="btn btn-light fw-bold px-4" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-dark fw-bold px-4">Link Staff</button>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection
