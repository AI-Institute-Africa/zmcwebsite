@extends('layouts.portal')
@section('title','Fix Requests')
@section('content')
<div class="container-fluid py-4">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <div>
      <h1 class="h4 fw-bold mb-1">Fix Requests</h1>
      <p class="text-muted mb-0">Requests for corrections on applications.</p>
    </div>
    <a href="{{ route('staff.officer.dashboard') }}" class="btn btn-light border">Back to Dashboard</a>
  </div>

  <div class="card border-0 shadow-sm">
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Reference</th>
              <th>Applicant</th>
              <th>Type</th>
              <th>Description</th>
              <th>Status</th>
              <th>Requested</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            @forelse($fixRequests as $fix)
              <tr>
                <td class="fw-semibold">{{ $fix->application?->reference ?? '—' }}</td>
                <td>{{ $fix->application?->applicant?->name ?? '—' }}</td>
                <td>{{ $fix->request_type ?? '—' }}</td>
                <td>{{ \Illuminate\Support\Str::limit($fix->description ?? '—', 80) }}</td>
                <td>
                  <span class="badge {{ $fix->status === 'resolved' ? 'bg-success' : 'bg-warning text-dark' }}">{{ ucfirst($fix->status ?? 'pending') }}</span>
                </td>
                <td>{{ optional($fix->created_at)->format('d M Y') }}</td>
                <td class="text-end">
                  @if($fix->status !== 'resolved')
                    <form method="POST" action="{{ route('staff.officer.fix-requests.resolve', $fix) }}" class="d-inline">
                      @csrf
                      <button type="submit" class="btn btn-sm btn-outline-success">Mark resolved</button>
                    </form>
                  @endif
                </td>
              </tr>
            @empty
              <tr><td colspan="7" class="text-center text-muted py-4">No fix requests found.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
    @if(method_exists($fixRequests, 'links'))
      <div class="card-footer bg-white">{{ $fixRequests->links() }}</div>
    @endif
  </div>
</div>
@endsection
