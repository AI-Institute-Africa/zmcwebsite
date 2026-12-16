@props(['title', 'subtitle' => null, 'icon' => null, 'crumbs' => []])
{{-- One consistent page heading for applicant pages. Actions go in the default slot. --}}
<header class="za-pagehead">
  <div class="za-pagehead__text">
    @if(count($crumbs))
      <nav class="za-crumbs" aria-label="Breadcrumb">
        <ol>
          @foreach($crumbs as $label => $url)
            <li>@if($url)<a href="{{ $url }}">{{ $label }}</a>@else<span aria-current="page">{{ $label }}</span>@endif</li>
          @endforeach
        </ol>
      </nav>
    @endif
    <h1 class="za-pagehead__title">@if($icon)<i class="{{ $icon }}" aria-hidden="true"></i>@endif {{ $title }}</h1>
    @if($subtitle)<p class="za-pagehead__sub">{{ $subtitle }}</p>@endif
  </div>
  @if(trim((string) $slot) !== '')
    <div class="za-pagehead__actions">{{ $slot }}</div>
  @endif
</header>
