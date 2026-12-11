<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verify Your Account | ZMC Portal</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;800&display=swap" rel="stylesheet">
    <style>
        :root{--bg:#f8fafc;--card:#fff;--border:#e2e8f0;--muted:#64748b;--text:#0f172a;--accent:#facc15}
        @media (prefers-color-scheme:dark){:root{--bg:#0b0f17;--card:#141a26;--border:#2a3446;--muted:#94a3b8;--text:#f1f5f9}}
        *{box-sizing:border-box}
        body{margin:0;font-family:Inter,sans-serif;background:var(--bg);color:var(--text);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px}
        .card{width:100%;max-width:460px;background:var(--card);border:1px solid var(--border);border-radius:16px;padding:36px}
        h1{margin:0 0 8px;font-size:22px;font-weight:800;text-align:center}
        p{color:var(--muted);font-size:13px;line-height:1.6;margin:0 0 20px;text-align:center}
        .opt{display:flex;gap:12px;align-items:flex-start;padding:14px;border:2px solid var(--border);border-radius:12px;margin-bottom:12px;cursor:pointer}
        .opt:has(input:checked){border-color:var(--accent)}
        .opt small{display:block;color:var(--muted);margin-top:2px}
        .err{margin-bottom:16px;padding:12px 14px;border-radius:12px;font-size:13px;font-weight:600;background:#fff1f2;border:1px solid #fecaca;color:#991b1b}
        .btn{width:100%;height:48px;border:2px solid var(--accent);border-radius:12px;background:var(--accent);color:#1a1a1a;font-weight:800;font-size:15px;cursor:pointer;margin-top:6px}
        a.back{display:block;margin-top:14px;font-size:13px;color:var(--muted);text-decoration:none;text-align:center}
        @media (max-width:480px){body{padding:12px}.card{padding:24px 18px}input,select,textarea{font-size:16px}.btn{min-height:48px;font-size:16px}}
    </style>
    @include('layouts.favicon')
</head>
<body>
<main class="card">
    <h1>Verify your account</h1>
    <p>Your account isn't verified yet. Choose where we should send a one-time code before you can continue.</p>

    @if ($errors->any())<div class="err" role="alert">{{ $errors->first() }}</div>@endif

    <form method="POST" action="{{ route('applicant.otp.send') }}">
        @csrf
        <label class="opt">
            <input type="radio" name="channel" value="email" checked>
            <span><strong>Email</strong><small>{{ $maskedEmail }}</small></span>
        </label>
        @if ($maskedPhone)
        <label class="opt">
            <input type="radio" name="channel" value="phone">
            <span><strong>Phone (SMS / WhatsApp)</strong><small>{{ $maskedPhone }}</small></span>
        </label>
        @endif
        <button type="submit" class="btn">Send code</button>
    </form>
    <a class="back" href="{{ route('login') }}">&larr; Back to sign in</a>
</main>
</body>
</html>
