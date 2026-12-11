<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verification Code | ZMC Portal</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;800&display=swap" rel="stylesheet">
    <style>
        :root{--bg:#f8fafc;--card:#fff;--border:#e2e8f0;--muted:#64748b;--text:#0f172a;--accent:#facc15;--primary:#1a1a1a}
        @media (prefers-color-scheme:dark){:root{--bg:#0b0f17;--card:#141a26;--border:#2a3446;--muted:#94a3b8;--text:#f1f5f9;--primary:#facc15}}
        *{box-sizing:border-box}
        body{margin:0;font-family:Inter,sans-serif;background:var(--bg);color:var(--text);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px}
        .card{width:100%;max-width:440px;background:var(--card);border:1px solid var(--border);border-radius:16px;padding:36px;text-align:center}
        h1{margin:0 0 8px;font-size:22px;font-weight:800}
        p{color:var(--muted);font-size:13px;line-height:1.6;margin:0 0 20px}
        p strong{color:var(--text)}
        .box{margin-bottom:16px;padding:12px 14px;border-radius:12px;font-size:13px;font-weight:600;text-align:left}
        .err{background:#fff1f2;border:1px solid #fecaca;color:#991b1b}
        .ok{background:#f0fdf4;border:1px solid #bbf7d0;color:#166534}
        .digits{display:flex;gap:8px;justify-content:center;margin-bottom:22px}
        .digits input{width:46px;height:54px;text-align:center;font-size:22px;font-weight:800;border:2px solid var(--border);border-radius:12px;background:var(--card);color:var(--text)}
        .digits input:focus{outline:none;border-color:var(--accent);box-shadow:0 0 0 4px rgba(250,204,21,.2)}
        .btn{width:100%;height:48px;border:2px solid var(--accent);border-radius:12px;background:var(--accent);color:#1a1a1a;font-weight:800;font-size:15px;cursor:pointer}
        .link{background:none;border:0;padding:0;color:var(--text);font-weight:800;font-size:13px;cursor:pointer;font-family:inherit;text-decoration:underline}
        a.back{display:block;margin-top:14px;font-size:13px;color:var(--muted);text-decoration:none}
        @media (max-width:480px){body{padding:12px}.card{padding:24px 18px}.digits{gap:6px}.digits input{width:42px;height:52px;font-size:20px}.btn{min-height:48px;font-size:16px}}
    </style>
    @include('layouts.favicon')
</head>
<body>
<main class="card">
    <a class="back" href="{{ route('login') }}" style="margin:0 0 12px;text-align:left">&larr; Back to sign in</a>
    <h1>Enter verification code</h1>
    <p>We sent a 6-digit code {{ $channel === 'phone' ? 'by SMS/WhatsApp to' : 'to' }}<br><strong>{{ $destination }}</strong>.<br>It expires in 10 minutes.</p>

    @if ($errors->any())<div class="box err" role="alert">{{ $errors->first() }}</div>@endif
    @if (session('success'))<div class="box ok" role="status">{{ session('success') }}</div>@endif

    <form method="POST" action="{{ route('applicant.otp.verify') }}" id="otpForm">
        @csrf
        <input type="hidden" name="otp" id="otpHidden">
        <div class="digits">
            @for ($i = 0; $i < 6; $i++)
                <input type="text" maxlength="1" class="d" inputmode="numeric" pattern="[0-9]" autocomplete="{{ $i === 0 ? 'one-time-code' : 'off' }}" aria-label="Digit {{ $i + 1 }}" @if($i === 0) autofocus @endif>
            @endfor
        </div>
        <button type="submit" class="btn">Verify &amp; sign in</button>
    </form>

    <form method="POST" action="{{ route('applicant.otp.resend') }}" style="margin-top:18px">
        @csrf
        <span style="font-size:13px;color:var(--muted)">Didn't get it?</span>
        <button type="submit" class="link">Resend code</button>
    </form>
    <a class="back" href="{{ route('login') }}">&larr; Back to sign in</a>
</main>
<script>
(function(){
    var ds=[].slice.call(document.querySelectorAll('.d')),h=document.getElementById('otpHidden'),f=document.getElementById('otpForm'),sent=false;
    function collect(){h.value=ds.map(function(d){return d.value}).join('');return h.value}
    function go(){if(!sent&&collect().length===6){sent=true;f.submit()}}
    ds.forEach(function(d,i){
        d.addEventListener('input',function(){d.value=d.value.replace(/\D/g,'');if(d.value&&i<5)ds[i+1].focus();go()});
        d.addEventListener('keydown',function(e){if(e.key==='Backspace'&&!d.value&&i>0){ds[i-1].focus();ds[i-1].value=''}});
        d.addEventListener('paste',function(e){e.preventDefault();var t=(e.clipboardData||window.clipboardData).getData('text').replace(/\D/g,'').slice(0,6);t.split('').forEach(function(c,k){ds[k].value=c});go()});
    });
    f.addEventListener('submit',function(){collect()});
})();
</script>
</body>
</html>
