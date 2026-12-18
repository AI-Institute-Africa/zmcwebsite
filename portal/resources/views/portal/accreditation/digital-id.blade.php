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
      $idNumber = $record->id_number ?: ($record->passport_number ?: '');
    @endphp

    <div class="did-stage" id="didStage">
      {{-- ============================ FRONT ============================ --}}
      <div class="did-side">
        <p class="did-label no-print">{{ $groupLabel }} card · Front</p>
        <div class="did-face" id="didFront" data-name="front">
          <div class="did-bg" aria-hidden="true"></div>
          <div class="did-map" aria-hidden="true"></div>
          <div class="did-corner-green" aria-hidden="true"></div>
          <div class="did-waves-bottom" aria-hidden="true"></div>
          <div class="did-watermark-icons" aria-hidden="true">
            <i class="ri-mic-2-line ic-mic"></i>
            <i class="ri-newspaper-line ic-news"></i>
            <i class="ri-vidicon-line ic-cam"></i>
          </div>

          <div class="did-head">
            <div class="did-logo" aria-hidden="true">
              <svg viewBox="0 0 100 100">
                <defs><path id="didLogoTextF" d="M 50,50 m -40,0 a 40,40 0 1,1 80,0 a 40,40 0 1,1 -80,0"/></defs>
                <circle cx="50" cy="50" r="29" fill="#fff" stroke="#14532d" stroke-width="1"/>
                <circle cx="50" cy="50" r="29.8" fill="none" stroke="#c9a227" stroke-width=".8"/>
                <text fill="#14532d" font-size="8.1" font-weight="700" font-family="Arial, sans-serif" letter-spacing="1.1">
                  <textPath href="#didLogoTextF">ZIMBABWE MEDIA COMMISSION</textPath>
                </text>
              </svg>
              <img src="{{ asset('zmc_logo.png') }}" alt="">
            </div>
            <div class="did-brand">Zimbabwe <span class="g">Media</span><br>Commission</div>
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
          </div>

          <div class="did-subtitle">Media Card {{ $cardYear }}</div>
          <div class="did-badge-title"><i class="{{ $groupIcon }}" aria-hidden="true"></i>{{ $groupLabel }}</div>

          <div class="did-main">
            <div class="did-photo-wrap">
              <div class="did-photo-frame">
                @if($card['photoUrl'])
                  <img class="did-photo" src="{{ $card['photoUrl'] }}" alt="Photo of {{ $card['name'] }}">
                @else
                  <div class="did-photo" aria-hidden="true">{{ $card['initials'] }}</div>
                @endif
              </div>
              <div class="did-photo-label">Accredited Media</div>
            </div>
            <div class="did-info">
              <div class="did-name">{{ $card['name'] }}</div>
              <div class="did-row"><span class="k">I.D. No</span><span class="v">{{ $idNumber ?: '—' }}</span></div>
              <div class="did-row"><span class="k">Organisation</span><span class="v">{{ $holderOrg }}</span></div>
              <div class="did-row"><span class="k">Category</span><span class="v">{{ $card['categoryCode'] ?: ($card['category'] ?: '—') }}</span></div>
              <div class="did-row"><span class="k">Validity</span><span class="v">{{ $card['issued'] ?: '—' }} to {{ $card['expires'] ?: '—' }}</span></div>
            </div>
          </div>

          <div class="did-bottom">
            <div class="did-number">{{ $card['number'] }}</div>
            <div class="did-sign" aria-hidden="true">
              <div class="sig">ZMC</div>
              <div class="cap">Issuing Authority</div>
            </div>
          </div>

          <div class="did-band" aria-hidden="true"></div>
        </div>
      </div>

      {{-- ============================ BACK ============================ --}}
      <div class="did-side">
        <p class="did-label no-print">{{ $groupLabel }} card · Back</p>
        <div class="did-face" id="didBack" data-name="back">
          <div class="did-bg" aria-hidden="true"></div>
          <div class="did-corner-green" aria-hidden="true"></div>
          <div class="did-waves-bottom" aria-hidden="true"></div>

          <div class="did-head">
            <div class="did-logo" aria-hidden="true">
              <svg viewBox="0 0 100 100">
                <defs><path id="didLogoTextB" d="M 50,50 m -40,0 a 40,40 0 1,1 80,0 a 40,40 0 1,1 -80,0"/></defs>
                <circle cx="50" cy="50" r="29" fill="#fff" stroke="#14532d" stroke-width="1"/>
                <circle cx="50" cy="50" r="29.8" fill="none" stroke="#c9a227" stroke-width=".8"/>
                <text fill="#14532d" font-size="8.1" font-weight="700" font-family="Arial, sans-serif" letter-spacing="1.1">
                  <textPath href="#didLogoTextB">ZIMBABWE MEDIA COMMISSION</textPath>
                </text>
              </svg>
              <img src="{{ asset('zmc_logo.png') }}" alt="">
            </div>
            <div class="did-brand">Zimbabwe <span class="g">Media</span><br>Commission</div>
          </div>

          <div class="did-tagline">ZMC - promoting ethical and professional conduct by all media practitioners</div>
          <div class="did-subtitle">Media Accreditation Card {{ $cardYear }}</div>
          <div class="did-badge-title"><i class="{{ $groupIcon }}" aria-hidden="true"></i>{{ $groupLabel }}</div>

          <div class="did-back-body">
            <div class="did-contact">
              {{ config('organization.registered_address') }}<br>
              Tel: {{ config('organization.public_phone') }}<br>
              Email: {{ config('organization.public_email') }}<br>
              Website: https://zmc.org.zw
            </div>

            <div class="did-qr-box">
              @if($card['qr'])<img src="{{ $card['qr'] }}" alt="QR code to verify accreditation {{ $card['number'] }}">@endif
              <span>Scan to verify</span>
            </div>

            <div class="did-barcode" aria-hidden="true">
              @foreach(str_split(preg_replace('/[^0-9A-Z]/i', '', (string) $card['number']) ?: '1812JE628326') as $ch)
                @php $w = (is_numeric($ch) ? (int) $ch : ord($ch) % 9) + 1; @endphp
                <span style="width:calc(var(--u)*{{ $w * 0.12 }})"></span>
              @endforeach
            </div>
            <div class="did-meta">
              <div>MEDIA CARD NO: <b>{{ $card['number'] }}</b></div>
              <div>EXPIRY DATE: <b>{{ strtoupper($card['expires'] ?: '') }}</b></div>
            </div>

            <h4 class="did-towhom" style="margin-top:calc(var(--u)*2.2);">To Whom It May Concern</h4>
            <p class="did-back-text">
              The holder of this card is accredited with the Zimbabwe Media Commission for the duration shown.
              Please accord him/her every assistance in the discharge of his/her duties.
            </p>
            <div class="did-back-url">https://zmc.org.zw</div>

            <div class="did-back-sign" aria-hidden="true">
              <div class="sig">ZMC</div>
              <div class="cap">Executive Secretary</div>
            </div>
            <div class="did-back-flag" aria-hidden="true">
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
          </div>

          <div class="did-band" aria-hidden="true"></div>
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
