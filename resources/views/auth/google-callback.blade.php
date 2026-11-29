<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Autentikasi Google — PT Manufactur Dynamic Indonesia</title>
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f4f4f5;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            color: #18181b;
            padding: 20px;
        }
        .card {
            max-width: 420px;
            width: 100%;
            background: #ffffff;
            border: 1px solid #e4e4e7;
            border-radius: 18px;
            padding: 32px 26px;
            text-align: center;
            box-shadow: 0 12px 32px rgba(24, 24, 27, 0.06);
        }
        .badge {
            width: 56px;
            height: 56px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 26px;
            margin-bottom: 16px;
        }
        .badge.ok { background: #dcfce7; color: #16a34a; }
        .badge.err { background: #fee2e2; color: #dc2626; }
        h1 { font-size: 19px; margin: 0 0 8px; font-weight: 700; }
        p { font-size: 13.5px; line-height: 1.55; color: #52525b; margin: 0 0 20px; }
        .btn {
            display: inline-block;
            background: #18181b;
            color: #ffffff;
            text-decoration: none;
            padding: 11px 22px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            border: none;
            cursor: pointer;
        }
        .hint { font-size: 11.5px; color: #a1a1aa; margin-top: 14px; }
    </style>
</head>
<body>
    <div class="card">
        <div class="badge {{ $success ? 'ok' : 'err' }}">
            {{ $success ? '✓' : '✕' }}
        </div>
        <h1>{{ $title }}</h1>
        <p>{{ $message }}</p>
        <button class="btn" onclick="window.close()">Tutup Halaman Ini</button>
        <div class="hint">Silakan kembali ke aplikasi Manufaktur untuk melanjutkan.</div>
    </div>
    @if ($success)
    <script>
        setTimeout(function () {
            try { window.close(); } catch (e) {}
        }, 1800);
    </script>
    @endif
</body>
</html>
