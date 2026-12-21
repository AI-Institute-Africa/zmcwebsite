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
    <div class="card-page card-front" style="background-image:url('{{ $bgImage }}')">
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
