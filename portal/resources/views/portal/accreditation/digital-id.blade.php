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
  .did-face{--u:5.4px;position:relative;width:calc(var(--u)*100);height:calc(var(--u)*63);border-radius:calc(var(--u)*3);overflow:hidden;background:#fff;color:#0f172a;box-shadow:0 10px 32px rgba(15,23,42,.18);border:1px solid #cfd8d3;font-family:'Montserrat','Segoe UI',Arial,sans-serif;-webkit-print-color-adjust:exact;print-color-adjust:exact;margin:0 auto}

  /* ---------- artwork ---------- */
  .did-waves{position:absolute;inset:0;pointer-events:none;background:
      radial-gradient(120% 75% at -5% 108%,rgba(27,122,60,.14),transparent 58%),
      radial-gradient(95% 60% at 105% -5%,rgba(27,122,60,.12),transparent 55%),
      repeating-radial-gradient(115% 85% at 96% -12%,transparent 0 calc(var(--u)*4.4),rgba(27,122,60,.09) calc(var(--u)*4.4) calc(var(--u)*4.55)),
      repeating-radial-gradient(120% 90% at 2% 112%,transparent 0 calc(var(--u)*5.2),rgba(13,60,30,.06) calc(var(--u)*5.2) calc(var(--u)*5.35))}
  .did-art{position:absolute;pointer-events:none;z-index:0}
  .did-globe{left:calc(var(--u)*-5);top:calc(var(--u)*14);width:calc(var(--u)*38);height:calc(var(--u)*37);opacity:.75}
  .did-media-icons{right:calc(var(--u)*3.2);top:calc(var(--u)*15);width:calc(var(--u)*17);height:calc(var(--u)*26);color:#b9c8c2;opacity:.85}
  .did-media-icons i{position:absolute;line-height:1}
  .did-media-icons .ic-cam{right:0;top:calc(var(--u)*1);font-size:calc(var(--u)*10.5);transform:rotate(-6deg)}
  .did-media-icons .ic-mic{left:0;top:calc(var(--u)*9);font-size:calc(var(--u)*8);transform:rotate(8deg)}
  .did-media-icons .ic-news{right:calc(var(--u)*1);top:calc(var(--u)*13);font-size:calc(var(--u)*8);transform:rotate(-11deg)}

  /* ---------- header ---------- */
  .did-head{position:absolute;left:0;right:0;top:0;height:calc(var(--u)*16);z-index:2}
  .did-logo{position:absolute;left:calc(var(--u)*2.8);top:calc(var(--u)*2.2);width:calc(var(--u)*15.5);height:calc(var(--u)*15.5)}
  .did-logo svg{position:absolute;inset:0;width:100%;height:100%;overflow:visible}
  .did-logo img{position:absolute;left:50%;top:50%;width:calc(var(--u)*8.2);height:calc(var(--u)*8.2);transform:translate(-50%,-50%);object-fit:contain}
  .did-brand{position:absolute;left:calc(var(--u)*19.5);right:calc(var(--u)*19.5);top:calc(var(--u)*3.1);text-align:center;font-weight:900;font-size:calc(var(--u)*5.05);line-height:.92;letter-spacing:.005em;color:#111827;text-transform:uppercase}
  .did-brand .g{color:#1b7a3c}
  .did-subtitle{position:absolute;left:0;right:0;top:calc(var(--u)*13.5);text-align:center;font-size:calc(var(--u)*2.3);letter-spacing:.28em;font-weight:800;color:#1b7a3c;text-transform:uppercase}
  .did-flag{position:absolute;right:calc(var(--u)*2.8);top:calc(var(--u)*2.5);width:calc(var(--u)*15.5);height:calc(var(--u)*7.75);border-radius:calc(var(--u)*.4);overflow:hidden;box-shadow:0 0 0 calc(var(--u)*.25) rgba(15,23,42,.14)}
  .did-flag svg{display:block;width:100%;height:100%}
  .did-status{position:absolute;right:calc(var(--u)*2.8);top:calc(var(--u)*11.4);font-size:calc(var(--u)*1.55);font-weight:800;letter-spacing:.08em;padding:calc(var(--u)*.35) calc(var(--u)*1.3);border-radius:999px}
  .did-ok{background:#dcfce7;color:#166534}.did-bad{background:#fee2e2;color:#991b1b}

  /* ---------- main details ---------- */
  .did-main{position:absolute;left:calc(var(--u)*4);right:calc(var(--u)*4);top:calc(var(--u)*18.2);display:flex;gap:calc(var(--u)*3);align-items:flex-start;z-index:2}
  .did-photo{width:calc(var(--u)*18.5);height:calc(var(--u)*23.5);border-radius:calc(var(--u)*1);border:calc(var(--u)*.35) solid #14532d;object-fit:cover;background:#f1f5f9;display:flex;align-items:center;justify-content:center;font-size:calc(var(--u)*6.5);font-weight:800;color:#64748b;flex:none;box-shadow:0 calc(var(--u)*.3) calc(var(--u)*1) rgba(15,23,42,.18)}
  .did-info{min-width:0;flex:1;padding-right:calc(var(--u)*16.5)}
  .did-name{font-size:calc(var(--u)*3.95);font-weight:900;line-height:1.02;margin:0 0 calc(var(--u)*.7);overflow-wrap:anywhere;text-transform:uppercase;color:#0f172a;letter-spacing:.01em}
  .did-role{font-size:calc(var(--u)*2.15);font-weight:800;color:#166534;margin-bottom:calc(var(--u)*.35);line-height:1.15}
  .did-line{font-size:calc(var(--u)*1.95);color:#475569;margin-top:calc(var(--u)*.55);line-height:1.2;overflow-wrap:anywhere}
  .did-line b{color:#0f172a}
  .did-num{font-family:'Courier New',monospace;font-weight:800;letter-spacing:.03em}
  .did-dates{display:flex;gap:calc(var(--u)*4);margin-top:calc(var(--u)*1.5)}
  .did-dates div{font-size:calc(var(--u)*1.4);color:#64748b;text-transform:uppercase;letter-spacing:.07em}
  .did-dates b{display:block;font-size:calc(var(--u)*2.1);color:#0f172a;letter-spacing:0;margin-top:calc(var(--u)*.15)}

  /* ---------- QR / micro / band ---------- */
  .did-qr{position:absolute;right:calc(var(--u)*3.4);bottom:calc(var(--u)*8.3);width:calc(var(--u)*14);height:calc(var(--u)*14);background:#fff;padding:calc(var(--u)*.55);border-radius:calc(var(--u)*.8);border:calc(var(--u)*.25) solid #14532d;z-index:3}
  .did-qr img{width:100%;height:100%;display:block}
  .did-micro{position:absolute;left:0;right:0;bottom:calc(var(--u)*6.4);height:calc(var(--u)*1.2);overflow:hidden;background:rgba(255,255,255,.55);color:rgba(20,83,45,.45);font-size:calc(var(--u)*.95);line-height:calc(var(--u)*1.2);letter-spacing:.02em;white-space:nowrap;font-weight:700;z-index:2}
  .did-band{position:absolute;left:0;right:0;bottom:0;height:calc(var(--u)*6.4);z-index:2;color:#fff;display:flex;align-items:center;justify-content:space-between;padding:0 calc(var(--u)*3.6);
      background-image:linear-gradient(180deg,rgba(255,255,255,.07),rgba(0,0,0,.12)),repeating-linear-gradient(135deg,rgba(255,255,255,.055) 0 calc(var(--u)*1),transparent calc(var(--u)*1) calc(var(--u)*2)),linear-gradient(180deg,#14653a,#0a3f21 55%,#0f5a2f)}
  .did-band::before{content:'';position:absolute;left:0;right:0;top:0;height:calc(var(--u)*.75);background:linear-gradient(90deg,#7c5d0c,#f5d76e 22%,#c9a227 50%,#f5d76e 78%,#7c5d0c)}
  .did-band span{font-size:calc(var(--u)*1.55);letter-spacing:.14em;font-weight:700;text-transform:uppercase}
  .did-band .did-serial{margin-left:calc(var(--u)*27.5)}
  .did-band code{font-family:'Courier New',monospace;color:#fde68a;font-size:calc(var(--u)*1.95);letter-spacing:.12em}
  .did-badge{position:absolute;left:calc(var(--u)*3.4);bottom:calc(var(--u)*1.35);z-index:4;display:inline-flex;align-items:center;gap:calc(var(--u)*1);height:calc(var(--u)*4.2);padding:0 calc(var(--u)*2.4);border-radius:calc(var(--u)*.8);background:linear-gradient(180deg,#14653a,#0b4425);border:calc(var(--u)*.32) solid #e6c14b;box-shadow:0 calc(var(--u)*.4) calc(var(--u)*1.1) rgba(0,0,0,.28);color:#fff;font-size:calc(var(--u)*2.05);font-weight:800;letter-spacing:.09em;text-transform:uppercase;white-space:nowrap}
  .did-badge i{font-size:calc(var(--u)*2.4);color:#f5d76e}

  /* ---------- back ---------- */
  .did-back-body{position:absolute;left:calc(var(--u)*4);right:calc(var(--u)*4);top:calc(var(--u)*18);bottom:calc(var(--u)*9);display:flex;gap:calc(var(--u)*3);z-index:2}
  .did-back-text{flex:1;min-width:0;padding-right:calc(var(--u)*15.5)}
  .did-back-title{font-size:calc(var(--u)*2.1);font-weight:900;margin:0 0 calc(var(--u)*.8);color:#14532d;text-transform:uppercase;letter-spacing:.1em}
  .did-back-text p{margin:0 0 calc(var(--u)*1.15);font-size:calc(var(--u)*1.7);line-height:1.38;color:#334155}
  .did-back-text p b{color:#0f172a}
  .did-back-qr{position:absolute;right:0;top:0;width:calc(var(--u)*14);height:calc(var(--u)*14);background:#fff;padding:calc(var(--u)*.55);border-radius:calc(var(--u)*.8);border:calc(var(--u)*.25) solid #14532d}
  .did-back-qr img{width:100%;height:100%;display:block}
  .did-scan-label{position:absolute;right:0;top:calc(var(--u)*14.7);width:calc(var(--u)*14);text-align:center;font-size:calc(var(--u)*1.05);letter-spacing:.12em;font-weight:800;color:#14532d;text-transform:uppercase}
  .did-cat-chip{position:absolute;right:calc(var(--u)*2.8);top:calc(var(--u)*11.4);display:inline-flex;align-items:center;gap:calc(var(--u)*.7);font-size:calc(var(--u)*1.45);font-weight:800;letter-spacing:.07em;padding:calc(var(--u)*.35) calc(var(--u)*1.25);border-radius:999px;background:#14532d;color:#fff;border:calc(var(--u)*.2) solid #c9a227;text-transform:uppercase;line-height:1}
  .did-cat-chip i{color:#f5d76e;font-size:calc(var(--u)*1.7)}
  .did-sign{position:absolute;left:0;bottom:calc(var(--u)*-.3);width:calc(var(--u)*24);color:#475569}
  .did-sign-line{border-bottom:calc(var(--u)*.2) solid #94a3b8;height:calc(var(--u)*3.4)}
  .did-sign span{display:block;margin-top:calc(var(--u)*.35);font-size:calc(var(--u)*1.02);font-weight:700;letter-spacing:.1em;text-transform:uppercase}
  .did-holo{position:absolute;right:0;top:calc(var(--u)*17.4);width:calc(var(--u)*14);height:calc(var(--u)*5.4);border-radius:calc(var(--u)*.8);background:linear-gradient(115deg,#fde68a,#a7f3d0,#bfdbfe,#fbcfe8,#fde68a);background-size:200% 100%;display:flex;align-items:center;justify-content:center;font-size:calc(var(--u)*1.25);font-weight:900;color:rgba(15,23,42,.65);letter-spacing:.08em;text-align:center;line-height:1.15;border:calc(var(--u)*.22) solid rgba(15,23,42,.25)}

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
      $category = strtolower((string) ($card['category'] ?? ''));
      $isForeign = str_contains($category, 'foreign');
      $groupLabel = $isForeign ? 'Foreign Media' : 'Local Media';
      $groupIcon = $isForeign ? 'ri-global-line' : 'ri-movie-2-line';
    @endphp

    <div class="did-stage" id="didStage">
      {{-- ============================ FRONT ============================ --}}
      <div class="did-side">
        <p class="did-label no-print">{{ $groupLabel }} card · Front</p>
        <div class="did-face" id="didFront" data-name="front">
          <div class="did-waves" aria-hidden="true"></div>
          <svg class="did-art did-globe" viewBox="0 0 100 120" aria-hidden="true">
            <defs>
              <pattern id="didDotsF" width="4" height="4" patternUnits="userSpaceOnUse">
                <circle cx="1.35" cy="1.35" r=".95" fill="#9aac9f"/>
              </pattern>
            </defs>
            <g fill="none" stroke="#a8b7ad" stroke-opacity=".45">
              <circle cx="48" cy="62" r="30" stroke-width=".5"/>
              <circle cx="48" cy="62" r="39" stroke-width=".45" stroke-dasharray="2 2.4"/>
              <circle cx="48" cy="62" r="49" stroke-width=".4"/>
            </g>
            <path d="M18,20 C26,12 44,6 58,10 C70,13 78,22 82,32 C86,42 82,48 76,54 C70,60 66,66 62,76 C58,86 56,98 48,108 C42,114 36,108 34,98 C31,86 28,76 24,68 C20,60 14,54 12,46 C10,38 12,26 18,20 Z" fill="url(#didDotsF)" opacity=".9"/>
            <ellipse cx="69" cy="93" rx="3.2" ry="6.5" transform="rotate(18 69 93)" fill="url(#didDotsF)" opacity=".85"/>
          </svg>
          <div class="did-media-icons" aria-hidden="true">
            <i class="ri-vidicon-line ic-cam"></i>
            <i class="ri-mic-2-line ic-mic"></i>
            <i class="ri-newspaper-line ic-news"></i>
          </div>

          <div class="did-head">
            <div class="did-logo" aria-hidden="true">
              <svg viewBox="0 0 100 100">
                <defs>
                  <path id="didLogoTextF" d="M 50,50 m -40,0 a 40,40 0 1,1 80,0 a 40,40 0 1,1 -80,0"/>
                </defs>
                <circle cx="50" cy="50" r="29" fill="#fff" stroke="#14532d" stroke-width="1"/>
                <circle cx="50" cy="50" r="29.8" fill="none" stroke="#c9a227" stroke-width=".8"/>
                <text fill="#14532d" font-size="8.1" font-weight="700" font-family="Arial, sans-serif" letter-spacing="1.1">
                  <textPath href="#didLogoTextF">ZIMBABWE MEDIA COMMISSION</textPath>
                </text>
              </svg>
              <img src="{{ asset('zmc_logo.png') }}" alt="">
            </div>

            <div class="did-brand">Zimbabwe <span class="g">Media</span><br>Commission</div>
            <div class="did-subtitle">Media Card 2027</div>

            <div class="did-flag" aria-hidden="true">
              <svg viewBox="0 0 42 21">
                <rect width="42" height="21" fill="#ffffff"/>
                <rect y="0" width="42" height="3" fill="#0c7c3f"/>
                <rect y="3" width="42" height="3" fill="#ffcf00"/>
                <rect y="6" width="42" height="3" fill="#d21034"/>
                <rect y="9" width="42" height="3" fill="#111111"/>
                <rect y="12" width="42" height="3" fill="#d21034"/>
                <rect y="15" width="42" height="3" fill="#ffcf00"/>
                <rect y="18" width="42" height="3" fill="#0c7c3f"/>
                <path d="M0,0 L14,10.5 L0,21 Z" fill="#ffffff" stroke="#111111" stroke-width=".7"/>
                <polygon points="7,6.3 8,9.2 10.9,9.4 8.6,11.1 9.6,14 7,12.4 4.4,14 5.4,11.1 3.1,9.4 6,9.2" fill="#d21034"/>
              </svg>
            </div>
            <span class="did-status {{ $card['expired'] ? 'did-bad' : 'did-ok' }}">{{ $card['expired'] ? 'EXPIRED' : 'VALID' }}</span>
          </div>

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
              <div class="did-dates">
                <div>Issued<b>{{ $card['issued'] ?? '—' }}</b></div>
                <div>Expires<b>{{ $card['expires'] ?? '—' }}</b></div>
              </div>
            </div>
          </div>

          <div class="did-qr"><img src="{{ $card['qr'] }}" alt="QR code to verify accreditation {{ $card['number'] }}"></div>
          <div class="did-micro" aria-hidden="true">{{ $micro }}</div>
          <div class="did-band">
            <span class="did-serial">Scan to verify</span>
            <code>{{ $card['securityCode'] }}</code>
          </div>
          <div class="did-badge"><i class="{{ $groupIcon }}" aria-hidden="true"></i>{{ $groupLabel }}</div>
        </div>
      </div>

      {{-- ============================ BACK ============================ --}}
      <div class="did-side">
        <p class="did-label no-print">{{ $groupLabel }} card · Back</p>
        <div class="did-face" id="didBack" data-name="back">
          <div class="did-waves" aria-hidden="true"></div>

          <div class="did-head">
            <div class="did-logo" aria-hidden="true">
              <svg viewBox="0 0 100 100">
                <defs>
                  <path id="didLogoTextB" d="M 50,50 m -40,0 a 40,40 0 1,1 80,0 a 40,40 0 1,1 -80,0"/>
                </defs>
                <circle cx="50" cy="50" r="29" fill="#fff" stroke="#14532d" stroke-width="1"/>
                <circle cx="50" cy="50" r="29.8" fill="none" stroke="#c9a227" stroke-width=".8"/>
                <text fill="#14532d" font-size="8.1" font-weight="700" font-family="Arial, sans-serif" letter-spacing="1.1">
                  <textPath href="#didLogoTextB">ZIMBABWE MEDIA COMMISSION</textPath>
                </text>
              </svg>
              <img src="{{ asset('zmc_logo.png') }}" alt="">
            </div>

            <div class="did-brand">Zimbabwe <span class="g">Media</span><br>Commission</div>
            <div class="did-subtitle">Media Card 2027</div>

            <div class="did-flag" aria-hidden="true">
              <svg viewBox="0 0 42 21">
                <rect width="42" height="21" fill="#ffffff"/>
                <rect y="0" width="42" height="3" fill="#0c7c3f"/>
                <rect y="3" width="42" height="3" fill="#ffcf00"/>
                <rect y="6" width="42" height="3" fill="#d21034"/>
                <rect y="9" width="42" height="3" fill="#111111"/>
                <rect y="12" width="42" height="3" fill="#d21034"/>
                <rect y="15" width="42" height="3" fill="#ffcf00"/>
                <rect y="18" width="42" height="3" fill="#0c7c3f"/>
                <path d="M0,0 L14,10.5 L0,21 Z" fill="#ffffff" stroke="#111111" stroke-width=".7"/>
                <polygon points="7,6.3 8,9.2 10.9,9.4 8.6,11.1 9.6,14 7,12.4 4.4,14 5.4,11.1 3.1,9.4 6,9.2" fill="#d21034"/>
              </svg>
            </div>
            <span class="did-cat-chip"><i class="{{ $groupIcon }}" aria-hidden="true"></i>{{ $groupLabel }}</span>
          </div>

          <div class="did-back-body">
            <div class="did-back-text">
              <div class="did-back-title">Conditions</div>
              <p>Property of the Zimbabwe Media Commission. Valid only for the named holder until the expiry date shown. Carry it while on duty and show it on request. Alteration or misuse is an offence.</p>
              <p><b>If found, return to:</b><br>{{ config('organization.registered_address') }}</p>
              <p>Verify: <b>{{ preg_replace('#^https?://#', '', \App\Support\WebsiteContent::websiteUrl('verify-accreditation')) }}</b></p>
              <div class="did-sign" aria-hidden="true"><div class="did-sign-line"></div><span>Holder's signature</span></div>
            </div>
            <div class="did-back-qr"><img src="{{ $card['qr'] }}" alt="QR code to verify accreditation {{ $card['number'] }}"></div>
            <div class="did-scan-label">Scan to verify</div>
            <div class="did-holo" aria-hidden="true">ZMC<br>GENUINE</div>
          </div>

          <div class="did-micro" aria-hidden="true">{{ $micro }}</div>
          <div class="did-band">
            <span>Serial {{ $card['serial'] }}</span>
            <code>{{ $card['securityCode'] }}</code>
          </div>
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
