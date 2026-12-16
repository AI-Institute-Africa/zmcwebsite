@props(['status' => null, 'compact' => false, 'next' => true])
@php
  $AS = \App\Support\ApplicationStatus::class;
  $zaSteps = $AS::TRACK_STEPS;
  $zaCur = $AS::stage($status);
  $zaReturned = $AS::isReturned($status);
  $zaClosed = $AS::isClosed($status);
  $zaIssued = $zaCur === count($zaSteps) - 1;
@endphp
<div class="za-tracker {{ $compact ? 'za-tracker--compact' : '' }}" role="group" aria-label="Application progress: {{ $AS::label($status) }}">
  <ol class="za-tracker__steps">
    @foreach($zaSteps as $i => [$zaLabel, $zaIcon])
      @php
        $zaState = $zaClosed ? 'todo'
          : ($i < $zaCur || ($zaIssued && $i === $zaCur) ? 'done' : ($i === $zaCur ? ($zaReturned ? 'alert' : 'current') : 'todo'));
      @endphp
      <li class="za-tracker__step is-{{ $zaState }}" @if($zaState === 'current' || $zaState === 'alert') aria-current="step" @endif>
        <span class="za-tracker__dot">
          <i class="{{ $zaState === 'done' ? 'ri-check-line' : ($zaState === 'alert' ? 'ri-error-warning-line' : $zaIcon) }}" aria-hidden="true"></i>
        </span>
        <span class="za-tracker__label">{{ $zaLabel }}<span class="za-sr">{{ $zaState === 'done' ? ' (done)' : ($zaState === 'current' ? ' (current step)' : ($zaState === 'alert' ? ' (needs your attention)' : '')) }}</span></span>
      </li>
    @endforeach
  </ol>
  @if($next && !$compact)
    <p class="za-tracker__next {{ $zaReturned ? 'is-alert' : '' }}"><i class="{{ $AS::icon($status) }}" aria-hidden="true"></i> <span><strong>What happens next:</strong> {{ $AS::nextStep($status) }}</span></p>
  @endif
</div>
