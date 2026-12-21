<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Media Cards 2027 - {{ count($cards) }} cards</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700;800;900&display=swap" rel="stylesheet">
  @include('staff.production.partials.card_2027_styles')
</head>
<body class="rotate-back">
  <div class="print-instructions">
    Printing {{ count($cards) }} approved card{{ count($cards) === 1 ? '' : 's' }}, front then back for each card. Choose your card printer, print at 100% / actual size.
    @if(($remaining ?? 0) > 0)
      <strong>{{ $remaining }} more approved card{{ $remaining === 1 ? ' is' : 's are' }} still waiting: run "Print all approved cards" again after this job.</strong>
    @endif
    The back side is already rotated 180&deg; for the card printer; untick the box below only if it prints upside down.
  </div>
  @include('staff.production.partials.card_2027_toolbar')
  <div class="print-container">
    @foreach($cards as $card)
      @include('staff.production.partials.card_2027_pages', ['application' => $card['application'], 'payload' => $card['payload']])
    @endforeach
  </div>
  @include('staff.production.partials.card_2027_print_script')
</body>
</html>
