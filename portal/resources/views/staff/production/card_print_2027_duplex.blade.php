@php
  $fd = is_array($application->form_data) ? $application->form_data : (json_decode($application->form_data ?? '[]', true) ?: []);
  $isForeign = strtoupper((string)($payload['scope'] ?? 'LOCAL')) === 'FOREIGN';
  $bgImage = asset($isForeign ? 'card_foreign_2027.jpg' : 'card_local_2027.jpg');
  $fullName = (string)($payload['full_name'] ?? $payload['name'] ?? $application->applicant?->name ?? '—');
  $fallbackId = $isForeign
    ? data_get($fd, 'passport_no', data_get($fd, 'passport_number', data_get($fd, 'id_number', '—')))
    : data_get($fd, 'national_reg_no', data_get($fd, 'national_id', data_get($fd, 'id_number', '—')));
  $idNumber = strtoupper((string)($payload['id_number'] ?? $fallbackId));
  $organisation = (string)($payload['media_org'] ?? $payload['organisation'] ?? data_get($fd, 'employer_name', 'Freelance'));
  if ($organisation === '' || $organisation === '—') $organisation = 'Freelance';
  $category = strtoupper((string)($payload['category'] ?? $application->accreditation_category_code ?? data_get($fd, 'accreditation_category_code', '—')));
  $cardNumber = strtoupper((string)($payload['reg_no'] ?? $payload['accreditation_id'] ?? $payload['ref'] ?? $application->reference ?? '—'));
  $validFrom = !empty($payload['valid_from']) ? \Carbon\Carbon::parse($payload['valid_from'])->format('d M. Y') : '—';
  $validTo = !empty($payload['valid_to']) ? \Carbon\Carbon::parse($payload['valid_to'])->format('d M. Y') : '—';
  $photoPositionX = max(0, min(100, (int) ($payload['photo_position_x'] ?? 50)));
  $photoPositionY = max(0, min(100, (int) ($payload['photo_position_y'] ?? 50)));
  $photoZoom = max(100, min(200, (int) ($payload['photo_zoom'] ?? 100)));
  $qrImage = extension_loaded('gd') && !empty($payload['qr_value'])
    ? \App\Support\PractitionerCard::qrDataUri((string) $payload['qr_value'])
    : null;
