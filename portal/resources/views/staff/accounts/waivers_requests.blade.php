@extends('layouts.portal')
@section('title', 'Waiver Requests')

@section('content')
<div class="zmc-dashboard-wrapper" style="font-family: var(--font-primary); color: var(--zmc-text-dark);">
  <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-4">
    <div>
      <h1 class="fw-bold m-0" style="font-size: var(--font-size-2xl); color:#1e293b;">Waiver Requests</h1>
      <div class="text-muted mt-1" style="font-size: var(--font-size-base);">Waivers are issued by the line ministry. Finance can view or download the letter and forward it to an Accreditation Officer for confirmation.</div>
    </div>
    <a href="{{ url()->current() }}" class="btn btn-white border shadow-sm btn-sm px-3"><i class="ri-refresh-line me-1"></i> Refresh</a>
  </div>

  @if(session('success'))
    <div class="alert alert-success d-flex align-items-start gap-2">
      <i class="ri-checkbox-circle-line" style="font-size:18px;line-height:1;"></i>
      <div>{{ session('success') }}</div>
    </div>
  @endif
  @if(session('error'))
    <div class="alert alert-danger d-flex align-items-start gap-2">
      <i class="ri-error-warning-line" style="font-size:18px;line-height:1;"></i>
      <div>{{ session('error') }}</div>
    </div>
  @endif

  <div class="zmc-card p-0">
    <div class="p-3 border-bottom fw-bold"><i class="ri-inbox-line me-2" style="color:var(--zmc-accent)"></i> Pending waivers</div>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0 zmc-mini-table">
        @include('staff.partials._application_table_headers')
        <tbody>
          @forelse($applications as $i => $app)
            <tr>
              @include('staff.partials._application_table_row', ['app' => $app, 'i' => $i, 'applications' => $applications])
              <td class="text-end">
                <a class="btn btn-sm zmc-icon-btn btn-outline-primary" href="{{ route('staff.accounts.applications.show', $app->id) }}" data-bs-toggle="tooltip" title="View application"><i class="ri-eye-line"></i></a>
                @if($app->waiver_path)
                  <a class="btn btn-sm zmc-icon-btn btn-outline-info" href="{{ route('staff.applications.file', ['application' => $app->id, 'kind' => 'waiver']) }}" target="_blank" rel="noopener" data-bs-toggle="tooltip" title="Download waiver letter"><i class="ri-download-2-line"></i></a>
                @endif
                <button type="button" class="btn btn-sm zmc-icon-btn btn-outline-dark" data-bs-toggle="modal" data-bs-target="#forwardWaiver{{ $app->id }}" data-bs-toggle="tooltip" title="Forward to Accreditation Officer"><i class="ri-share-forward-line"></i></button>
              </td>
            </tr>

            @push('zmc_modals')
              <div class="modal fade" id="forwardWaiver{{ $app->id }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-lg">
                  <form class="modal-content" method="POST" action="{{ route('staff.accounts.waivers.forward', $app->id) }}">
                    @csrf
                    <div class="modal-header zmc-modal-header">
                      <div>
                        <div class="zmc-modal-title"><i class="ri-share-forward-line me-2" style="color:var(--zmc-accent)"></i> Forward waiver <span class="ms-2 text-muted" style="font-weight:800;font-size: var(--font-size-sm);">{{ $ref }}</span></div>
                        <div class="zmc-modal-sub">Finance does not approve waivers. The Accreditation Officer confirms the ministry letter.</div>
                      </div>
                      <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                      <label class="form-label">Note to the officer (required)</label>
                      <textarea class="form-control" name="notes" rows="4" maxlength="5000" required placeholder="e.g., Ministry waiver letter attached; please confirm eligibility and amount."></textarea>
                    </div>
                    <div class="modal-footer">
                      <button class="btn btn-dark"><i class="ri-send-plane-line me-1"></i> Forward to Officer</button>
                      <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    </div>
                  </form>
                </div>
              </div>
            @endpush
          @empty
            <tr><td colspan="8" class="text-center text-muted p-4">No waiver requests.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    <div class="p-3">{{ $applications->links() }}</div>
  </div>
</div>
@stack('zmc_modals')
@endsection
