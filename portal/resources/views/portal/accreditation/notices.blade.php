@extends('layouts.portal')

@section('title', 'Notices & Events')
@section('page_title', 'Notices & Events')

@section('content')
@php
  $W = \App\Support\WebsiteContent::class;
  $notices = $notices ?? collect();
  $events = $events ?? collect();
  $now = now();
@endphp

<style>
  .ne-wrap{color:#334155}
  .ne-head{display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:12px;margin-bottom:18px}
  .ne-head h1{font-size:22px;font-weight:800;color:#0f172a;margin:0}
  .ne-head p{font-size:13px;color:#64748b;margin:4px 0 0}
  .ne-tabs{display:inline-flex;background:#f1f5f9;border-radius:999px;padding:4px;gap:2px}
  .ne-tab{border:0;background:transparent;border-radius:999px;padding:8px 18px;font-size:13px;font-weight:700;color:#475569;min-height:40px}
  .ne-tab[aria-selected="true"]{background:#111;color:#facc15;box-shadow:0 1px 6px rgba(0,0,0,.2)}
  .ne-tab:focus-visible{outline:2px solid #facc15;outline-offset:2px}
  .ne-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:16px}
  .ne-card{background:#fff;border:1px solid #e2e8f0;border-radius:16px;overflow:hidden;display:flex;flex-direction:column;box-shadow:0 2px 12px rgba(15,23,42,.05);transition:box-shadow .2s ease,border-color .2s ease}
  .ne-card:hover{box-shadow:0 8px 26px rgba(15,23,42,.1);border-color:#cbd5e1}
  .ne-media{position:relative;aspect-ratio:16/9;background:linear-gradient(135deg,#1a1a1a,#3a3a3a);display:flex;align-items:center;justify-content:center;color:#facc15;font-size:38px}
  .ne-media img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
  .ne-date{position:absolute;left:12px;top:12px;background:#fff;border-radius:12px;padding:6px 10px;text-align:center;line-height:1.1;box-shadow:0 2px 10px rgba(0,0,0,.2);min-width:52px}
  .ne-date b{display:block;font-size:20px;color:#0f172a}
  .ne-date span{font-size:11px;font-weight:700;text-transform:uppercase;color:#b45309;letter-spacing:.05em}
  .ne-body{padding:16px;display:flex;flex-direction:column;gap:8px;flex:1}
  .ne-chips{display:flex;flex-wrap:wrap;gap:6px}
  .ne-chip{font-size:11px;font-weight:700;border-radius:999px;padding:3px 10px;background:#f1f5f9;color:#475569}
  .ne-chip.gold{background:#fef3c7;color:#92400e}.ne-chip.green{background:#dcfce7;color:#166534}.ne-chip.red{background:#fee2e2;color:#991b1b}
  .ne-title{font-size:16px;font-weight:800;color:#0f172a;margin:0;line-height:1.3;text-transform:none}
  .ne-meta{font-size:12px;color:#64748b;display:flex;flex-direction:column;gap:2px}
  .ne-meta i{margin-right:4px;color:#b45309}
  .ne-text{font-size:13px;line-height:1.55;color:#475569;margin:0}
  .ne-foot{padding:0 16px 16px}
  .ne-link{display:inline-flex;align-items:center;gap:6px;font-size:13px;font-weight:700;color:#111;background:#facc15;border-radius:10px;padding:9px 14px;text-decoration:none;min-height:40px}
  .ne-link:hover{background:#eab308;color:#111}
  .ne-link:focus-visible{outline:2px solid #111;outline-offset:2px}
  .ne-empty{border:2px dashed #e2e8f0;border-radius:16px;padding:40px 16px;text-align:center;color:#64748b}
  .ne-empty i{font-size:34px;color:#cbd5e1;display:block;margin-bottom:6px}
  [data-bs-theme="dark"] .ne-card{background:#141a26;border-color:#2a3446}
  [data-bs-theme="dark"] .ne-title,[data-bs-theme="dark"] .ne-head h1{color:#f1f5f9}
  [data-bs-theme="dark"] .ne-text{color:#cbd5e1}
  [data-bs-theme="dark"] .ne-tabs{background:#1e293b}[data-bs-theme="dark"] .ne-tab{color:#cbd5e1}
  @media (prefers-reduced-motion:reduce){.ne-card{transition:none}}
</style>

<div class="ne-wrap" id="notices-page">
  <div class="ne-head">
    <div>
      <h1>Notices &amp; Events</h1>
      <p><i class="ri-global-line me-1"></i>The same announcements and events published on the ZMC website.</p>
    </div>
    <div class="ne-tabs" role="tablist" aria-label="Show">
      <button type="button" class="ne-tab" role="tab" id="tab-notices" aria-selected="true" aria-controls="panel-notices">Notices ({{ $notices->count() }})</button>
      <button type="button" class="ne-tab" role="tab" id="tab-events" aria-selected="false" aria-controls="panel-events">Events ({{ $events->count() }})</button>
    </div>
  </div>

  {{-- ============================ NOTICES ============================ --}}
  <section id="panel-notices" role="tabpanel" aria-labelledby="tab-notices">
    @if($notices->isEmpty())
      <div class="ne-empty"><i class="ri-megaphone-line"></i>No notices at the moment.</div>
    @else
      <div class="ne-grid">
        @foreach($notices as $n)
          @php
            $img = $W::imageUrl($n->image_path);
            $text = $W::snippet($n->summary ?: $n->body, 170);
            $urgent = in_array(strtolower((string) $n->urgency_level), ['high', 'urgent', 'critical'], true);
          @endphp
          <article class="ne-card">
            <div class="ne-media" aria-hidden="{{ $img ? 'false' : 'true' }}">
              @if($img)<img src="{{ $img }}" alt="" loading="lazy">@else<i class="ri-megaphone-line"></i>@endif
              @if($n->published_at)
                <div class="ne-date"><b>{{ $n->published_at->format('d') }}</b><span>{{ $n->published_at->format('M Y') }}</span></div>
              @endif
            </div>
            <div class="ne-body">
              <div class="ne-chips">
                @if($n->notice_category)<span class="ne-chip gold">{{ $n->notice_category }}</span>@endif
                @if($urgent)<span class="ne-chip red">Urgent</span>@endif
                @if($n->stick_to_top)<span class="ne-chip">Pinned</span>@endif
              </div>
              <h2 class="ne-title">{{ $n->title }}</h2>
              @if($n->reference_number)<div class="ne-meta"><span>Ref: {{ $n->reference_number }}</span></div>@endif
              @if($text !== '')<p class="ne-text">{{ $text }}</p>@endif
            </div>
            <div class="ne-foot">
              <a class="ne-link" href="{{ $W::noticeUrl($n) }}" target="_blank" rel="noopener">Read on website <i class="ri-external-link-line" aria-hidden="true"></i></a>
            </div>
          </article>
        @endforeach
      </div>
    @endif
  </section>

  {{-- ============================ EVENTS ============================ --}}
  <section id="panel-events" role="tabpanel" aria-labelledby="tab-events" hidden>
    @if($events->isEmpty())
      <div class="ne-empty"><i class="ri-calendar-event-line"></i>No events at the moment.</div>
    @else
      <div class="ne-grid">
        @foreach($events as $e)
          @php
            $img = $W::imageUrl($e->image_path);
            $text = $W::snippet($e->description, 170);
            $past = $e->starts_at && ($e->ends_at ?? $e->starts_at)->lt($now->copy()->startOfDay());
          @endphp
          <article class="ne-card">
            <div class="ne-media" aria-hidden="{{ $img ? 'false' : 'true' }}">
              @if($img)<img src="{{ $img }}" alt="" loading="lazy">@else<i class="ri-calendar-event-line"></i>@endif
              @if($e->starts_at)
                <div class="ne-date"><b>{{ $e->starts_at->format('d') }}</b><span>{{ $e->starts_at->format('M Y') }}</span></div>
              @endif
            </div>
            <div class="ne-body">
              <div class="ne-chips">
                <span class="ne-chip {{ $past ? '' : 'green' }}">{{ $past ? 'Past event' : 'Upcoming' }}</span>
              </div>
              <h2 class="ne-title">{{ $e->title }}</h2>
              <div class="ne-meta">
                @if($e->starts_at)
                  <span><i class="ri-time-line" aria-hidden="true"></i>{{ $e->starts_at->format('D, d M Y \a\t H:i') }}@if($e->ends_at) &ndash; {{ $e->ends_at->isSameDay($e->starts_at) ? $e->ends_at->format('H:i') : $e->ends_at->format('d M Y H:i') }}@endif</span>
                @endif
                @if($e->location)<span><i class="ri-map-pin-2-line" aria-hidden="true"></i>{{ $e->location }}</span>@endif
              </div>
              @if($text !== '')<p class="ne-text">{{ $text }}</p>@endif
            </div>
            <div class="ne-foot">
              <a class="ne-link" href="{{ $W::eventUrl($e) }}" target="_blank" rel="noopener">View on website <i class="ri-external-link-line" aria-hidden="true"></i></a>
            </div>
          </article>
        @endforeach
      </div>
    @endif
  </section>
</div>

<script>
  (function () {
    var tabs = document.querySelectorAll('.ne-tab');
    function show(id) {
      tabs.forEach(function (t) {
        var on = t.id === 'tab-' + id;
        t.setAttribute('aria-selected', on ? 'true' : 'false');
        document.getElementById(t.getAttribute('aria-controls')).hidden = !on;
      });
    }
    tabs.forEach(function (t) { t.addEventListener('click', function () { show(t.id.replace('tab-', '')); }); });
    if (location.hash === '#events') show('events');
  })();
</script>
@endsection
