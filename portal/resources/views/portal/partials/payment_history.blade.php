{{-- Shared payment history table for both applicant portals.
     Params: $payments, $refLabel (column heading), $defaultService, $emptyHint, $footNote (optional) --}}
@php
  $methodLabels = [
    'paynow' => 'PayNow', 'ecocash' => 'EcoCash (PayNow)', 'onemoney' => 'OneMoney (PayNow)',
    'paynow_reference' => 'PayNow', 'proof' => 'Proof of Payment', 'proof_upload' => 'Proof of Payment',
    'cash' => 'Cash', 'transfer' => 'Bank Transfer', 'general' => 'Other',
  ];
  $statusTone = [
    'paid' => ['success', 'ri-checkbox-circle-line', 'Confirmed'],
    'confirmed' => ['success', 'ri-checkbox-circle-line', 'Confirmed'],
    'processing' => ['warning', 'ri-loader-4-line', 'Processing'],
    'pending' => ['warning', 'ri-time-line', 'Pending'],
    'rejected' => ['orange', 'ri-arrow-go-back-line', 'Returned for Correction'],
    'failed' => ['danger', 'ri-close-circle-line', 'Failed'],
    'cancelled' => ['secondary', 'ri-forbid-line', 'Cancelled'],
  ];
@endphp
<section class="za-card" aria-labelledby="za-pay-h">
  <h2 class="za-card__title" id="za-pay-h"><i class="ri-bank-card-line" aria-hidden="true"></i> Transaction history</h2>

  @if(isset($payments) && $payments->count() > 0)
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0 za-stack">
        <caption class="za-sr">Your payments, newest first</caption>
        <thead>
          <tr>
            <th scope="col">{{ $refLabel }}</th>
            <th scope="col">Date</th>
            <th scope="col">Description</th>
            <th scope="col">Payment method</th>
            <th scope="col">Amount</th>
            <th scope="col">Status</th>
            <th scope="col">Receipt</th>
          </tr>
        </thead>
        <tbody>
          @foreach($payments as $payment)
            @php
              $method = $payment->payment_method ?? $payment->method ?? 'N/A';
              $methodText = $methodLabels[$method] ?? ucfirst($method);
              $st = $statusTone[strtolower((string) $payment->status)] ?? ['secondary', 'ri-information-line', ucfirst((string) $payment->status)];
              $canDownload = in_array($payment->status, ['paid', 'confirmed']) && ($payment->receipt_number || $payment->paynow_reference);
            @endphp
            <tr>
              <td data-label="{{ $refLabel }}">
                <span class="fw-bold small">{{ $payment->receipt_number ?? $payment->reference ?? '—' }}</span>
                @if($payment->paynow_reference)
                  <div class="text-muted small" title="PayNow Transaction ID">TXN: {{ $payment->paynow_reference }}</div>
                @endif
              </td>
              <td data-label="Date">{{ ($payment->confirmed_at ?? $payment->created_at)->format('d M Y H:i') }}</td>
              <td data-label="Description">
                {{ ucfirst($payment->service_type ?? $defaultService) }} Fee
                @if($payment->application)
                  <div class="text-muted small">{{ $payment->application->reference ?? '' }}</div>
                @endif
              </td>
              <td data-label="Payment method">{{ $methodText }}</td>
              <td data-label="Amount" class="fw-bold">{{ $payment->currency ?? 'ZWL' }} {{ number_format($payment->amount, 2) }}</td>
              <td data-label="Status">
                <span class="zmc-chip zmc-chip--{{ $st[0] }}"><i class="{{ $st[1] }}" aria-hidden="true"></i> {{ $st[2] }}</span>
              </td>
              <td data-label="Receipt">
                @if($canDownload)
                  <a href="{{ route('portal.receipt.download', $payment->id) }}" class="btn btn-sm btn-primary portal-link" target="_blank" rel="noopener">
                    <i class="ri-download-line me-1" aria-hidden="true"></i>Download receipt
                  </a>
                @else
                  <span class="small text-muted"><i class="ri-time-line" aria-hidden="true"></i> After payment is confirmed</span>
                @endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @if(!empty($footNote))
      <div class="za-note mt-3"><i class="ri-information-line" aria-hidden="true"></i><span>{{ $footNote }}</span></div>
    @endif
  @else
    <div class="za-empty">
      <i class="ri-bank-card-line" aria-hidden="true"></i>
      <h3>No payments yet</h3>
      <p>{{ $emptyHint }}</p>
    </div>
  @endif
</section>