@endphp
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Media Card 2027 - {{ $application->reference }}</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700;800;900&display=swap" rel="stylesheet">
  <style>
    *{box-sizing:border-box;margin:0;padding:0}
    @page{size:85.6mm 53.98mm;margin:0}
    html,body{width:100%;background:#fff;font-family:Georgia,"Times New Roman",serif;-webkit-print-color-adjust:exact;print-color-adjust:exact}
    .print-container{width:85.6mm}
    .card-page{position:relative;width:85.6mm;height:53.98mm;min-width:85.6mm;min-height:53.98mm;overflow:hidden;page-break-after:always;break-after:page;page-break-inside:avoid;break-inside:avoid;background:#fff}
    .card-page:last-child{page-break-after:avoid;break-after:auto}
    .card-front{background:url('{{ $bgImage }}') center center/100% 100% no-repeat;box-shadow:inset 0 0 0 .25mm #c9a86c,inset 0 0 0 .65mm rgba(255,255,255,.92),inset 0 0 0 .9mm #c9a86c}
    .front-photo{position:absolute;left:5%;top:44.5%;width:21.5%;height:34%;background:#fff;border:.55mm solid #c9a86c;border-radius:1mm;overflow:hidden;z-index:3;box-shadow:0 .45mm 0 -.15mm #f4d37a,0 1mm 2mm rgba(0,0,0,.12)}
    .front-photo img{display:block;width:100%;height:100%;object-fit:cover;background:#fff}
    .print-instructions{margin:0 auto 12px;max-width:85.6mm;color:#fff;font:14px/1.45 Arial,sans-serif;text-align:center}
    .photo-placeholder{height:100%;display:flex;align-items:center;justify-content:center;font-size:2.2mm;color:#777;font-weight:700;text-align:center}
    .front-details{position:absolute;left:29%;bottom:20.5%;width:66%;color:#101010;z-index:3;font-family:Georgia,"Times New Roman",serif;font-size:2.5mm;line-height:1.12;font-weight:900;background:rgba(255,255,255,.94);border:0.18mm solid rgba(17,17,17,.12);border-radius:1mm;padding:1.1mm 1.35mm;box-shadow:0 .45mm 1.2mm rgba(0,0,0,.12)}
    .front-row{display:flex;align-items:baseline;white-space:nowrap;margin-bottom:.7mm}
    .front-label{min-width:14mm;font-weight:1000}
    .front-value{font-weight:1000;max-width:43mm;overflow:hidden;text-overflow:ellipsis}
    .front-row.name{padding-bottom:.25mm}
    .front-valid{margin-top:.3mm;font-size:2.35mm;font-weight:1000;white-space:nowrap}
    .front-valid strong{font-weight:1000}
    /* Keep the accreditation number clear of the LOCAL/FOREIGN MEDIA badge. */
    .front-serial{position:absolute;left:42%;right:auto;bottom:4.7%;color:#111;font-size:2.45mm;font-weight:1000;letter-spacing:.12mm;z-index:4;text-shadow:none;white-space:nowrap}

    .card-back{background:url('{{ asset("card_back_2027.jpg") }}') center center/100% 100% no-repeat;border:0.35mm solid #12335b;padding:0;box-shadow:inset 0 0 0 .25mm #c9a86c,inset 0 0 0 .65mm rgba(255,255,255,.92),inset 0 0 0 .9mm #c9a86c}
    /* Cover the artwork's decorative QR with the real per-card QR. */
    .back-qr{position:absolute;left:70.8%;top:34.8%;width:17%;height:27%;background:#fff;border:.35mm solid #c9a227;border-radius:.8mm;box-sizing:border-box;padding:.6mm;z-index:6;display:flex;align-items:center;justify-content:center;overflow:hidden}
    .back-qr img{display:block;width:100%;height:100%}
    .back-top{position:relative;height:15mm;background:#000;color:#fff;display:flex;align-items:center;justify-content:space-between;padding:2.4mm 5mm 2.1mm 5mm;border-bottom:1mm solid #e0b500}
    .back-top.is-foreign{border-bottom-color:#1f6f43}
    .back-type{position:absolute;left:5mm;bottom:1.4mm;color:#fff;background:{{ $isForeign ? '#1f6f43' : '#12335b' }};border:0.25mm solid #e0b500;border-radius:1.2mm;padding:.6mm 2.2mm;font-size:2.15mm;line-height:1;font-weight:900;text-transform:uppercase;letter-spacing:.25mm}
    .back-brand{font-size:4.2mm;line-height:1.08;font-weight:900;letter-spacing:.2mm;white-space:nowrap}.back-brand span{color:#f1c40f;font-size:inherit;line-height:inherit;font-weight:inherit;letter-spacing:inherit}
    .back-tagline{max-width:43mm;text-align:right;color:#f4cd44;font-size:2.35mm;line-height:1.12;font-weight:800}
    .back-body{position:relative;height:38.6mm;padding:3.6mm 5mm;color:#16345b}
    .back-copy{width:53mm;height:auto;overflow:visible}.back-copy p{font-size:2.4mm;line-height:1.2;margin-bottom:.65mm}.back-legal{position:absolute;left:5mm;bottom:5mm;width:53mm;color:#16345b}.back-legal .concern{font-size:2.55mm;font-weight:900;margin-bottom:.8mm}.back-legal p{font-size:1.85mm;line-height:1.22;margin:0}
    .qr-box{position:absolute;right:4.4mm;top:4mm;width:22mm;height:22mm;background:#fff;border:.5mm solid #d6a900;border-radius:2.5mm;padding:1.1mm;display:flex;align-items:center;justify-content:center;overflow:hidden}.qr-box>div{width:100%;height:100%;display:flex;align-items:center;justify-content:center;overflow:hidden}.qr-box canvas,.qr-box img{display:block;width:100% !important;height:100% !important;max-width:100%;max-height:100%;object-fit:contain}.qr-label{position:absolute;right:4.7mm;top:27mm;width:21.5mm;text-align:center;font-size:2mm;line-height:1;color:#16345b;font-weight:900}
    .back-url{position:absolute;left:5mm;right:5mm;bottom:1.7mm;text-align:center;font-size:2.4mm;font-weight:900;color:#16345b}
    @media screen{body{display:flex;justify-content:center;padding:20px;background:#2c3e50}.print-container{box-shadow:0 4px 18px rgba(0,0,0,.3)}}
    @media print{
      html,body{width:85.6mm;height:auto;margin:0;padding:0;background:#fff;overflow:visible}
      .print-container{width:85.6mm;margin:0;padding:0}
      .card-page{box-shadow:none}
      .print-instructions{display:none}
    }
    /* ---- Front face polish ---- */
    .front-details{font-family:'Montserrat','Segoe UI',Arial,sans-serif;background:rgba(255,255,255,.86);border:.18mm solid rgba(201,168,108,.85);padding:1mm 1.3mm;box-shadow:0 .35mm 1mm rgba(15,23,42,.10)}
    .front-row{margin-bottom:.45mm;font-size:2.1mm;font-weight:900;color:#0f172a}
    .front-label{font-size:2.1mm;text-transform:uppercase;letter-spacing:.02mm;color:#14532d;font-weight:900;min-width:13mm}
    .front-category-label{text-transform:none}
    .front-value{font-size:2.1mm;font-weight:900;color:#0f172a}
    .front-row.name{padding-bottom:.2mm;margin-bottom:.6mm}
    .front-row.name .front-label{font-size:2.1mm;font-weight:900;line-height:1.12}
    .front-row.name .front-value{font-size:2.1mm;font-weight:900;line-height:1.12}
    .front-valid{font-size:2.1mm;font-weight:900;color:#111;white-space:nowrap;line-height:1.12}
    .front-valid-label{display:inline-block;font-size:80%;color:#14532d}
    .front-valid-label:first-child{width:13mm;min-width:13mm}
    .front-valid-label:not(:first-child){margin-left:1mm}
    .front-valid-range{color:#111}
    .front-serial{left:42%;bottom:6.2%;width:51%;height:7%;display:flex;align-items:center;justify-content:center;font-size:2.1mm}
    /* Keep the same typeface and size across all card details. */
    .front-details,
    .front-details .front-row,
    .front-details .front-label,
    .front-details .front-value,
    .front-details .front-valid,
    .front-details .front-valid-label,
    .front-details .front-valid-range,
    .front-details .front-category-label{font-family:'Montserrat','Segoe UI',Arial,sans-serif!important;font-size:2.1mm!important;line-height:1.12!important}
    .front-details{background:transparent!important;border:0!important;box-shadow:none!important;padding:0!important;bottom:26%!important}
  </style>
</head>
<body>
  <div class="print-instructions">For a back-to-back card, choose double-sided printing, flip on short edge, and print at 100% / actual size.</div>
  <div class="print-container">
    <div class="card-page card-front">
      <div class="front-photo">@if(!empty($payload['photo_url']))<img src="{{ $payload['photo_url'] }}" alt="Photo" style="object-position:{{ $photoPositionX }}% {{ $photoPositionY }}%;transform:scale({{ $photoZoom / 100 }});">@else<div class="photo-placeholder">PASSPORT<br>PHOTO</div>@endif</div>
      <div class="front-details">
        <div class="front-row name"><span class="front-label">NAME:</span><span class="front-value">{{ $fullName }}</span></div>
        <div class="front-row"><span class="front-label">I.D:</span><span class="front-value">{{ $idNumber }}</span></div>
        <div class="front-row"><span class="front-label">ORG:</span><span class="front-value">{{ $organisation }}</span></div>
        <div class="front-row"><span class="front-label front-category-label">Category:</span><span class="front-value">{{ $category }}</span></div>
        <div class="front-valid"><strong class="front-valid-label">Valid From:</strong> <span class="front-valid-range">{{ $validFrom }}</span><strong class="front-valid-label">To:</strong> <span class="front-valid-range">{{ $validTo }}</span></div>
      </div>
      <div class="front-serial">{{ $cardNumber }}</div>
    </div>
    <div class="card-page card-back">
      <div class="back-qr">@if($qrImage)<img src="{{ $qrImage }}" alt="QR code to verify this card">@endif</div>
    </div>
  </div>
  <script>
    window.addEventListener('load', function () {
      const images = Array.from(document.images);
      Promise.all(images.map(function (image) {
        if (image.complete) return Promise.resolve();
        return new Promise(function (resolve) {
          image.addEventListener('load', resolve, { once: true });
          image.addEventListener('error', resolve, { once: true });
        });
      })).finally(function () {
        setTimeout(function () {
          if (typeof window.print === 'function') window.print();
        }, 300);
      });
    });
  </script>
</body>
</html>
