<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <title>Appeal {{ $appeal->reference() }}</title>
  <style>
    body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 12px; color: #0f172a; }
    .letterhead { border-bottom: 3px solid #0b3a6e; padding-bottom: 12px; margin-bottom: 18px; }
    .letterhead table { width: 100%; }
    .logo { height: 60px; }
    .org { font-size: 18px; font-weight: bold; color: #0b3a6e; }
    .muted { color: #64748b; }
    h1 { font-size: 16px; margin: 0 0 4px; }
    table.meta { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
    table.meta td { padding: 6px 8px; border: 1px solid #e2e8f0; vertical-align: top; }
    table.meta td.label { background: #f1f5f9; width: 28%; font-weight: bold; }
    .box { border: 1px solid #e2e8f0; background: #f8fafc; padding: 10px; margin-bottom: 14px; }
    .signature { margin-top: 30px; width: 100%; }
    .signature td { vertical-align: bottom; }
    .sig-img { max-height: 60px; max-width: 180px; margin-bottom: 4px; }
    .sig-line { border-top: 1px solid #0f172a; width: 230px; padding-top: 4px; }
    .footer { margin-top: 24px; font-size: 10px; color: #64748b; border-top: 1px solid #e2e8f0; padding-top: 8px; }
  </style>
</head>
<body>
  <div class="letterhead">
    <table>
      <tr>
        <td style="width:70px;">@if($logo && extension_loaded('gd'))<img src="{{ $logo }}" class="logo" alt="ZMC">@endif</td>
        <td>
          <div class="org">Zimbabwe Media Commission</div>
          <div class="muted">{{ config('organization.head_office_address') }}</div>
          <div class="muted">{{ config('organization.public_email') }} · {{ config('organization.foia_phone') }}</div>
        </td>
      </tr>
    </table>
  </div>

  <h1>FOIA Appeal Record</h1>
  <div class="muted" style="margin-bottom:14px;">
    Reference: <strong>{{ $appeal->reference() }}</strong>
    · Received: {{ $appeal->created_at?->format('d F Y, H:i') }}
  </div>

  <table class="meta">
    <tr><td class="label">Applicant</td><td>{{ $appeal->full_name }}</td><td class="label">Email</td><td>{{ $appeal->email ?: 'N/A' }}</td></tr>
    <tr><td class="label">Phone</td><td>{{ $appeal->phone ?: 'N/A' }}</td><td class="label">Category</td><td>{{ $appeal->category->name ?? 'Uncategorized' }}</td></tr>
    <tr><td class="label">Subject</td><td colspan="3">{{ $appeal->subject ?: 'FOIA Appeal' }}</td></tr>
    <tr><td class="label">Status</td><td>{{ ucfirst(str_replace('_', ' ', $appeal->status)) }}</td><td class="label">Payment</td><td>{{ strtoupper($appeal->payment_status ?? 'UNPAID') }}</td></tr>
    <tr><td class="label">Handling officer</td><td>{{ $owner?->name ?: 'Unclaimed' }}</td><td class="label">Response sent</td><td>{{ $appeal->response_sent_at?->format('d F Y, H:i') ?: 'Not sent' }}</td></tr>
  </table>

  <div style="font-weight:bold; margin-bottom:6px;">Appeal details</div>
  <div class="box">{!! nl2br(e($appeal->message)) !!}</div>

  <div style="font-weight:bold; margin-bottom:6px;">Attachment</div>
  <div class="box">{{ $appeal->attachment_original_name ?: 'No attachment submitted' }}</div>

  <table class="signature">
    <tr>
      <td style="width:55%;">
        @if($signature && extension_loaded('gd'))<img src="{{ $signature }}" class="sig-img" alt="Signature">@endif
        <div class="sig-line">
          {{ $owner?->name ?: 'ZMC Appeals Desk' }}<br>
          <span class="muted">{{ $owner ? \App\Support\CaseSignature::designation($owner) : 'FOIA Appeals Desk' }}</span>
        </div>
      </td>
      <td style="width:45%; text-align:right;" class="muted">
        Official record generated {{ now()->format('d F Y') }}
      </td>
    </tr>
  </table>

  <div class="footer">
    Zimbabwe Media Commission · This document was generated from the ZMC FOIA appeals system.
    {{ config('organization.registered_address') }}
  </div>
</body>
</html>
