<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <title>Digital ID {{ $card['number'] }}</title>
  <style>
    @page { margin: 14mm; }
    body { font-family: 'DejaVu Sans', Arial, sans-serif; color: #0f172a; font-size: 9px; }
    .doc-head { border-bottom: 0.5mm solid #14532d; padding-bottom: 2mm; margin-bottom: 3mm; }
    .doc-head table { width: 100%; }
    .doc-head .org { font-size: 14px; font-weight: bold; color: #14532d; }
    .doc-head .sub { color: #64748b; font-size: 8px; }
    .card-label { font-size: 7px; font-weight: bold; letter-spacing: 1px; text-transform: uppercase; color: #64748b; margin: 3mm 0 1mm; }
    .card { width: 85.6mm; height: 54mm; border: 0.4mm solid #14532d; overflow: hidden; background: #ffffff; }
    .card-head { background: #14532d; color: #ffffff; padding: 1.5mm 2mm; }
    .card-head table { width: 100%; }
    .card-head .org { font-size: 8px; font-weight: bold; letter-spacing: 0.4px; }
    .card-head .sub { font-size: 5px; letter-spacing: 1.3px; color: #d1fae5; text-transform: uppercase; }
    .card-head .year { font-size: 7px; color: #fde68a; font-weight: bold; }
    .card-body { padding: 2mm; }
    .card-body table { width: 100%; }
    .photo { width: 16mm; height: 20mm; border: 0.3mm solid #14532d; background: #f1f5f9; text-align: center; vertical-align: middle; font-size: 13px; font-weight: bold; color: #64748b; }
    .photo img { width: 16mm; height: 20mm; }
    .name { font-size: 8.4px; font-weight: bold; text-transform: uppercase; line-height: 1.1; }
    .role { font-size: 5.8px; color: #166534; font-weight: bold; margin-top: 0.5mm; }
    .line { font-size: 5.7px; color: #475569; margin-top: 0.7mm; line-height: 1.25; }
    .line b { color: #0f172a; }
    .qr img { width: 13mm; height: 13mm; }
    .qr-note { font-size: 4.4px; color: #64748b; text-align: center; }
    .band { background: #0f5a2f; color: #ffffff; font-size: 5px; padding: 1mm 2mm; letter-spacing: 0.4px; }
    .band code { color: #fde68a; font-weight: bold; }
    .terms { font-size: 5.1px; line-height: 1.4; color: #334155; }
    .terms b { color: #0f172a; }
    .signline { border-top: 0.25mm solid #94a3b8; width: 30mm; margin-top: 5mm; padding-top: 0.6mm; font-size: 4.6px; text-transform: uppercase; letter-spacing: 0.6px; color: #64748b; }
    .holo { margin-top: 3mm; border: 0.2mm solid #94a3b8; color: #64748b; padding: 1mm; text-align: center; font-size: 4.8px; text-transform: uppercase; letter-spacing: 0.5px; }
    .footer { margin-top: 4mm; font-size: 7px; color: #64748b; border-top: 0.3mm solid #e2e8f0; padding-top: 2mm; }
  </style>
</head>
<body>
  <div class="doc-head">
    <table>
      <tr>
        <td style="width:14mm;">@if($logo)<img src="{{ $logo }}" style="height:11mm;" alt="ZMC">@endif</td>
        <td>
          <div class="org">Zimbabwe Media Commission</div>
          <div class="sub">Digital ID / Media Practitioner Card · Generated {{ $generatedAt->format('d F Y H:i') }}</div>
        </td>
      </tr>
    </table>
  </div>

  {{-- ============================ FRONT ============================ --}}
  <div class="card-label">Card front</div>
  <div class="card">
    <div class="card-head">
      <table>
        <tr>
          <td>
            <div class="org">ZIMBABWE MEDIA COMMISSION</div>
            <div class="sub">Media Practitioner Identity Card</div>
          </td>
          <td style="text-align:right;"><span class="year">{{ $record->accreditation_year ?: $generatedAt->format('Y') }}</span></td>
        </tr>
      </table>
    </div>
    <div class="card-body">
      <table>
        <tr>
          <td style="width:17mm; vertical-align:top;">
            @if($card['photoUrl'])
              <img class="photo" src="{{ $card['photoUrl'] }}" alt="Photo">
            @else
              <div class="photo">{{ $card['initials'] }}</div>
            @endif
          </td>
          <td style="vertical-align:top; padding-left:2mm;">
            <div class="name">{{ $card['name'] }}</div>
            <div class="role">{{ $card['designation'] }}@if($card['medium']) &middot; {{ $card['medium'] }}@endif</div>
            @if($card['organisation'])<div class="line">{{ $card['organisation'] }}</div>@endif
            <div class="line">Accreditation No: <b>{{ $card['number'] }}</b></div>
            <div class="line">Category: <b>{{ $card['category'] ?: 'N/A' }}</b></div>
            <div class="line">Issued: <b>{{ $card['issued'] ?: 'N/A' }}</b> &middot; Expires: <b>{{ $card['expires'] ?: 'N/A' }}</b></div>
          </td>
          <td style="width:14mm; vertical-align:top; text-align:center;">
            @if($card['qr'])
              <div class="qr"><img src="{{ $card['qr'] }}" alt="QR"></div>
            @endif
            <div class="qr-note">Scan to verify</div>
          </td>
        </tr>
      </table>
    </div>
    <div class="band">Serial {{ $card['serial'] ?: 'N/A' }} &middot; Security <code>{{ $card['securityCode'] }}</code> &middot; {{ $card['expired'] ? 'EXPIRED' : 'VALID' }}</div>
  </div>

  {{-- ============================ BACK ============================ --}}
  <div class="card-label">Card back</div>
  <div class="card">
    <div class="card-head">
      <table>
        <tr>
          <td>
            <div class="org">ZIMBABWE MEDIA COMMISSION</div>
            <div class="sub">Conditions of use</div>
          </td>
          <td style="text-align:right;"><span class="year">ZMC</span></td>
        </tr>
      </table>
    </div>
    <div class="card-body">
      <table>
        <tr>
          <td style="width:60mm; vertical-align:top;">
            <div class="terms">
              <b>Property of the Zimbabwe Media Commission.</b> Valid only for the named holder until the expiry date shown. Carry it while on duty and show it on request. Alteration or misuse is an offence.
              <br><br>
              <b>If found, return to:</b> {{ config('organization.registered_address') }}<br>
              <b>Verify:</b> {{ preg_replace('#^https?://#', '', $card['verifyUrl']) }}
            </div>
            <div class="signline">Holder's signature</div>
          </td>
          <td style="vertical-align:top; text-align:center;">
            @if($card['qr'])
              <div class="qr"><img src="{{ $card['qr'] }}" alt="QR"></div>
            @endif
            <div class="qr-note">Scan to verify</div>
            <div class="holo">ZMC Genuine</div>
          </td>
        </tr>
      </table>
    </div>
    <div class="band">Serial {{ $card['serial'] ?: 'N/A' }} &middot; <code>{{ $card['securityCode'] }}</code></div>
  </div>

  <div class="footer">
    Zimbabwe Media Commission &middot; {{ config('organization.head_office_address') }} &middot; {{ config('organization.public_email') }}
    &middot; This card remains the property of ZMC.
  </div>
</body>
</html>
