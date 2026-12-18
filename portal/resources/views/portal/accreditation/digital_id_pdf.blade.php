<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <title>Digital ID {{ $card['number'] }}</title>
  <style>
    @page { margin: 12mm; }
    body { font-family: 'DejaVu Sans', Arial, sans-serif; color: #0f172a; font-size: 9px; }
    .doc-head { border-bottom: 0.5mm solid #14532d; padding-bottom: 2mm; margin-bottom: 3mm; }
    .doc-head table { width: 100%; }
    .doc-head .org { font-size: 14px; font-weight: bold; color: #14532d; }
    .doc-head .sub { color: #64748b; font-size: 8px; }
    .card-label { font-size: 7px; font-weight: bold; letter-spacing: 1px; text-transform: uppercase; color: #64748b; margin: 3mm 0 1mm; }
    .card { width: 170mm; border: 0.7mm solid #14532d; padding: 1mm; }
    .card-inner { border: 0.3mm solid #c9a227; padding: 3mm 4mm; }
    .card-head { border-bottom: 0.3mm solid #c9a227; padding-bottom: 2mm; margin-bottom: 2.5mm; }
    .card-head table { width: 100%; }
    .brand { font-size: 13px; font-weight: bold; color: #14532d; text-transform: uppercase; letter-spacing: 0.4px; }
    .brand-sub { font-size: 7px; color: #64748b; letter-spacing: 1.5px; text-transform: uppercase; margin-top: 0.6mm; }
    .card-title { text-align: center; font-size: 8px; letter-spacing: 3px; color: #1b7a3c; font-weight: bold; text-transform: uppercase; margin-bottom: 2.5mm; }
    .details { width: 100%; border-collapse: collapse; }
    .details td { vertical-align: top; padding: 0; }
    .photo-cell { width: 26mm; }
    .photo-box { width: 23mm; border: 0.5mm solid #c9a227; background: #f1f5f9; text-align: center; padding: 0; }
    .photo-box img { width: 23mm; height: auto; display: block; }
    .photo-initials { font-size: 15px; font-weight: bold; color: #64748b; padding: 8mm 0; }
    .photo-label { width: 23mm; background: #14532d; color: #ffffff; font-size: 5.5px; font-weight: bold; letter-spacing: 0.5px; text-align: center; padding: 1mm 0; text-transform: uppercase; }
    .fields { width: 100%; border-collapse: collapse; }
    .fields td { padding: 1mm 0; font-size: 8px; vertical-align: bottom; border-bottom: 0.2mm solid #e2e8f0; }
    .fields td.k { width: 30mm; color: #14532d; font-weight: bold; text-transform: uppercase; font-size: 6.5px; letter-spacing: 0.3px; }
    .fields td.v { font-weight: bold; text-transform: uppercase; }
    .bottom { width: 100%; margin-top: 3mm; }
    .bottom td { vertical-align: middle; }
    .badge { display: inline-block; background: #14532d; border: 0.3mm solid #c9a227; color: #ffffff; font-size: 7px; font-weight: bold; letter-spacing: 0.6px; padding: 1.4mm 3mm; text-transform: uppercase; }
    .number { font-family: 'DejaVu Sans Mono', monospace; font-size: 10px; font-weight: bold; letter-spacing: 0.5px; }
    .sign { text-align: center; width: 40mm; }
    .sign .sig { font-family: 'DejaVu Serif', Georgia, serif; font-style: italic; font-size: 11px; }
    .sign .cap { border-top: 0.2mm solid #94a3b8; padding-top: 0.6mm; font-size: 5.5px; font-weight: bold; letter-spacing: 0.4px; text-transform: uppercase; color: #475569; }
    .band { height: 2.5mm; background: #0f5a2f; border-top: 0.4mm solid #c9a227; margin-top: 2mm; }

    /* back */
    .contact { font-size: 7px; line-height: 1.5; }
    .tagline { font-size: 6.5px; color: #8a6a12; font-weight: bold; text-align: right; width: 55mm; line-height: 1.35; }
    .qr-box { width: 26mm; border: 0.4mm solid #c9a227; padding: 1mm; text-align: center; }
    .qr-box img { width: 24mm; display: block; }
    .qr-box .cap { background: #c9a227; color: #ffffff; font-size: 5.5px; font-weight: bold; letter-spacing: 0.4px; padding: 0.7mm 0; margin-top: 1mm; text-transform: uppercase; }
    .barcode { border-collapse: collapse; margin-left: auto; height: 7mm; }
    .barcode td { background: #0f172a; padding: 0; }
    .meta { text-align: right; font-size: 6.5px; font-weight: bold; line-height: 1.6; }
    .towhom { font-size: 8px; font-weight: bold; margin: 3mm 0 1mm; }
    .back-text { font-size: 6.8px; line-height: 1.45; width: 100mm; }
    .back-url { font-size: 8px; font-weight: bold; margin-top: 1.5mm; }
    .back-sign { width: 100%; margin-top: 3mm; }
    .footer { margin-top: 3mm; font-size: 7px; color: #64748b; border-top: 0.3mm solid #e2e8f0; padding-top: 1.5mm; }
  </style>
</head>
<body>
@php
  $cardYear = \App\Support\MasterSettings::get('card.display_year', $record->accreditation_year ?: (int) date('Y'));
  $idNumber = $record->id_number ?: ($record->passport_number ?: '');
  $org = $card['organisation'] ?: 'Freelance';
  $bars = str_split(preg_replace('/[^0-9A-Z]/i', '', (string) $card['number']) ?: '1812JE000026');
@endphp

<div class="doc-head">
  <table>
    <tr>
      <td style="width:14mm;">@if($logo)<img src="{{ $logo }}" style="height:11mm;" alt="ZMC">@endif</td>
      <td>
        <div class="org">Zimbabwe Media Commission</div>
        <div class="sub">Digital ID / Media Card · Generated {{ $generatedAt->format('d F Y H:i') }}</div>
      </td>
    </tr>
  </table>
</div>

{{-- ============================ FRONT ============================ --}}
<div class="card-label">Card front</div>
<div class="card">
  <div class="card-inner">
    <div class="card-head">
      <table>
        <tr>
          <td>
            <div class="brand">Zimbabwe Media Commission</div>
            <div class="brand-sub">Republic of Zimbabwe</div>
          </td>
          <td style="text-align:right; vertical-align:bottom;">
            <span style="font-size:8px; font-weight:bold; color:#1b7a3c;">MEDIA CARD {{ $cardYear }}</span>
          </td>
        </tr>
      </table>
    </div>

    <div class="card-title">Media Card {{ $cardYear }}</div>
    <div style="text-align:center; margin-bottom:2.5mm;">
      <span class="badge">{{ strtoupper($card['category'] ?: 'Media') }} MEDIA</span>
    </div>

    <table class="details">
      <tr>
        <td class="photo-cell">
          <div class="photo-box">
            @if($card['photoUrl'])
              <img src="{{ $card['photoUrl'] }}" alt="Photo">
            @else
              <div class="photo-initials">{{ $card['initials'] }}</div>
            @endif
          </div>
          <div class="photo-label">Accredited Media</div>
        </td>
        <td style="padding-left:4mm;">
          <div style="font-size:14px; font-weight:bold; text-transform:uppercase; line-height:1.1; margin-bottom:2mm;">{{ $card['name'] }}</div>
          <table class="fields">
            <tr><td class="k">I.D. No</td><td class="v">{{ $idNumber ?: '—' }}</td></tr>
            <tr><td class="k">Organisation</td><td class="v">{{ $org }}</td></tr>
            <tr><td class="k">Category</td><td class="v">{{ $card['categoryCode'] ?: ($card['category'] ?: '—') }}</td></tr>
            <tr><td class="k">Validity</td><td class="v">{{ $card['issued'] ?: '—' }} to {{ $card['expires'] ?: '—' }}</td></tr>
          </table>
        </td>
      </tr>
    </table>

    <table class="bottom">
      <tr>
        <td style="width:45%;"><span class="badge">{{ $card['category'] ?: 'Media' }}</span></td>
        <td style="width:30%; text-align:center;"><span class="number">{{ $card['number'] }}</span></td>
        <td style="width:25%;">
          <div class="sign">
            <div class="sig">ZMC</div>
            <div class="cap">Issuing Authority</div>
          </div>
        </td>
      </tr>
    </table>
    <div class="band"></div>
  </div>
</div>

{{-- ============================ BACK ============================ --}}
<div class="card-label">Card back</div>
<div class="card">
  <div class="card-inner">
    <div class="card-head">
      <table>
        <tr>
          <td>
            <div class="brand">Zimbabwe Media Commission</div>
            <div class="brand-sub">Republic of Zimbabwe</div>
          </td>
          <td style="text-align:right; vertical-align:top;">
            <div class="tagline">ZMC - promoting ethical and professional conduct by all media practitioners</div>
          </td>
        </tr>
      </table>
      <div style="text-align:center; border-top:0.2mm solid #c9a227; margin-top:1.5mm; padding-top:1.5mm;">
        <span style="font-size:7px; letter-spacing:2px; color:#1b7a3c; font-weight:bold; text-transform:uppercase;">Media Accreditation Card {{ $cardYear }}</span>
        <span class="badge" style="margin-left:3mm;">{{ strtoupper($card['category'] ?: 'Media') }} MEDIA</span>
      </div>
    </div>

    <table style="width:100%;">
      <tr>
        <td style="width:55%; vertical-align:top;">
          <div class="contact">
            {{ config('organization.registered_address') }}<br>
            Tel: {{ config('organization.public_phone') }}<br>
            Email: {{ config('organization.public_email') }}<br>
            Website: https://zmc.org.zw
          </div>
        </td>
        <td style="width:45%; text-align:right; vertical-align:top;">
          <div class="qr-box" style="margin-left:auto;">
            @if($card['qr'])<img src="{{ $card['qr'] }}" alt="QR">@endif
            <div class="cap">Scan to verify</div>
          </div>
        </td>
      </tr>
      <tr>
        <td></td>
        <td style="text-align:right; padding-top:2mm;">
          <table class="barcode">
            <tr>
              @foreach($bars as $ch)
                @php $w = (is_numeric($ch) ? (int) $ch : ord($ch) % 9) + 1; @endphp
                <td style="width:{{ $w * 0.5 }}mm;"></td>
                <td style="width:0.4mm; background:#ffffff;"></td>
              @endforeach
            </tr>
          </table>
          <div class="meta">
            CARD NO: {{ $card['number'] }}<br>
            EXPIRY DATE: {{ strtoupper($card['expires'] ?: '') }}
          </div>
        </td>
      </tr>
    </table>

    <div class="towhom">To Whom It May Concern</div>
    <div class="back-text">
      The holder of this card is accredited with the Zimbabwe Media Commission for the duration shown.
      Please accord him/her every assistance in the discharge of his/her duties.
    </div>
    <div class="back-url">https://zmc.org.zw</div>

    <table class="back-sign">
      <tr>
        <td></td>
        <td style="width:45mm;">
          <div class="sign">
            <div class="sig">ZMC</div>
            <div class="cap">Executive Secretary</div>
          </div>
        </td>
      </tr>
    </table>
    <div class="band"></div>
  </div>
</div>

<div class="footer">
  Zimbabwe Media Commission · {{ config('organization.head_office_address') }} · {{ config('organization.public_email') }}
  · This card remains the property of ZMC.
</div>
</body>
</html>
