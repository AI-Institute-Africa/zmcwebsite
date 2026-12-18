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
    .card-art {
      width:85.6mm;
      height:53.98mm;
      position:relative;
      border:0;
      padding:0;
      background-repeat:no-repeat;
      background-position:center;
      background-size:100% 100%;
      overflow:hidden;
    }
    .card-art-front-photo {
      position:absolute;
      left:5%;
      top:44.5%;
      width:21.5%;
      height:34%;
      box-sizing:border-box;
      border:0.55mm solid #c9a86c;
      background:#fff;
      overflow:hidden;
    }
    .card-art-front-photo img { width:100%; height:100%; object-fit:cover; display:block; }
    .card-art-front-details {
      position:absolute;
      left:29%;
      bottom:20.5%;
      width:66%;
      box-sizing:border-box;
      padding:1mm 1.2mm;
      border:0.18mm solid rgba(17,17,17,.16);
      background:rgba(255,255,255,.94);
      color:#111;
      font-family:'DejaVu Serif',Georgia,serif;
      font-size:2.1mm;
      line-height:1.12;
      font-weight:900;
    }
    .card-art-front-name {
      font-size:2.1mm;
      font-weight:1000;
      margin-bottom:.5mm;
      padding-bottom:.3mm;
    }
    .card-art-row { display:flex; align-items:baseline; white-space:nowrap; margin-bottom:.35mm; font-size:2.1mm; line-height:1.12; }
    .card-art-row .card-art-label { width:14mm; flex:none; font-weight:900; }
    .card-art-row b { font-weight:900; }
    .card-art-validity { font-size:2.1mm; color:#111; }
    .card-art-valid-label { font-size:80%; color:#14532d; }
    .card-art-valid-label:not(:first-child) { width:auto; margin-left:1mm; }
    .card-art-valid-range { color:#111; }
    .card-art-card-no { position:absolute; left:42%; bottom:4.7%; width:51%; height:7%; display:flex; align-items:center; justify-content:center; font-size:2.1mm; font-weight:1000; color:#111; white-space:nowrap; }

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
  $idNumber = $card['idNumber'] ?? '—';
  $org = $card['organisation'] ?: 'Freelance';
  $validFrom = $card['issued'] ? \Carbon\Carbon::parse($card['issued'])->format('d M. Y') : '—';
  $validTo = $card['expires'] ? \Carbon\Carbon::parse($card['expires'])->format('d M. Y') : '—';
  $bars = str_split(preg_replace('/[^0-9A-Z]/i', '', (string) $card['number']) ?: '1812JE000026');
  $isForeignPdf = str_contains(strtolower((string) ($card['category'] ?? '')), 'foreign');
  $frontPdfAsset = $isForeignPdf ? 'card_foreign_2027.jpg' : 'card_local_2027.jpg';
  $frontPdfPath = public_path($frontPdfAsset);
  $backPdfPath = public_path('card_back_2027.jpg');
  $frontPdfData = extension_loaded('gd') && is_file($frontPdfPath)
    ? 'data:image/jpeg;base64,' . base64_encode(file_get_contents($frontPdfPath))
    : '';
  $backPdfData = extension_loaded('gd') && is_file($backPdfPath)
    ? 'data:image/jpeg;base64,' . base64_encode(file_get_contents($backPdfPath))
    : '';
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
<div class="card-art" style="@if($frontPdfData)background-image:url('{{ $frontPdfData }}');@else background:linear-gradient(135deg,#f8fafc,#eef7f2);border:.35mm solid #c9a86c;@endif">
  <div class="card-art-front-photo">
    @if($card['photoUrl'])
      <img src="{{ $card['photoUrl'] }}" alt="Photo" style="object-position:{{ $card['photoPositionX'] }}% {{ $card['photoPositionY'] }}%;transform:scale({{ $card['photoZoom'] / 100 }});">
    @else
      <div style="padding-top:12mm;text-align:center;color:#777;font-weight:bold;">PHOTO</div>
    @endif
  </div>
  <div class="card-art-front-details">
    <div class="card-art-front-name">{{ $card['name'] }}</div>
    <div class="card-art-row"><span class="card-art-label">I.D:</span><b>{{ $idNumber ?: '—' }}</b></div>
    <div class="card-art-row"><span class="card-art-label">ORG:</span><b>{{ $org }}</b></div>
    <div class="card-art-row"><span class="card-art-label">Category:</span><b>{{ $card['categoryCode'] ?: ($card['category'] ?: '—') }}</b></div>
    <div class="card-art-row card-art-validity"><span class="card-art-label card-art-valid-label">Valid From:</span><b class="card-art-valid-range">{{ $validFrom }}</b><span class="card-art-label card-art-valid-label">To:</span><b class="card-art-valid-range">{{ $validTo }}</b></div>
  </div>
  <div class="card-art-card-no">{{ $card['number'] }}</div>
</div>

{{-- ============================ BACK ============================ --}}
<div class="card-label">Card back</div>
<div class="card-art" style="@if($backPdfData)background-image:url('{{ $backPdfData }}');@else background:linear-gradient(135deg,#eef7f2,#f8fafc);border:.35mm solid #c9a86c;@endif"></div>

<div class="footer">
  Zimbabwe Media Commission · {{ config('organization.head_office_address') }} · {{ config('organization.public_email') }}
  · This card remains the property of ZMC.
</div>
</body>
</html>
