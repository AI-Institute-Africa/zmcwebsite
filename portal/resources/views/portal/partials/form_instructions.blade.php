{{--
  Paper-form instruction block shared by AP2 / AP4 / AP5.
  Expects: $form ('AP2'|'AP4'|'AP5'). Wording follows the prescribed forms (Second Schedule, Section 2).
--}}
@php
  $notes = [
    'AP2' => ['Attach annexures wherever necessary.', 'Attach a certified copy of a national identity card for each director listed.'],
    'AP4' => ['Attach annexures wherever necessary.', 'Attach a certified copy of a national identity card for each director listed, the mission statement, the in-house code of ethics, the in-house code of conduct for employees (if different from the code of ethics) and the in-house style book.'],
    'AP5' => ['Attach annexures wherever necessary.', 'The Commission may ask you to submit a new application for registration, accreditation or permission if it considers the changes to the particulars in your previous or original application to be material.'],
  ][$form] ?? [];
@endphp
<div class="alert alert-info mt-3">
  <div class="fw-bold mb-1"><i class="ri-list-check-2 me-1"></i>Instructions on how to complete this form (Form {{ $form }}, Second Schedule, Section 2)</div>
  <ul class="mb-2 ps-3" style="font-size:13px;">
    @foreach($notes as $n)<li>{{ $n }}</li>@endforeach
    <li>Do not leave any question blank or unanswered: where necessary answer "Not applicable" or "Not known".</li>
    <li>All responses in this form and all annexures must be typewritten.</li>
  </ul>
  <div style="font-size:12px;">The completed application and annexures are submitted to: The Executive Secretary, Zimbabwe Media Commission, {{ config('organization.registered_address') }}. Enquiries about this form go to the Chairman at the same address.</div>
</div>
