@extends('layouts.portal')
@section('title', 'RBZ Exchange Rate')
@section('content')
@php
  $rate = isset($rateSettings['rate']) ? (float) $rateSettings['rate'] : null;
  $source = $rateSettings['source'] ?? null;
  if (!$source && !empty($rateSettings['updated_by'])) { $source = 'manual'; }
  $sourceLabel = match ($source) { 'rbz_auto' => 'RBZ automatic', 'manual' => 'Manual', default => null };
  $fetched = !empty($rateSettings['fetched_at']) ? \Illuminate\Support\Carbon::parse($rateSettings['fetched_at']) : null;
@endphp
<div class="zmc-dashboard-wrapper" style="font-family: var(--font-primary); color: var(--zmc-text-dark);">
  <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-4">
    <div>
      <h1 class="fw-bold m-0">RBZ Exchange Rate</h1>
      <div class="text-muted mt-1"><i class="ri-exchange-2-line me-1"></i>Maintain the USD to ZWG rate used for new portal payments.</div>
    </div>
    <a href="{{ route('staff.accounts.dashboard') }}" class="btn btn-white border shadow-sm btn-sm px-3"><i class="ri-dashboard-line me-1"></i> Dashboard</a>
  </div>

  @if(session('success'))<div class="alert alert-success"><i class="ri-checkbox-circle-line me-1"></i>{{ session('success') }}</div>@endif
  @if(session('error'))<div class="alert alert-danger"><i class="ri-error-warning-line me-1"></i>{{ session('error') }}</div>@endif
  @if($errors->any())<div class="alert alert-danger"><i class="ri-error-warning-line me-1"></i>{{ $errors->first() }}</div>@endif

  <div class="row g-4">
    <div class="col-12 col-xl-8">
      <div class="card h-100">
        <div class="card-body p-4">
          <div class="alert alert-info"><i class="ri-information-line me-1"></i>Applicants see this value as read-only. Updates affect new ZWG payment requests; existing transactions keep the rate used when they started.</div>

          <div class="mb-4">
            <div class="small text-muted">Current rate</div>
            <div class="h4 mb-1">{{ $rate ? '1 USD = ' . number_format($rate, 4) . ' ZWG' : 'No rate configured' }}</div>
            @if(!empty($rateSettings['effective_date']))
              <div class="small text-muted">Effective {{ \Illuminate\Support\Carbon::parse($rateSettings['effective_date'])->format('d/m/Y') }}</div>
            @endif
            @if(isset($rateSettings['bid'], $rateSettings['ask']))
              <div class="small text-muted">RBZ bid {{ number_format((float) $rateSettings['bid'], 4) }} / ask {{ number_format((float) $rateSettings['ask'], 4) }}</div>
            @endif
            @if($fetched)
              <div class="small text-muted">Last automatic sync {{ $fetched->format('d/m/Y H:i') }}</div>
            @endif
          </div>

          <form method="POST" action="{{ route('staff.accounts.rbz-rate.update') }}" class="mb-4">
            @csrf
            <div class="row g-3 align-items-end">
              <div class="col-md-5">
                <label class="form-label fw-semibold" for="rate">USD to ZWG rate</label>
                <input class="form-control" id="rate" name="rate" type="number" step="0.0001" min="0.0001" value="{{ old('rate', $rateSettings['rate'] ?? '') }}" required>
              </div>
              <div class="col-md-4">
                <label class="form-label fw-semibold" for="effective_date">Effective date</label>
                <input class="form-control" id="effective_date" name="effective_date" type="date" value="{{ old('effective_date', $rateSettings['effective_date'] ?? now()->toDateString()) }}" required>
              </div>
              <div class="col-md-3 d-grid">
                <button class="btn btn-success" type="submit"><i class="ri-save-line me-1"></i> Save rate</button>
              </div>
            </div>
          </form>

          <div class="border-top pt-3">
            <div class="fw-semibold mb-1">Automatic daily update</div>
            <div class="small text-muted mb-2">The portal reads the USD/ZWG mid rate from the RBZ website every day at 09:30 (Harare). A manual rate stays until the next successful sync.</div>
            <form method="POST" action="{{ route('staff.accounts.rbz-rate.sync') }}">
              @csrf
              <button class="btn btn-outline-dark btn-sm"><i class="ri-refresh-line me-1"></i> Sync from RBZ now</button>
            </form>
          </div>
        </div>
      </div>
    </div>

    <div class="col-12 col-xl-4">
      <div class="card h-100">
        <div class="card-body p-4">
          <div class="small text-uppercase fw-bold text-muted mb-2">Payment setting</div>
          <div class="d-flex align-items-center gap-3 mb-3">
            <div class="icon-box"><i class="ri-money-dollar-circle-line"></i></div>
            <div><div class="fw-bold">ZWG conversion</div><div class="small text-muted">Used for new PayNow requests</div></div>
          </div>
          <p class="small text-muted mb-2">Existing transactions retain the exchange rate captured when the payment was initiated.</p>
          <p class="small text-muted mb-0">Source: <a href="https://www.rbz.co.zw/index.php" target="_blank" rel="noopener">rbz.co.zw</a>{{ $sourceLabel ? ' · ' . $sourceLabel : '' }}</p>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
