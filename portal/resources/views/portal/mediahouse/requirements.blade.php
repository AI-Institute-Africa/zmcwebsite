@extends('layouts.portal')

@section('title', 'Registration Requirements')
@section('page_title', 'REGISTRATION REQUIREMENTS')

@section('content')
<div class="zmc-dashboard-wrapper">

  <x-applicant.page-header title="Registration Requirements" subtitle="Tick off each document as you gather it. Your ticks are saved on this device only." icon="ri-file-list-3-line"
    :crumbs="['Dashboard' => route('mediahouse.portal'), 'Requirements' => null]">
    <a href="{{ route('mediahouse.new') }}" class="btn btn-dark btn-sm"><i class="ri-file-add-line me-1" aria-hidden="true"></i> Start Registration</a>
  </x-applicant.page-header>

  <div class="row g-3 mb-4">
    <div class="col-12 col-lg-6">
      <div class="zmc-card h-100" style="border-left:4px solid #166534;">
        <h2 class="fw-bold mb-1" style="color:#166534;">
          <i class="ri-home-4-line me-2"></i>Local Media House Requirements
        </h2>
        <div class="text-muted small mb-3">AP1 (Mass Media Service) &amp; AP2 (News Agency)</div>
        <ul class="list-unstyled mb-0 za-checklist" data-key="mh-1">
          <li><label class="za-check"><input type="checkbox"><span><strong>1. Projected Cash Flow Statement</strong><br><span class="text-muted small">For a minimum of three (3) years</span></span></label></li>
          <li><label class="za-check"><input type="checkbox"><span><strong>2. Projected Balance Sheet</strong><br><span class="text-muted small">For a minimum of three (3) years</span></span></label></li>
          <li><label class="za-check"><input type="checkbox"><span><strong>3. Editorial Charter</strong><br><span class="text-muted small">Outlines editorial policies and principles</span></span></label></li>
          <li><label class="za-check"><input type="checkbox"><span><strong>4. Code of Ethics</strong><br><span class="text-muted small">Ethical guidelines for media operations</span></span></label></li>
          <li><label class="za-check"><input type="checkbox"><span><strong>5. Code of Conduct for Employees</strong><br><span class="text-muted small">Employee conduct and behaviour standards</span></span></label></li>
          <li><label class="za-check"><input type="checkbox"><span><strong>6. Market Analysis</strong><br><span class="text-muted small">Analysis of the target market and media landscape</span></span></label></li>
          <li><label class="za-check"><input type="checkbox"><span><strong>7. Certificate of Incorporation</strong><br><span class="text-muted small">Company registration certificate from CIPC</span></span></label></li>
          <li><label class="za-check"><input type="checkbox"><span><strong>8. Certified IDs for Directors</strong><br><span class="text-muted small">Certified copies of national IDs for all company directors</span></span></label></li>
          <li><label class="za-check"><input type="checkbox"><span><strong>9. Memorandum of Association</strong><br><span class="text-muted small">Articles and memorandum of the company</span></span></label></li>
          <li><label class="za-check"><input type="checkbox"><span><strong>10. In-house Style Book</strong><br><span class="text-muted small">Internal editorial style guide</span></span></label></li>
          <li><label class="za-check"><input type="checkbox"><span><strong>11. Dummy / Sample Publication</strong><br><span class="text-muted small">Copy or mock-up of the publication</span></span></label></li>
          <li><label class="za-check"><input type="checkbox"><span><strong>12. Mission Statement</strong><br><span class="text-muted small">Organisation's mission and objectives</span></span></label></li>
          <li><label class="za-check"><input type="checkbox"><span><strong>Annual Media House Levy (AP6)</strong><br><span class="text-muted small">Submit the annual turnover declaration and pay the levy at {{ rtrim(rtrim(number_format((float) config('fees.media_house.levy_rate', 0) * 100, 2), '0'), '.') }}% of gross annual turnover.</span></span></label></li>
        </ul>
      </div>
    </div>

    <div class="col-12 col-lg-6">
      <div class="zmc-card h-100" style="border-left:4px solid #1e40af;">
        <h2 class="fw-bold mb-1" style="color:#1e40af;">
          <i class="ri-global-line me-2"></i>Foreign Media House Requirements
        </h2>
        <div class="text-muted small mb-3">AP4 (Foreign Representative Office)</div>
        <ul class="list-unstyled mb-0 za-checklist" data-key="mh-2">
          <li><label class="za-check"><input type="checkbox"><span><strong>1. Certificate of Incorporation (Country of Domicile)</strong><br><span class="text-muted small">Company registration certificate from the country of origin</span></span></label></li>
          <li><label class="za-check"><input type="checkbox"><span><strong>2. Certified Copies of Directors' National IDs</strong><br><span class="text-muted small">Certified copies of identification for all directors or passport copies</span></span></label></li>
          <li><label class="za-check"><input type="checkbox"><span><strong>3. Clearance Letter</strong><br><span class="text-muted small">Permission to operate a Representative Office in Zimbabwe</span></span></label></li>
          <li><label class="za-check"><input type="checkbox"><span><strong>4. Editorial Charter</strong><br><span class="text-muted small">Outlines editorial policies and principles</span></span></label></li>
          <li><label class="za-check"><input type="checkbox"><span><strong>5. Code of Ethics</strong><br><span class="text-muted small">Ethical guidelines for media operations</span></span></label></li>
          <li><label class="za-check"><input type="checkbox"><span><strong>6. Code of Conduct for Employees</strong><br><span class="text-muted small">Employee conduct and behaviour standards</span></span></label></li>
          <li><label class="za-check"><input type="checkbox"><span><strong>7. In-house Style Book</strong><br><span class="text-muted small">Internal editorial style guide</span></span></label></li>
          <li><label class="za-check"><input type="checkbox"><span><strong>8. Mission Statement</strong><br><span class="text-muted small">Organisation's mission and objectives</span></span></label></li>
          <li><label class="za-check"><input type="checkbox"><span><strong>9. Letter from Parent Organisation</strong><br><span class="text-muted small">Authorisation letter from the parent media company</span></span></label></li>
          <li><label class="za-check"><input type="checkbox"><span><strong>10. Passport Copies &amp; Work Permits</strong><br><span class="text-muted small">For all foreign staff members operating in Zimbabwe</span></span></label></li>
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
        <ul class="list-unstyled mb-0 za-checklist" data-key="mh-3">
          <li><label class="za-check"><input type="checkbox"><span><strong>Current Registration Certificate</strong><br><span class="text-muted small">Scan of your existing ZMC registration certificate</span></span></label></li>
          <li><label class="za-check"><input type="checkbox"><span><strong>Previous Reference Number</strong><br><span class="text-muted small">Your existing registration reference</span></span></label></li>
          <li><label class="za-check"><input type="checkbox"><span><strong>Supporting Documents</strong><br><span class="text-muted small">Any changes in directors, operations, or details</span></span></label></li>
          <li><label class="za-check"><input type="checkbox"><span><strong>Proof of Payment</strong><br><span class="text-muted small">Payment receipt or proof of transfer</span></span></label></li>
        </ul>
      </div>
    </div>

    <div class="col-12 col-lg-6">
      <div class="zmc-card h-100">
        <h2 class="fw-bold mb-3">
          <i class="ri-exchange-line me-2" style="color:var(--zmc-accent)"></i>Replacement (AP5)
        </h2>
        <ul class="list-unstyled mb-0 za-checklist" data-key="mh-4">
          <li><label class="za-check"><input type="checkbox"><span><strong>Affidavit</strong><br><span class="text-muted small">Sworn statement explaining the loss or damage</span></span></label></li>
          <li><label class="za-check"><input type="checkbox"><span><strong>Police Report</strong> <span class="badge bg-danger-subtle text-danger">If stolen</span><br><span class="text-muted small">Official police report if the certificate was stolen</span></span></label></li>
          <li><label class="za-check"><input type="checkbox"><span><strong>Proof of Payment</strong><br><span class="text-muted small">Payment receipt for replacement fee</span></span></label></li>
        </ul>
      </div>
    </div>
  </div>

  <div class="zmc-card" style="background: linear-gradient(135deg, rgba(46, 125, 50,0.05), rgba(46, 125, 50,0.02));">
    <h2 class="fw-bold mb-3">
      <i class="ri-money-dollar-circle-line me-2" style="color:var(--zmc-accent)"></i>Payment Information
    </h2>
    <p class="small text-muted mb-2">Application and registration fees are as per <strong>{{ config('legislation.fee_schedule') }}</strong>.</p>
    <p class="small text-muted mb-2">Media house registration involves a <strong>two-stage payment</strong>: an application fee at submission and a registration fee upon approval.</p>
    <p class="small mb-0"><i class="ri-error-warning-line me-1 text-warning"></i> Fees are also payable in local currency at the prevailing official bank rate on the day of payment.</p>
  </div>
</div>
@push('scripts')
<script defer src="{{ asset('js/zmc-checklist.js') }}?v={{ @filemtime(public_path('js/zmc-checklist.js')) }}"></script>
@endpush
@endsection
