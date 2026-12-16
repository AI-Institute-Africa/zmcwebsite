@extends('layouts.portal')

@section('title', 'Accreditation Requirements')
@section('page_title', 'ACCREDITATION REQUIREMENTS')

@section('content')
<div class="zmc-dashboard-wrapper">

  <x-applicant.page-header title="Accreditation Requirements" subtitle="Tick off each document as you gather it. Your ticks are saved on this device only." icon="ri-file-list-3-line"
    :crumbs="['Dashboard' => route('accreditation.home'), 'Requirements' => null]">
    <a href="{{ route('accreditation.new') }}" class="btn btn-dark btn-sm"><i class="ri-file-add-line me-1" aria-hidden="true"></i> Start Application</a>
  </x-applicant.page-header>

  <div class="row g-3 mb-4">
    <div class="col-12 col-lg-6">
      <div class="zmc-card h-100">
        <h2 class="fw-bold mb-3">
          <i class="ri-user-line me-2" style="color:var(--zmc-accent)"></i>Local Media Practitioner
        </h2>
        <ul class="list-unstyled mb-0 za-checklist" data-key="acc-1">
          <li><label class="za-check"><input type="checkbox"><span><strong>National ID</strong><br><span class="text-muted small">Clear, legible certified copy of your national identity document</span></span></label></li>
          <li><label class="za-check"><input type="checkbox"><span><strong>Media related qualifications or 5 samples of past work</strong><br><span class="text-muted small">Academic certificates, professional qualifications, or portfolio of published work</span></span></label></li>
          <li><label class="za-check"><input type="checkbox"><span><strong>One Passport sized photo (white background)</strong><br><span class="text-muted small">Recent colour photo with a plain white background</span></span></label></li>
          <li><label class="za-check"><input type="checkbox"><span><strong>Relevant attachments</strong><br><span class="text-muted small">Reference letter, testimonial and citations</span></span></label></li>
          <li><label class="za-check"><input type="checkbox"><span><strong>Application fee</strong><br><span class="text-muted small">As per {{ config('legislation.fee_schedule') }}</span></span></label></li>
        </ul>
      </div>
    </div>

    <div class="col-12 col-lg-6">
      <div class="zmc-card h-100">
        <h2 class="fw-bold mb-3">
          <i class="ri-global-line me-2" style="color:var(--zmc-accent)"></i>Foreign Media Practitioner
        </h2>
        <ul class="list-unstyled mb-0 za-checklist" data-key="acc-2">
          <li><label class="za-check"><input type="checkbox"><span><strong>Valid passport</strong><br><span class="text-muted small">Clear scan of your passport bio-data page</span></span></label></li>
          <li><label class="za-check"><input type="checkbox"><span><strong>One passport size photo</strong><br><span class="text-muted small">Recent colour photo with a plain white background</span></span></label></li>
          <li><label class="za-check"><input type="checkbox"><span><strong>Clearance Letter</strong><br><span class="text-muted small">From your country's media regulatory authority or embassy</span></span></label></li>
          <li><label class="za-check"><input type="checkbox"><span><strong>Application fee</strong><br><span class="text-muted small">As per {{ config('legislation.fee_schedule') }}</span></span></label></li>
        </ul>
      </div>
    </div>
  </div>

  <div class="row g-3 mb-4">
    <div class="col-12 col-lg-6">
      <div class="zmc-card h-100">
        <h2 class="fw-bold mb-3">
          <i class="ri-refresh-line me-2" style="color:var(--zmc-accent)"></i>Renewal (AP5)
        </h2>
        <ul class="list-unstyled mb-0 za-checklist" data-key="acc-3">
          <li><label class="za-check"><input type="checkbox"><span><strong>Current Accreditation Card</strong><br><span class="text-muted small">Scan of your existing ZMC accreditation card</span></span></label></li>
          <li><label class="za-check"><input type="checkbox"><span><strong>Previous Reference Number</strong><br><span class="text-muted small">Your existing accreditation reference</span></span></label></li>
          <li><label class="za-check"><input type="checkbox"><span><strong>Proof of Payment</strong><br><span class="text-muted small">Payment receipt or proof of transfer</span></span></label></li>
        </ul>
      </div>
    </div>

    <div class="col-12 col-lg-6">
      <div class="zmc-card h-100">
        <h2 class="fw-bold mb-3">
          <i class="ri-exchange-line me-2" style="color:var(--zmc-accent)"></i>Replacement (AP5)
        </h2>
        <ul class="list-unstyled mb-0 za-checklist" data-key="acc-4">
          <li><label class="za-check"><input type="checkbox"><span><strong>Affidavit</strong><br><span class="text-muted small">Sworn statement explaining the loss/damage</span></span></label></li>
          <li><label class="za-check"><input type="checkbox"><span><strong>Police Report</strong> <span class="badge bg-danger-subtle text-danger">If stolen</span><br><span class="text-muted small">Official police report if the card was stolen</span></span></label></li>
          <li><label class="za-check"><input type="checkbox"><span><strong>Proof of Payment</strong><br><span class="text-muted small">Payment receipt for replacement fee</span></span></label></li>
        </ul>
      </div>
    </div>
  </div>

  <div class="zmc-card" style="background: linear-gradient(135deg, rgba(46, 125, 50,0.05), rgba(46, 125, 50,0.02));">
    <h2 class="fw-bold mb-3">
      <i class="ri-money-dollar-circle-line me-2" style="color:var(--zmc-accent)"></i>Payment Information
    </h2>
    <p class="small text-muted mb-2">Fees are as per <strong>{{ config('legislation.fee_schedule') }}</strong>.</p>
    <p class="small mb-0"><i class="ri-error-warning-line me-1 text-warning"></i> Fees are also payable in local currency at the prevailing official bank rate on the day of payment.</p>
  </div>
</div>
@push('scripts')
<script defer src="{{ asset('js/zmc-checklist.js') }}?v={{ @filemtime(public_path('js/zmc-checklist.js')) }}"></script>
@endpush
@endsection
