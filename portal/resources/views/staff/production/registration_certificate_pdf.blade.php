<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <title>Registration Certificate {{ $application->reference }}</title>
  <style>
    @page { margin: 12mm; }
    body { font-family: 'DejaVu Serif', Georgia, serif; color: #0f172a; font-size: 11px; }
    .frame { border: 1.2mm solid #14532d; padding: 2mm; }
    .inner { border: 0.35mm solid #c9a227; padding: 8mm 10mm; }
    .head { text-align: center; border-bottom: 0.4mm solid #c9a227; padding-bottom: 4mm; margin-bottom: 6mm; }
    .head .org { font-size: 17px; font-weight: bold; color: #14532d; letter-spacing: 0.6px; }
    .head .country { font-size: 9px; color: #475569; letter-spacing: 2px; text-transform: uppercase; margin-top: 1mm; }
    .title { text-align: center; font-size: 26px; font-weight: bold; color: #14532d; letter-spacing: 2px; margin: 2mm 0 1mm; }
    .subtitle { text-align: center; font-size: 11px; color: #475569; letter-spacing: 1px; text-transform: uppercase; margin-bottom: 8mm; }
    .lead { text-align: center; font-size: 11px; color: #475569; margin: 0 0 3mm; }
    .name { text-align: center; font-size: 22px; font-weight: bold; color: #0f172a; margin: 0 0 3mm; }
    .body-text { text-align: center; font-size: 11.5px; line-height: 1.6; margin: 0 auto 7mm; max-width: 150mm; }
    table.details { width: 100%; border-collapse: collapse; margin-bottom: 8mm; }
    table.details td { border: 0.25mm solid #e2e8f0; padding: 2.4mm 3mm; font-size: 10px; }
    table.details td.label { background: #f0fdf4; color: #14532d; font-weight: bold; width: 32%; text-transform: uppercase; letter-spacing: 0.5px; font-size: 8.5px; }
    .sign-row { width: 100%; margin-top: 6mm; }
    .sign-row td { vertical-align: bottom; }
    .sign-line { border-top: 0.3mm solid #0f172a; width: 62mm; padding-top: 1mm; font-size: 9px; text-align: center; }
    .sign-title { font-size: 8px; color: #475569; text-transform: uppercase; letter-spacing: 0.6px; }
    .qr-cell { text-align: center; }
    .qr-cell img { width: 26mm; height: 26mm; }
    .qr-note { font-size: 7px; color: #64748b; letter-spacing: 0.5px; text-transform: uppercase; }
    .verify { text-align: center; font-size: 8px; color: #475569; margin-top: 2mm; }
    .soft-note { margin-top: 6mm; text-align: center; font-size: 8px; color: #64748b; font-style: italic; }
    .footer { margin-top: 3mm; text-align: center; font-size: 7.5px; color: #94a3b8; }
  </style>
</head>
<body>
@php
  $categoryMap = \App\Models\Application::massMediaCategories();
  $categoryLabel = $categoryMap[trim((string) ($payload['category'] ?? ''))] ?? ($payload['category'] ?? 'Mass Media Service');
@endphp
<div class="frame">
  <div class="inner">
    <div class="head">
      @if($logo)
        <img src="{{ $logo }}" alt="ZMC" style="height:20mm; margin-bottom:2mm;">
      @endif
      <div class="org">Zimbabwe Media Commission</div>
      <div class="country">Republic of Zimbabwe</div>
    </div>

    <div class="title">CERTIFICATE</div>
    <div class="subtitle">Of Registration For A Mass Media Service</div>

    <p class="lead">This is to certify that</p>
    <div class="name">{{ $payload['org_name'] ?? '—' }}</div>
    <p class="body-text">
      has been registered by the Zimbabwe Media Commission as a Mass Media Service
      under the laws of Zimbabwe, and is authorised to operate in accordance with
      the conditions of this registration.
    </p>

    <table class="details">
      <tr>
        <td class="label">Registration No.</td>
        <td>{{ $payload['reg_no'] ?? '—' }}</td>
        <td class="label">Category</td>
        <td>{{ $categoryLabel }}</td>
      </tr>
      <tr>
        <td class="label">Date of issue</td>
        <td>{{ $payload['issue_date'] ?? '—' }}</td>
        <td class="label">Valid until</td>
        <td>{{ $payload['valid_until'] ?? '—' }}</td>
      </tr>
      @if($record?->contact_person_name)
        <tr>
          <td class="label">Contact person</td>
          <td>{{ $record->contact_person_name }}</td>
          <td class="label">Contact email</td>
          <td>{{ $record->contact_person_email ?: ($application->applicant?->email ?? '—') }}</td>
        </tr>
      @endif
    </table>

    <table class="sign-row">
      <tr>
        <td style="width:42%; text-align:center;">
          <div class="sign-line">
            <div class="sign-title">{{ $payload['right_sign_title'] ?? 'CHIEF EXECUTIVE OFFICER' }}</div>
          </div>
        </td>
        <td style="width:16%;"></td>
        <td style="width:42%;" class="qr-cell">
          @if(!empty($payload['qr_image']))
            <img src="{{ $payload['qr_image'] }}" alt="Verification QR code">
          @endif
          <div class="qr-note">Scan to verify</div>
        </td>
      </tr>
    </table>

    <div class="verify">{{ $payload['qr_value'] ?? '' }}</div>

    <div class="soft-note">
      Soft copy (PDF). The printed certificate issued by the Zimbabwe Media Commission remains the official document.
    </div>
    <div class="footer">
      Generated {{ $generatedAt->format('d F Y, H:i') }} · Reference {{ $application->reference }}
    </div>
  </div>
</div>
</body>
</html>
