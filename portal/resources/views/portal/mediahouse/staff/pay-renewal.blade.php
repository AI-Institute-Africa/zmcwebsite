@extends('layouts.portal')

@section('title', 'Pay Staff Renewal')
@section('page_title', 'PAY STAFF RENEWAL')

@section('content')
<div style="max-width:560px;margin:0 auto;">
  <div class="zmc-card p-4 shadow-sm border-0">
    <h1 class="fw-bold" style="font-size:20px;">Renew accreditation</h1>
    <p class="text-muted small mb-3">You are paying the renewal fee for <strong>{{ $practitioner->name }}</strong>
      ({{ data_get($application->form_data, 'accreditation_number') }}). The payment is recorded against your organisation.</p>

    <table class="table table-sm mb-3">
      <tr><th scope="row" class="fw-normal">Application</th><td>{{ $application->reference }}</td></tr>
      <tr><th scope="row" class="fw-normal">Type</th><td>{{ ucfirst($application->request_type) }} ({{ ucfirst((string) $application->journalist_scope) }})</td></tr>
      <tr><th scope="row" class="fw-normal">Fee</th><td class="fw-bold">USD {{ number_format($fee, 2) }}</td></tr>
    </table>

    @if($alreadyPaid)
      <div class="alert alert-success">This renewal has already been paid and is being processed by ZMC.</div>
      <a href="{{ route('mediahouse.staff.index') }}" class="btn btn-dark btn-sm">Back to staff</a>
    @else
      <div id="payError" class="alert alert-danger d-none" role="alert"></div>

      <fieldset class="mb-3">
        <legend class="form-label fw-bold small text-muted">Currency</legend>
        <label class="me-3"><input type="radio" name="currency" value="USD" checked> USD</label>
        <label><input type="radio" name="currency" value="ZWG"> ZWG (at the current RBZ rate)</label>
      </fieldset>

      <div class="d-flex gap-2">
        <button type="button" id="payBtn" class="btn btn-dark fw-bold px-4"><i class="ri-secure-payment-line me-1"></i> Pay with Paynow</button>
        <a href="{{ route('mediahouse.staff.index') }}" class="btn btn-light">Cancel</a>
      </div>
      <p class="text-muted small mt-3 mb-0">You will be redirected to Paynow to complete payment, then returned here. ZMC Accounts confirms the payment before the renewal proceeds.</p>
    @endif
  </div>
</div>

<script>
(function () {
  var btn = document.getElementById('payBtn');
  if (!btn) return;
  btn.addEventListener('click', function () {
    var err = document.getElementById('payError');
    err.classList.add('d-none');
    btn.disabled = true;
    var currency = document.querySelector('input[name="currency"]:checked').value;

    fetch(@json(route('paynow.initiate', ['applicationId' => $application->id])), {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': @json(csrf_token()),
      },
      body: JSON.stringify({ currency: currency }),
    })
      .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, body: j }; }); })
      .then(function (res) {
        if (res.ok && res.body.redirect_url) {
          window.location.href = res.body.redirect_url;
          return;
        }
        throw new Error((res.body && res.body.message) || 'Payment could not be started.');
      })
      .catch(function (e) {
        err.textContent = e.message || 'Payment could not be started.';
        err.classList.remove('d-none');
        btn.disabled = false;
      });
  });
})();
</script>
@endsection
