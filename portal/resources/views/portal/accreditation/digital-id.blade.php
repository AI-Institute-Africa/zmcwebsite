@extends('layouts.portal')

@section('title', 'Digital ID')
@section('page_title', 'DIGITAL ID')

@section('content')
<style>
  .did-wrap{max-width:460px;margin:0 auto}
  .did-card{background:#fff;border:1px solid #e2e8f0;border-radius:18px;overflow:hidden;box-shadow:0 8px 28px rgba(15,23,42,.08)}
  .did-head{background:#1a1a1a;color:#facc15;padding:14px 18px;display:flex;justify-content:space-between;align-items:center}
  .did-head strong{font-size:14px;letter-spacing:.04em}
  .did-body{padding:20px;display:flex;gap:16px;align-items:flex-start}
  .did-photo{width:96px;height:120px;border-radius:10px;border:1px solid #e2e8f0;object-fit:cover;background:#f1f5f9;display:flex;align-items:center;justify-content:center;font-size:28px;font-weight:800;color:#64748b;flex:none}
  .did-name{font-size:19px;font-weight:800;color:#0f172a;margin:0 0 4px}
  .did-row{font-size:12px;color:#64748b;margin:2px 0}
  .did-row b{color:#0f172a}
  .did-foot{border-top:1px dashed #cbd5e1;padding:16px;text-align:center}
  .did-foot img{width:170px;height:170px}
  .did-status{display:inline-block;padding:3px 10px;border-radius:999px;font-size:11px;font-weight:700}
  .did-ok{background:#dcfce7;color:#166534}.did-bad{background:#fee2e2;color:#991b1b}
  @media (prefers-color-scheme:dark){
    .did-card{background:#141a26;border-color:#2a3446}.did-name,.did-row b{color:#f1f5f9}.did-photo{background:#1e293b;border-color:#2a3446;color:#94a3b8}
  }
  @media print{.no-print,.sidebar,header,nav{display:none!important}.did-card{box-shadow:none}}
</style>

<div class="did-wrap">
  @if(!$record)
    <div class="alert alert-info">
      <i class="ri-information-line me-1"></i>
      You do not have an active accreditation yet. Your Digital ID becomes available once your accreditation is issued.
    </div>
    <a href="{{ $backUrl ?? route('accreditation.home') }}" class="btn btn-dark btn-sm">Back</a>
  @else
    <div class="did-card" id="digital-id-card">
      <div class="did-head">
        <strong>ZIMBABWE MEDIA COMMISSION</strong>
        <span class="did-status {{ $expired ? 'did-bad' : 'did-ok' }}">{{ $expired ? 'EXPIRED' : 'VALID' }}</span>
      </div>
      <div class="did-body">
        @if($photoUrl)
          <img class="did-photo" src="{{ $photoUrl }}" alt="Photo of {{ $record->full_name }}">
        @else
          <div class="did-photo" aria-hidden="true">{{ strtoupper(substr($record->first_name ?? $record->full_name, 0, 1) . substr($record->surname ?? '', 0, 1)) }}</div>
        @endif
        <div>
          <h2 class="did-name">{{ $record->full_name }}</h2>
          <div class="did-row"><b>{{ $record->designation ?: 'Media Practitioner' }}</b>@if($record->medium) &middot; {{ $record->medium }}@endif</div>
          @if($record->organisation)<div class="did-row">{{ $record->organisation }}</div>@endif
          <div class="did-row">Accreditation No: <b>{{ $record->accreditation_number }}</b></div>
          @if($record->category)<div class="did-row">Category: <b>{{ $record->category }}</b></div>@endif
          <div class="did-row">
            Issued: <b>{{ optional($record->issued_at)->format('d M Y') ?? '—' }}</b>
            &middot; Expires: <b>{{ optional($record->expires_at)->format('d M Y') ?? '—' }}</b>
          </div>
        </div>
      </div>
      <div class="did-foot">
        <img src="{{ $qr }}" alt="QR code to verify accreditation {{ $record->accreditation_number }}">
        <div class="did-row mt-2">Scan to verify this accreditation on the ZMC website.</div>
      </div>
    </div>

    <div class="d-flex gap-2 justify-content-center mt-3 no-print">
      <button type="button" class="btn btn-dark btn-sm" onclick="window.print()"><i class="ri-printer-line me-1"></i> Print / Save as PDF</button>
      <a href="{{ $verifyUrl }}" target="_blank" rel="noopener" class="btn btn-outline-dark btn-sm"><i class="ri-shield-check-line me-1"></i> Public verification page</a>
      @if(!empty($forOrganisation))
        <a href="{{ $backUrl }}" class="btn btn-outline-secondary btn-sm">Back to staff</a>
      @endif
    </div>
    @if($expired)
      <div class="alert alert-warning mt-3 no-print">
        This accreditation has expired. <a href="{{ $renewUrl ?? route('accreditation.renewals.index') }}">Renew it</a> to keep the Digital ID valid.
      </div>
    @endif
  @endif
</div>
@endsection
