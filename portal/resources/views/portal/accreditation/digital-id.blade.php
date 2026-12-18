@extends('layouts.portal')

@section('title', 'Digital ID')
@section('page_title', 'DIGITAL ID')

@section('content')
<style>
  /* All measurements use --u (1% of the card width) so the card scales and exports cleanly. */
  .did-wrap{max-width:1040px;margin:0 auto}
  .did-stage{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,340px),1fr));gap:24px;align-items:start;justify-items:center}
  .did-side{width:100%;max-width:540px}
  .did-label{font-size:12px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:#64748b;margin:0 0 8px 4px}
  .did-face{--u:5.4px;position:relative;width:calc(var(--u)*100);height:calc(var(--u)*63);border-radius:calc(var(--u)*2.4);overflow:hidden;background:#fff;color:#0f172a;box-shadow:0 10px 32px rgba(15,23,42,.18);border:1px solid #cfd8d3;font-family:'Montserrat','Segoe UI',Arial,sans-serif;-webkit-print-color-adjust:exact;print-color-adjust:exact;margin:0 auto}

  /* ---------- background artwork ---------- */
  .did-bg{position:absolute;inset:0;pointer-events:none;background:
      radial-gradient(115% 75% at -8% 108%,rgba(27,122,60,.10),transparent 60%),
      radial-gradient(95% 62% at 106% -8%,rgba(27,122,60,.12),transparent 56%),
      repeating-radial-gradient(140% 105% at 104% 118%,transparent 0 calc(var(--u)*3.2),rgba(148,163,184,.18) calc(var(--u)*3.2) calc(var(--u)*3.34)),
      repeating-radial-gradient(125% 95% at -8% -8%,transparent 0 calc(var(--u)*4.4),rgba(148,163,184,.12) calc(var(--u)*4.4) calc(var(--u)*4.54))}
  .did-map{position:absolute;left:calc(var(--u)*2);top:calc(var(--u)*-2);width:calc(var(--u)*36);height:calc(var(--u)*20);opacity:.5;pointer-events:none;
      background-image:radial-gradient(#7c8b9c 0.55px,transparent 0.7px);background-size:calc(var(--u)*.85) calc(var(--u)*.85);
      -webkit-mask-image:radial-gradient(ellipse at 45% 45%,#000 45%,transparent 72%);mask-image:radial-gradient(ellipse at 45% 45%,#000 45%,transparent 72%)}
  .did-corner-green{position:absolute;left:calc(var(--u)*-10);bottom:calc(var(--u)*-6);width:calc(var(--u)*48);height:calc(var(--u)*26);background:#1b7a3c;border-radius:50%;transform:rotate(-16deg);opacity:.16;pointer-events:none}
  .did-band{position:absolute;left:0;right:0;bottom:0;height:calc(var(--u)*8);border-top:calc(var(--u)*.55) solid #c9a227;z-index:1;
      background-image:repeating-linear-gradient(135deg,rgba(255,255,255,.07) 0 calc(var(--u)*1),transparent calc(var(--u)*1) calc(var(--u)*2)),linear-gradient(180deg,#14653a,#0a3f21)}
  .did-waves-bottom{position:absolute;left:-5%;right:-5%;bottom:calc(var(--u)*6);height:calc(var(--u)*9);pointer-events:none;background:
      repeating-radial-gradient(90% 120% at 50% 130%,transparent 0 calc(var(--u)*1.6),rgba(27,122,60,.10) calc(var(--u)*1.6) calc(var(--u)*1.72))}
  .did-watermark-icons{position:absolute;left:calc(var(--u)*4);bottom:calc(var(--u)*9);width:calc(var(--u)*30);height:calc(var(--u)*14);color:#94a3b8;opacity:.32;pointer-events:none;z-index:1}
  .did-watermark-icons i{position:absolute;line-height:1}
  .did-watermark-icons .ic-cam{left:calc(var(--u)*9);bottom:0;font-size:calc(var(--u)*8)}
  .did-watermark-icons .ic-mic{left:0;bottom:calc(var(--u)*1);font-size:calc(var(--u)*6)}
  .did-watermark-icons .ic-news{right:0;bottom:calc(var(--u)*1.5);font-size:calc(var(--u)*7)}

  /* ---------- header ---------- */
  .did-head{position:absolute;left:0;right:0;top:calc(var(--u)*2.8);height:calc(var(--u)*16);z-index:2}
  .did-logo{position:absolute;left:calc(var(--u)*4);top:0;width:calc(var(--u)*16.5);height:calc(var(--u)*16.5)}
  .did-logo svg{position:absolute;inset:0;width:100%;height:100%;overflow:visible}
  .did-logo img{position:absolute;left:50%;top:50%;width:calc(var(--u)*10);height:calc(var(--u)*10);transform:translate(-50%,-50%);object-fit:contain}
  .did-brand{position:absolute;left:calc(var(--u)*23);right:calc(var(--u)*18.5);top:calc(var(--u)*1.8);text-align:center;font-weight:900;font-size:calc(var(--u)*4.7);line-height:.94;letter-spacing:.005em;color:#111827;text-transform:uppercase}
  .did-brand .g{color:#1b7a3c}
  .did-flag{position:absolute;right:calc(var(--u)*4);top:calc(var(--u)*1.8);width:calc(var(--u)*14);height:calc(var(--u)*7);overflow:hidden;border:calc(var(--u)*.25) solid rgba(15,23,42,.22);box-shadow:0 0 0 calc(var(--u)*.2) rgba(255,255,255,.6)}
  .did-flag svg{display:block;width:100%;height:100%}
  .did-subtitle{position:absolute;left:0;right:0;top:calc(var(--u)*18.6);text-align:center;font-size:calc(var(--u)*2.15);letter-spacing:.24em;font-weight:700;color:#1b7a3c;text-transform:uppercase;z-index:2}
  .did-subtitle::after{content:'';display:block;width:calc(var(--u)*34);height:calc(var(--u)*.4);margin:calc(var(--u)*.8) auto 0;background:linear-gradient(90deg,transparent,#c9a227,transparent)}
  .did-badge-title{position:absolute;left:calc(var(--u)*4);top:calc(var(--u)*22.4);z-index:2;display:inline-flex;align-items:center;gap:calc(var(--u)*.8);height:calc(var(--u)*4.4);padding:0 calc(var(--u)*3);border-radius:calc(var(--u)*.8);
      background:linear-gradient(180deg,#14653a,#0b4425);border:calc(var(--u)*.32) solid #c9a227;color:#fff;font-weight:800;font-size:calc(var(--u)*1.85);letter-spacing:.09em;text-transform:uppercase;white-space:nowrap}
  .did-badge-title i{color:#f5d76e;font-size:calc(var(--u)*2.2)}

  /* ---------- front details ---------- */
  .did-main{position:absolute;left:calc(var(--u)*4);right:calc(var(--u)*4);top:calc(var(--u)*29);display:flex;gap:calc(var(--u)*4);align-items:flex-start;z-index:2}
  .did-photo-wrap{width:calc(var(--u)*23);flex:none;text-align:center}
  .did-photo-frame{width:calc(var(--u)*23);height:calc(var(--u)*23);margin:0 auto;background:linear-gradient(160deg,#f5d76e,#c9a227);padding:calc(var(--u)*.55)}
  .did-photo{width:100%;height:100%;border:calc(var(--u)*.35) solid #14532d;background:#f1f5f9;display:flex;align-items:center;justify-content:center;font-size:calc(var(--u)*6.5);font-weight:800;color:#64748b}
  img.did-photo{object-fit:cover;padding:0}
  .did-photo-label{margin-top:calc(var(--u)*.5);background:#14532d;color:#fff;font-size:calc(var(--u)*1.4);font-weight:800;letter-spacing:.06em;padding:calc(var(--u)*.45) 0}
  .did-info{flex:1;min-width:0;padding-right:calc(var(--u)*1)}
  .did-name{font-size:calc(var(--u)*4);font-weight:900;line-height:1.02;letter-spacing:.01em;text-transform:uppercase;color:#0f172a;margin:0 0 calc(var(--u)*1.4)}
  .did-row{display:flex;align-items:baseline;font-size:calc(var(--u)*2.25);line-height:1.32;margin-bottom:calc(var(--u)*.85)}
  .did-row .k{width:calc(var(--u)*23);flex:none;font-weight:900;color:#14532d;text-transform:uppercase;letter-spacing:.02em}
  .did-row .v{font-weight:700;color:#0f172a;text-transform:uppercase;overflow-wrap:anywhere}

  .did-bottom{position:absolute;left:calc(var(--u)*4);right:calc(var(--u)*4);bottom:calc(var(--u)*1.7);display:flex;align-items:center;gap:calc(var(--u)*3);z-index:3}
  .did-badge{display:inline-flex;align-items:center;gap:calc(var(--u)*.8);height:calc(var(--u)*5);padding:0 calc(var(--u)*3);border-radius:calc(var(--u)*.8);
      background:linear-gradient(180deg,#14653a,#0b4425);border:calc(var(--u)*.35) solid #c9a227;color:#fff;font-weight:800;font-size:calc(var(--u)*2.05);letter-spacing:.09em;text-transform:uppercase;white-space:nowrap}
  .did-badge i{color:#f5d76e;font-size:calc(var(--u)*2.4)}
  .did-number{font-family:'Courier New',monospace;font-weight:800;letter-spacing:.06em;font-size:calc(var(--u)*2.5);color:#fff;white-space:nowrap}
  .did-sign{margin-left:auto;text-align:center;color:#fff}
  .did-sign .sig{font-family:'Brush Script MT','Segoe Script',cursive;font-size:calc(var(--u)*3.2);line-height:1;color:#fff;transform:rotate(-4deg)}
  .did-sign .cap{margin-top:calc(var(--u)*.2);padding-top:calc(var(--u)*.4);border-top:1px solid rgba(255,255,255,.6);font-size:calc(var(--u)*1.1);font-weight:700;letter-spacing:.07em;text-transform:uppercase;color:#e2e8f0}

  /* ---------- back ---------- */
  .did-tagline{position:absolute;right:calc(var(--u)*4);top:calc(var(--u)*3.6);width:calc(var(--u)*33);text-align:center;font-weight:700;font-size:calc(var(--u)*1.95);line-height:1.28;color:#8a6a12;z-index:2}
  .did-back-body{position:absolute;left:calc(var(--u)*4);right:calc(var(--u)*4);top:calc(var(--u)*26);bottom:calc(var(--u)*10);z-index:2}
  .did-contact{font-size:calc(var(--u)*1.75);line-height:1.55;color:#0f172a;margin-bottom:calc(var(--u)*2.2)}
  .did-towhom{font-weight:900;font-size:calc(var(--u)*2.4);margin:0 0 calc(var(--u)*.6)}
  .did-back-text{font-size:calc(var(--u)*1.65);line-height:1.42;color:#1e293b;margin:0 0 calc(var(--u)*1);width:calc(var(--u)*57)}
  .did-back-url{font-weight:900;font-size:calc(var(--u)*2.15);color:#0f172a}
  .did-qr-box{position:absolute;right:calc(var(--u)*1);top:0;width:calc(var(--u)*23);border:calc(var(--u)*.55) solid #c9a227;border-radius:calc(var(--u)*1.2);padding:calc(var(--u)*1);background:#fff;text-align:center}
  .did-qr-box img{width:100%;display:block}
  .did-qr-box span{display:block;margin-top:calc(var(--u)*.5);background:#c9a227;color:#fff;font-size:calc(var(--u)*1.25);font-weight:800;letter-spacing:.05em;padding:calc(var(--u)*.3) 0;text-transform:uppercase}
  .did-barcode{display:flex;align-items:stretch;gap:calc(var(--u)*.16);height:calc(var(--u)*3.6);margin:calc(var(--u)*2) 0 calc(var(--u)*.6);justify-content:flex-end}
  .did-barcode span{background:#0f172a;display:block}
  .did-meta{text-align:right;font-size:calc(var(--u)*1.5);font-weight:700;line-height:1.5;color:#0f172a}
  .did-back-sign{position:absolute;right:calc(var(--u)*1);bottom:0;width:calc(var(--u)*32);text-align:center}
  .did-back-sign .sig{font-family:'Brush Script MT','Segoe Script',cursive;font-size:calc(var(--u)*3.3);line-height:1;color:#0f172a;transform:rotate(-4deg)}
  .did-back-sign .cap{margin-top:calc(var(--u)*.3);padding-top:calc(var(--u)*.4);border-top:1px solid #94a3b8;font-size:calc(var(--u)*1.1);font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#475569}
  .did-back-flag{position:absolute;right:calc(var(--u)*35);bottom:calc(var(--u)*.4);width:calc(var(--u)*13);height:calc(var(--u)*6.5);border:calc(var(--u)*.25) solid rgba(15,23,42,.24);overflow:hidden}
  .did-back-flag svg{display:block;width:100%;height:100%}

  .did-actions{display:flex;flex-wrap:wrap;gap:10px;justify-content:center;margin-top:22px}
  .did-actions .btn{min-height:44px;display:inline-flex;align-items:center;gap:6px}
  .did-note{max-width:640px;margin:16px auto 0;text-align:center;font-size:12px;color:#64748b}
  .did-export-stage{position:fixed;left:-99999px;top:0}
  .did-export-stage .did-face{--u:10.8px;box-shadow:none;border:0;border-radius:0}

  [data-bs-theme="dark"] .did-label,[data-bs-theme="dark"] .did-note{color:#94a3b8}

  @media print{
    @page{size:A4 portrait;margin:12mm}
    body *{visibility:hidden}
    .did-wrap,.did-wrap *{visibility:visible}
    .did-wrap{position:absolute;left:0;top:0;width:100%;max-width:none}
    .no-print{display:none!important}
    .did-stage{display:block}
    .did-side{max-width:none;margin:0 0 10mm}
    .did-face{--u:.856mm!important;box-shadow:none;break-inside:avoid;margin:0}
  }
</style>

<style>
  .did-face.did-art-front,
  .did-face.did-art-back {
    border: 0;
    border-radius: 0;
    box-shadow: 0 10px 32px rgba(15,23,42,.18);
    background-position: center;
    background-repeat: no-repeat;
    background-size: 100% 100%;
  }
  .did-art-front .did-art-photo {
    position: absolute;
    left: 5%;
    top: 44.5%;
    width: 21.5%;
    height: 34%;
    box-sizing: border-box;
    border: 3px solid #c9a86c;
    border-radius: 4px;
    background: #fff;
    overflow: hidden;
    z-index: 3;
  }
  .did-art-front .did-art-photo img {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
  }
  .did-art-front .did-art-details {
    position: absolute;
    left: 29%;
    bottom: 20.5%;
    width: 66%;
    min-height: 31%;
    box-sizing: border-box;
    padding: 4px 6px;
    border: 1px solid rgba(17,17,17,.16);
    border-radius: 4px;
    background: rgba(255,255,255,.94);
    color: #111;
    font-family: Georgia,'Times New Roman',serif;
    font-weight: 900;
    z-index: 3;
  }
  .did-art-front .did-art-name {
    font-size: 13px;
    line-height: 1.05;
    font-weight: 1000;
    padding-bottom: 3px;
    margin-bottom: 2px;
  }
  .did-art-front .did-art-row {
    display: flex;
    align-items: baseline;
    min-height: 16px;
    font-size: 13px;
    line-height: 1.1;
    font-weight: 1000;
    white-space: nowrap;
  }
  .did-art-front .did-art-row .did-art-label {
    width: 82px;
    flex: none;
    font-weight: 900;
  }
  .did-art-front .did-art-row b {
    font-weight: 900;
  }
  .did-art-front .did-art-validity {
    font-size: 13px;
    color: #111;
    white-space: nowrap;
  }
  .did-art-front .did-art-valid-label {
    font-size: 80%;
    color: #14532d;
  }
  .did-art-front .did-art-valid-label:not(:first-child) {
    width: auto;
    margin-left: 6px;
  }
  .did-art-front .did-art-valid-range {
    color: #111;
  }
  .did-art-front .did-art-card-no {
    position: absolute;
    left: 42%;
    bottom: 4.7%;
    width: 51%;
    height: 7%;
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 4;
    color: #111;
    font-size: 13px;
    font-weight: 1000;
    white-space: nowrap;
  }
  @media print {
    .did-face.did-art-front,
    .did-face.did-art-back {
      border-radius: 0;
      box-shadow: none;
    }
    .did-art-front .did-art-photo {
      border:.55mm solid #c9a86c;
      border-radius:1mm;
      box-shadow:0 .45mm 0 -.15mm #f4d37a,0 1mm 2mm rgba(0,0,0,.12);
    }
    .did-art-front .did-art-details {
      min-height:31%;
      padding:1mm 1.2mm;
      border:.18mm solid rgba(17,17,17,.16);
      border-radius:1mm;
      background:rgba(255,255,255,.94);
      box-shadow:0 .45mm 1.2mm rgba(0,0,0,.12);
    }
    .did-art-front .did-art-name {
      font-size:2.1mm;
      line-height:1.05;
      padding-bottom:.3mm;
      margin-bottom:.5mm;
    }
    .did-art-front .did-art-row {
      min-height:0;
      font-size:2.1mm;
      line-height:1.12;
      margin-bottom:.35mm;
    }
    .did-art-front .did-art-row .did-art-label { width:14mm; }
    .did-art-front .did-art-row .did-art-valid-label:not(:first-child) {
      width:auto;
      margin-left:1mm;
    }
    .did-art-front .did-art-validity { font-size:2.1mm; }
    .did-art-front .did-art-card-no { font-size:2.1mm; }
  }
</style>

<div class="did-wrap">
  @if(!$record || empty($card))
    <div class="alert alert-info">
      <i class="ri-information-line me-1"></i>
      Your Digital ID is not available yet. It appears here as soon as your media card has been processed.
    </div>
    <a href="{{ $backUrl ?? route('accreditation.home') }}" class="btn btn-dark btn-sm">Back</a>
  @else
    @php
      $category = strtolower((string) ($card['category'] ?? ''));
      $isForeign = str_contains($category, 'foreign');
      $groupLabel = $isForeign ? 'Foreign Media' : 'Local Media';
      $groupIcon = $isForeign ? 'ri-global-line' : 'ri-movie-2-line';
      $cardYear = \App\Support\MasterSettings::get('card.display_year', $record->accreditation_year ?: (int) date('Y'));
      $holderOrg = $card['organisation'] ?: 'Freelance';
      $idNumber = $card['idNumber'] ?? '—';
      $validFrom = $card['issued'] ? \Carbon\Carbon::parse($card['issued'])->format('d M. Y') : '—';
      $validTo = $card['expires'] ? \Carbon\Carbon::parse($card['expires'])->format('d M. Y') : '—';
    @endphp

    <div class="did-stage" id="didStage">
      <div class="did-side">
        <p class="did-label no-print">{{ $groupLabel }} card · Front</p>
        <div class="did-face did-art-front" id="didFront" data-name="front"
             style="background-image:url('{{ asset($isForeign ? 'card_foreign_2027.jpg' : 'card_local_2027.jpg') }}');">
          @if($card['photoUrl'])
            <div class="did-art-photo"><img src="{{ $card['photoUrl'] }}" alt="Photo of {{ $card['name'] }}" style="object-position:{{ $card['photoPositionX'] }}% {{ $card['photoPositionY'] }}%;transform:scale({{ $card['photoZoom'] / 100 }});"></div>
          @else
            <div class="did-art-photo" style="display:flex;align-items:center;justify-content:center;color:#777;font-weight:800;">PHOTO</div>
          @endif
          <div class="did-art-details">
            <div class="did-art-name">{{ $card['name'] }}</div>
            <div class="did-art-row"><span class="did-art-label">I.D:</span><b>{{ $idNumber ?: '—' }}</b></div>
            <div class="did-art-row"><span class="did-art-label">ORG:</span><b>{{ $holderOrg }}</b></div>
            <div class="did-art-row"><span class="did-art-label">Category:</span><b>{{ $card['categoryCode'] ?: ($card['category'] ?: '—') }}</b></div>
            <div class="did-art-row did-art-validity"><span class="did-art-label did-art-valid-label">Valid From:</span><b class="did-art-valid-range">{{ $validFrom }}</b><span class="did-art-label did-art-valid-label">To:</span><b class="did-art-valid-range">{{ $validTo }}</b></div>
          </div>
          <div class="did-art-card-no">{{ $card['number'] }}</div>
        </div>
      </div>

      <div class="did-side">
        <p class="did-label no-print">{{ $groupLabel }} card · Back</p>
        <div class="did-face did-art-back" id="didBack" data-name="back"
             style="background-image:url('{{ asset('card_back_2027.jpg') }}');"></div>
      </div>
    </div>

    <div class="did-actions no-print">
      <button type="button" class="btn btn-dark" id="didPrint"><i class="ri-file-pdf-2-line"></i> Download PDF (front &amp; back)</button>
      <button type="button" class="btn btn-warning" id="didPng"><i class="ri-image-line"></i> Download images (PNG)</button>
      <a href="{{ $card['verifyUrl'] }}" target="_blank" rel="noopener" class="btn btn-outline-dark"><i class="ri-shield-check-line"></i> Public verification page</a>
      @if(!empty($forOrganisation))
        <a href="{{ $backUrl }}" class="btn btn-outline-secondary">Back to staff</a>
      @endif
    </div>
    <p class="did-note no-print">
      For the PDF choose <em>Save as PDF</em> in the print window. Anyone can scan the QR code to confirm this card is genuine on the ZMC website.
    </p>

    @if($card['expired'])
      <div class="alert alert-warning mt-3 no-print">
        This accreditation has expired. <a href="{{ $renewUrl ?? route('accreditation.renewals.index') }}">Renew it</a> to keep the Digital ID valid.
      </div>
    @endif
  @endif
</div>
@endsection

@push('scripts')
@if(!empty($card))
<script src="{{ asset('vendor/zmc/html2canvas/html2canvas.min.js') }}"></script>
<script>
  (function () {
    var faces = document.querySelectorAll('.did-face');

    // Scale the card to its container (1 unit = 1% of the card width).
    function fit() {
      faces.forEach(function (f) {
        var w = f.parentElement.clientWidth;
        if (w) f.style.setProperty('--u', (Math.min(w, 540) / 100) + 'px');
      });
    }
    fit();
    window.addEventListener('resize', fit);

    document.getElementById('didPrint').addEventListener('click', function () { window.print(); });

    // Export each face at 1080px wide as a PNG.
    document.getElementById('didPng').addEventListener('click', function () {
      var btn = this;
      if (typeof html2canvas !== 'function') { window.print(); return; }
      btn.disabled = true;
      var stage = document.createElement('div');
      stage.className = 'did-export-stage';
      document.body.appendChild(stage);
      var jobs = Array.prototype.map.call(faces, function (f) {
        var clone = f.cloneNode(true);
        clone.removeAttribute('id');
        clone.style.setProperty('--u', '10.8px');
        stage.appendChild(clone);
        return html2canvas(clone, { scale: 1, backgroundColor: '#ffffff', useCORS: true }).then(function (canvas) {
          var a = document.createElement('a');
          a.download = 'zmc-media-card-{{ preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($card['number'] ?? 'card')) }}-' + f.dataset.name + '.png';
          a.href = canvas.toDataURL('image/png');
          document.body.appendChild(a); a.click(); a.remove();
        });
      });
      Promise.all(jobs).catch(function () { alert('Could not create the images. Please use Download PDF instead.'); })
        .then(function () { stage.remove(); btn.disabled = false; });
    });
  })();
</script>
@endif
@endpush
