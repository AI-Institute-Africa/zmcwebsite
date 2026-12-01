@extends('layouts.portal')

@section('title', 'My Complaints')
@section('page_title', 'COMPLAINTS')

@section('content')
<div id="my-complaints-page">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="fw-bold text-dark m-0" style="font-size:18px;">My Complaints</h1>
    <a href="{{ rtrim(config('app.website_url'), '/') }}/complaints" target="_blank" rel="noopener" class="btn btn-dark btn-sm">
      <i class="ri-add-line me-1"></i> Lodge a complaint
    </a>
  </div>

  <div class="form-container">
    <div class="form-steps-container">
      <p class="text-muted small mb-3">
        Complaints lodged using <strong>{{ auth()->user()->email }}</strong> appear here, with their current status.
      </p>

      @if($complaints->isEmpty())
        <div class="text-center py-5 text-muted">
          <i class="ri-chat-check-line" style="font-size:36px"></i>
          <div class="mt-2">You have not lodged any complaints with this email address.</div>
        </div>
      @else
        <div class="table-responsive">
          <table class="table table-hover align-middle">
            <thead>
              <tr><th>Reference</th><th>Subject</th><th>Lodged</th><th>Status</th><th>Last update</th></tr>
            </thead>
            <tbody>
              @foreach($complaints as $c)
                @php
                  $badge = ['open' => 'secondary', 'in_progress' => 'primary', 'resolved' => 'success', 'closed' => 'dark'][$c->status] ?? 'secondary';
                @endphp
                <tr>
                  <td class="fw-bold small">{{ $c->reference_number ?? ('#'.$c->id) }}</td>
                  <td>{{ \Illuminate\Support\Str::limit($c->subject, 70) }}</td>
                  <td class="small text-muted">{{ $c->created_at->format('d M Y') }}</td>
                  <td><span class="badge text-bg-{{ $badge }}">{{ ucfirst(str_replace('_', ' ', $c->status)) }}</span></td>
                  <td class="small text-muted">{{ $c->updated_at->diffForHumans() }}</td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif
    </div>
  </div>
</div>
@endsection
