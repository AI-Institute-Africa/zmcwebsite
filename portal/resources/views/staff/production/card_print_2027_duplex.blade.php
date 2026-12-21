<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Media Card 2027 - {{ $application->reference }}</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700;800;900&display=swap" rel="stylesheet">
  @include('staff.production.partials.card_2027_styles')
</head>
<body class="rotate-back">
  <div class="print-instructions">For a back-to-back card, choose double-sided printing, flip on short edge, and print at 100% / actual size. The back side is already rotated 180&deg; for the card printer; untick the box below only if it prints upside down.</div>
  @include('staff.production.partials.card_2027_toolbar')
  <div class="print-container">
    @include('staff.production.partials.card_2027_pages')
  </div>
  @include('staff.production.partials.card_2027_print_script')
</body>
</html>
