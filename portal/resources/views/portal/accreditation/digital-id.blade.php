@extends('layouts.portal')

@section('title', 'Digital ID')
@section('page_title', 'DIGITAL ID')

@section('content')
<style>
  /* All card measurements use --u (1% of the card width) so the card scales cleanly,
     prints at credit-card size and exports as a sharp image. */
  .did-wrap{max-width:1040px;margin:0 auto}
  .did-stage{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,340px),1fr));gap:24px;align-items:start;justify-items:center}
  .did-side{width:100%;max-width:540px}
  .did-label{font-size:12px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:#64748b;margin:0 0 8px 4px}
  .did-face{--u:5.4px;position:relative;width:calc(var(--u)*100);height:calc(var(--u)*63);border-radius:calc(var(--u)*4);overflow:hidden;background:#fff;color:#0f172a;box-shadow:0 10px 32px rgba(15,23,42,.18);border:1px solid #d6dbe3;font-family:'Roboto','Segoe UI',Arial,sans-serif;-webkit-print-color-adjust:exact;print-color-adjust:exact;margin:0 auto}
  /* security: guilloche-style line pattern + diagonal fine lines */
  .did-guil{position:absolute;inset:0;opacity:.55;background:
      repeating-radial-gradient(circle at 78% 62%,transparent 0 calc(var(--u)*1.1),rgba(180,130,20,.16) calc(var(--u)*1.1) calc(var(--u)*1.2)),
      repeating-radial-gradient(circle at 18% 90%,transparent 0 calc(var(--u)*1.4),rgba(15,23,42,.07) calc(var(--u)*1.4) calc(var(--u)*1.5))}
  .did-wm{position:absolute;right:calc(var(--u)*-4);bottom:calc(var(--u)*6);font-size:calc(var(--u)*26);font-weight:900;color:rgba(250,204,21,.18);letter-spacing:calc(var(--u)*1);transform:rotate(-12deg);pointer-events:none;white-space:nowrap}
  .did-head{position:relative;background:#111;color:#facc15;height:calc(var(--u)*12);display:flex;align-items:center;justify-content:space-between;padding:0 calc(var(--u)*4)}
  .did-head strong{font-size:calc(var(--u)*3.3);letter-spacing:.06em;line-height:1.1}
  .did-head .did-sub{display:block;font-size:calc(var(--u)*1.9);letter-spacing:.14em;color:#e5e7eb;font-weight:500;margin-top:calc(var(--u)*.5)}
  .did-status{font-size:calc(var(--u)*2.2);font-weight:800;padding:calc(var(--u)*.6) calc(var(--u)*2.2);border-radius:999px}
  .did-ok{background:#dcfce7;color:#166534}.did-bad{background:#fee2e2;color:#991b1b}
  .did-gold{position:absolute;left:0;right:0;top:calc(var(--u)*12);height:calc(var(--u)*1);background:linear-gradient(90deg,#b8860b,#facc15,#b8860b)}
  .did-main{position:absolute;left:calc(var(--u)*4);top:calc(var(--u)*16.5);right:calc(var(--u)*4);display:flex;gap:calc(var(--u)*3.5)}
  .did-photo{width:calc(var(--u)*23);height:calc(var(--u)*29);border-radius:calc(var(--u)*1.2);border:calc(var(--u)*.35) solid #111;object-fit:cover;background:#f1f5f9;display:flex;align-items:center;justify-content:center;font-size:calc(var(--u)*7);font-weight:800;color:#64748b;flex:none}
  .did-info{min-width:0;flex:1}
  .did-name{font-size:calc(var(--u)*4.6);font-weight:900;line-height:1.1;margin:0 0 calc(var(--u)*1);overflow-wrap:anywhere;text-transform:uppercase}
  .did-role{font-size:calc(var(--u)*2.7);font-weight:700;margin-bottom:calc(var(--u)*.4)}
  .did-line{font-size:calc(var(--u)*2.3);color:#475569;margin-top:calc(var(--u)*.7);overflow-wrap:anywhere}
  .did-line b{color:#0f172a}
  .did-num{font-family:'Courier New',monospace;font-weight:800;letter-spacing:.04em}
  .did-qr{position:absolute;right:calc(var(--u)*4);bottom:calc(var(--u)*9.5);width:calc(var(--u)*19);height:calc(var(--u)*19);background:#fff;padding:calc(var(--u)*.6);border-radius:calc(var(--u)*1)}
  .did-qr img{width:100%;height:100%;display:block}
  .did-dates{position:absolute;left:calc(var(--u)*4);bottom:calc(var(--u)*9.5);display:flex;gap:calc(var(--u)*5)}
  .did-dates div{font-size:calc(var(--u)*1.9);color:#64748b;text-transform:uppercase;letter-spacing:.06em}
  .did-dates b{display:block;font-size:calc(var(--u)*2.8);color:#0f172a;letter-spacing:0}
  .did-foot{position:absolute;left:0;right:0;bottom:0;height:calc(var(--u)*6);background:#111;color:#facc15;display:flex;align-items:center;justify-content:space-between;padding:0 calc(var(--u)*4);font-size:calc(var(--u)*1.9);letter-spacing:.1em}
  .did-foot span{font-size:inherit}
  .did-foot code{font-family:'Courier New',monospace;color:#fff;font-size:calc(var(--u)*2);letter-spacing:.12em}
  .did-micro{position:absolute;left:0;right:0;bottom:calc(var(--u)*6);height:calc(var(--u)*1.4);overflow:hidden;background:#facc15;color:#111;font-size:calc(var(--u)*1.05);line-height:calc(var(--u)*1.4);letter-spacing:.02em;white-space:nowrap;font-weight:700}
  /* back */
  .did-back-body{position:absolute;left:calc(var(--u)*4);right:calc(var(--u)*29);top:calc(var(--u)*15.5);display:flex}
  .did-back-text{flex:1;font-size:calc(var(--u)*2.2);line-height:1.45;color:#334155;min-width:0}
  .did-back-text .did-back-title{font-size:calc(var(--u)*2.5);font-weight:800;margin:0 0 calc(var(--u)*.8);color:#0f172a;text-transform:uppercase;letter-spacing:.05em}
  .did-back-text p{margin:0 0 calc(var(--u)*1.3);font-size:inherit}
  .did-holo{position:absolute;right:calc(var(--u)*4);bottom:calc(var(--u)*30.5);width:calc(var(--u)*19);height:calc(var(--u)*8);border-radius:calc(var(--u)*1);background:linear-gradient(115deg,#fde68a,#a7f3d0,#bfdbfe,#fbcfe8,#fde68a);background-size:200% 100%;display:flex;align-items:center;justify-content:center;font-size:calc(var(--u)*1.7);font-weight:900;color:rgba(15,23,42,.65);letter-spacing:.1em;text-align:center;line-height:1.2;border:calc(var(--u)*.25) solid rgba(15,23,42,.25)}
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
    .did-label{color:#000}
    .did-face{--u:.856mm!important;box-shadow:none;break-inside:avoid;margin:0}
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
      $micro = str_repeat('ZIMBABWE MEDIA COMMISSION · ' . $card['number'] . ' · ', 14);
    @endphp

    <div class="did-stage" id="didStage">
      {{-- ============================ FRONT ============================ --}}
      <div class="did-side">
        <p class="did-label no-print">Front</p>
        <div class="did-face" id="didFront" data-name="front">
          <div class="did-guil"></div><div class="did-wm" aria-hidden="true" data-zmc-nocg>ZMC</div>
          <div class="did-head">
            <div><strong>ZIMBABWE MEDIA COMMISSION</strong><span class="did-sub">MEDIA PRACTITIONER ACCREDITATION</span></div>
            <span class="did-status {{ $card['expired'] ? 'did-bad' : 'did-ok' }}">{{ $card['expired'] ? 'EXPIRED' : 'VALID' }}</span>
          </div>
          <div class="did-gold"></div>
          <div class="did-main">
            @if($card['photoUrl'])
              <img class="did-photo" src="{{ $card['photoUrl'] }}" alt="Photo of {{ $card['name'] }}">
            @else
              <div class="did-photo" aria-hidden="true">{{ $card['initials'] }}</div>
            @endif
            <div class="did-info">
              <div class="did-name">{{ $card['name'] }}</div>
              <div class="did-role">{{ $card['designation'] }}@if($card['medium']) &middot; {{ $card['medium'] }}@endif</div>
              @if($card['organisation'])<div class="did-line">{{ $card['organisation'] }}</div>@endif
              <div class="did-line">Accreditation No: <b class="did-num">{{ $card['number'] }}</b></div>
              @if($card['category'])<div class="did-line">Category: <b>{{ $card['category'] }}</b></div>@endif
            </div>
          </div>
          <div class="did-dates">
            <div>Issued<b>{{ $card['issued'] ?? '—' }}</b></div>
            <div>Expires<b>{{ $card['expires'] ?? '—' }}</b></div>
          </div>
          <div class="did-qr"><img src="{{ $card['qr'] }}" alt="QR code to verify accreditation {{ $card['number'] }}"></div>
          <div class="did-micro" aria-hidden="true">{{ $micro }}</div>
          <div class="did-foot"><span>SCAN TO VERIFY</span><code>{{ $card['securityCode'] }}</code></div>
        </div>
      </div>

      {{-- ============================ BACK ============================ --}}
      <div class="did-side">
        <p class="did-label no-print">Back</p>
        <div class="did-face" id="didBack" data-name="back">
          <div class="did-guil"></div><div class="did-wm" aria-hidden="true" data-zmc-nocg>ZMC</div>
          <div class="did-head">
            <div><strong>ZIMBABWE MEDIA COMMISSION</strong><span class="did-sub">MEDIA PRACTITIONER ACCREDITATION</span></div>
          </div>
          <div class="did-gold"></div>
          <div class="did-back-body">
            <div class="did-back-text">
              <div class="did-back-title">Conditions</div>
              <p>Property of the Zimbabwe Media Commission. Valid only for the named holder until the expiry date shown. Carry it while on duty and show it on request. Alteration or misuse is an offence.</p>
              <p><b>If found, return to:</b><br>{{ config('organization.registered_address') }}</p>
              <p>Verify: <b>{{ preg_replace('#^https?://#', '', \App\Support\WebsiteContent::websiteUrl('verify-accreditation')) }}</b></p>
            </div>
          </div>
          <div class="did-holo" aria-hidden="true">ZMC<br>GENUINE</div>
          <div class="did-qr"><img src="{{ $card['qr'] }}" alt="QR code to verify accreditation {{ $card['number'] }}"></div>
          <div class="did-micro" aria-hidden="true">{{ $micro }}</div>
          <div class="did-foot"><span>SERIAL {{ $card['serial'] }}</span><code>{{ $card['securityCode'] }}</code></div>
        </div>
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
