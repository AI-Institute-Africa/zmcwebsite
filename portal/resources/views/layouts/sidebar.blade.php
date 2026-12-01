<!-- APPLICANT SIDEBAR (Media Practitioner + Media House) -->
@php
  $isAccred = request()->routeIs('accreditation.*') || str_contains(request()->path(), 'portal/accreditation');
  $isMedia  = request()->routeIs('mediahouse.*') || str_contains(request()->path(), 'media-house/registration');

  if (!$isAccred && !$isMedia) {
    $prev = url()->previous();
    if (str_contains($prev, 'media-house') || str_contains($prev, 'mediahouse')) {
      $isMedia = true;
    } elseif (str_contains($prev, 'accreditation')) {
      $isAccred = true;
    } else {
      $isMedia = true;
    }
  }

  $subTitle = $isAccred
    ? 'Media Practitioner Accreditation'
    : 'Mass Media Service Registration';
@endphp

<div class="vertical-menu" id="zmcSidebar">
  <div class="navbar-brand-box">
    <a href="{{ route('home') }}">
      <img src="{{ asset('zmc_logo_fresh_nobg.png') }}" alt="ZMC Logo">
    </a>
    <div class="logo-portal-name">
      {{ $isAccred ? 'Media Practitioner Accreditation' : 'Mass Media Service Registration' }}
    </div>
  </div>

  <ul class="sidebar-menu">

    @if($isAccred)
      <li class="{{ request()->routeIs('accreditation.home') ? 'active' : '' }}">
        <a href="{{ route('accreditation.home') }}">
          <i class="ri-home-4-line"></i><span>Dashboard</span>
        </a>
      </li>

      <li class="{{ request()->routeIs('accreditation.new') ? 'active' : '' }}">
        <a href="{{ route('accreditation.new') }}">
          <i class="ri-file-add-line"></i><span>New Accreditation</span>
        </a>
      </li>

      <li class="{{ request()->routeIs('accreditation.renewal') ? 'active' : '' }}">
        <a href="{{ route('accreditation.renewal') }}">
          <i class="ri-refresh-line"></i><span>Renewal (AP5)</span>
        </a>
      </li>

      <li class="{{ request()->routeIs('accreditation.replacement') ? 'active' : '' }}">
        <a href="{{ route('accreditation.replacement') }}">
          <i class="ri-exchange-line"></i><span>Replacement (AP5)</span>
        </a>
      </li>

      <li class="{{ request()->routeIs('accreditation.my-accreditation') ? 'active' : '' }}">
        <a href="{{ route('accreditation.my-accreditation') }}">
          <i class="ri-shield-user-line"></i><span>My Accreditation</span>
        </a>
      </li>

      <li class="{{ request()->routeIs('accreditation.digital-id') ? 'active' : '' }}">
        <a href="{{ route('accreditation.digital-id') }}">
          <i class="ri-id-card-line"></i><span>Digital ID</span>
        </a>
      </li>

      <li class="{{ request()->routeIs('accreditation.complaints') ? 'active' : '' }}">
        <a href="{{ route('accreditation.complaints') }}">
          <i class="ri-chat-1-line"></i><span>Complaints</span>
        </a>
      </li>

      <li class="{{ request()->routeIs('accreditation.payments') ? 'active' : '' }}">
        <a href="{{ route('accreditation.payments') }}">
          <i class="ri-bank-card-line"></i><span>Payment History</span>
        </a>
      </li>

      <li class="{{ request()->routeIs('accreditation.notices') ? 'active' : '' }}">
        <a href="{{ route('accreditation.notices') }}">
          <i class="ri-megaphone-line"></i><span>Notices & Events</span>
        </a>
      </li>

      <li class="{{ request()->routeIs('accreditation.downloads*') ? 'active' : '' }}">
        <a href="{{ route('accreditation.downloads') }}">
          <i class="ri-download-2-line"></i><span>Downloads</span>
        </a>
      </li>

      <li class="{{ request()->routeIs('accreditation.howto') ? 'active' : '' }}">
        <a href="{{ route('accreditation.howto') }}">
          <i class="ri-information-line"></i><span>How it Works</span>
        </a>
      </li>

      <li>
        <a href="{{ config('services.media_hub.url') }}" target="_blank" rel="noopener noreferrer">
          <i class="ri-links-line"></i><span>ZMC Media Hub</span>
        </a>
      </li>

      <li class="{{ request()->routeIs('accreditation.settings') ? 'active' : '' }}">
        <a href="{{ route('accreditation.settings') }}">
          <i class="ri-settings-3-line"></i><span>Settings</span>
        </a>
      </li>

    @elseif($isMedia)

      @php
        $currentRenewal = request()->route('renewal');
        $ap5Type = is_object($currentRenewal) ? ($currentRenewal->request_type ?? null) : null;
      @endphp

      <li class="{{ request()->routeIs('mediahouse.portal') ? 'active' : '' }}">
        <a href="{{ route('mediahouse.portal') }}">
          <i class="ri-home-4-line"></i><span>Dashboard</span>
        </a>
      </li>

      <li class="{{ request()->routeIs('mediahouse.new') ? 'active' : '' }}">
        <a href="{{ route('mediahouse.new') }}">
          <i class="ri-file-add-line"></i><span>New Registration (AP1, AP2 and AP4)</span>
        </a>
      </li>

      <li class="{{ request()->fullUrlIs(route('mediahouse.renewals.start','renewal')) || (request()->routeIs('mediahouse.renewals.*') && $ap5Type === 'renewal') ? 'active' : '' }}">
        <a href="{{ route('mediahouse.renewals.start','renewal') }}">
          <i class="ri-refresh-line"></i><span>Renewal (AP5)</span>
        </a>
      </li>

      <li class="{{ request()->fullUrlIs(route('mediahouse.renewals.start','replacement')) || (request()->routeIs('mediahouse.renewals.*') && $ap5Type === 'replacement') ? 'active' : '' }}">
        <a href="{{ route('mediahouse.renewals.start','replacement') }}">
          <i class="ri-file-copy-line"></i><span>Replacement (AP5)</span>
        </a>
      </li>

      <li class="{{ request()->routeIs('mediahouse.levy.*') ? 'active' : '' }}">
        <a href="{{ route('mediahouse.levy.index') }}">
          <i class="ri-money-dollar-circle-line"></i><span>Annual Levy (AP6)</span>
        </a>
      </li>

      <li class="{{ request()->routeIs('mediahouse.payments') ? 'active' : '' }}">
        <a href="{{ route('mediahouse.payments') }}">
          <i class="ri-bank-card-line"></i><span>Payment History</span>
        </a>
      </li>

      <li class="{{ request()->routeIs('mediahouse.notices') ? 'active' : '' }}">
        <a href="{{ route('mediahouse.notices') }}">
          <i class="ri-megaphone-line"></i><span>Notices & Events</span>
        </a>
      </li>

      <li class="{{ request()->routeIs('mediahouse.downloads*') ? 'active' : '' }}">
        <a href="{{ route('mediahouse.downloads') }}">
          <i class="ri-download-2-line"></i><span>Downloads</span>
        </a>
      </li>

      <li class="{{ request()->routeIs('mediahouse.howto') ? 'active' : '' }}">
        <a href="{{ route('mediahouse.howto') }}">
          <i class="ri-information-line"></i><span>How it Works</span>
        </a>
      </li>

      <li>
        <a href="{{ config('services.media_hub.url') }}" target="_blank" rel="noopener noreferrer">
          <i class="ri-links-line"></i><span>ZMC Media Hub</span>
        </a>
      </li>

      <li class="{{ request()->routeIs('mediahouse.settings') ? 'active' : '' }}">
        <a href="{{ route('mediahouse.settings') }}">
          <i class="ri-settings-3-line"></i><span>Settings</span>
        </a>
      </li>
    @endif

    {{-- Communication removed: messaging happens via topbar Messages --}}
  </ul>

  <div class="sidebar-user">
    <img src="https://ui-avatars.com/api/?name={{ urlencode(Auth::user()->name ?? 'User') }}&background=facc15&color=000" alt="user">
    <div style="line-height:1.1;">
      <div style="font-weight:700;font-size:11px;color:#fff;">
        {{ Auth::user()->name ?? 'User' }}
      </div>
      <div style="font-size:10px;color:rgba(255,255,255,0.7);">Applicant</div>
    </div>
  </div>
</div>
