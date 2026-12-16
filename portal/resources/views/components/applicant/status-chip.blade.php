@props(['status' => null])
{{-- Applicant status chip: colour + icon + words, so status is never colour-only. --}}
<span class="zmc-chip zmc-chip--{{ \App\Support\ApplicationStatus::tone($status) }}" title="{{ \App\Support\ApplicationStatus::detail($status) }}">
  <i class="{{ \App\Support\ApplicationStatus::icon($status) }}" aria-hidden="true"></i>
  {{ \App\Support\ApplicationStatus::label($status) }}
</span>
