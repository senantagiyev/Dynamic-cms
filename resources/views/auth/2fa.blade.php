<!DOCTYPE html>
<html lang="az">
<head>
    <meta charset="UTF-8">
    <title>2FA Doğrulama</title>
    <style>
        body {
            font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial;
            background-color: #181818;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }
        .card {
            background: #fff;
            padding: 2rem;
            border-radius: 0.75rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 400px;
        }
        h1 {
            font-size: 1.5rem;
            font-weight: 600;
            color: #111827;
            text-align: center;
            margin-bottom: 1rem;
        }
        p {
            font-size: 0.9rem;
            color: #6b7280;
            text-align: center;
            margin-bottom: 1.5rem;
        }
        label {
            display: block;
            font-size: 0.9rem;
            font-weight: 500;
            color: #374151;
            margin-bottom: 0.5rem;
        }
        input {
            width: 100%;
            padding: 0.6rem 0.75rem;
            border: 1px solid #d1d5db;
            border-radius: 0.5rem;
            font-size: 1rem;
            outline: none;
            transition: border 0.2s, box-shadow 0.2s;
        }
        input:focus {
            border-color: #6366f1;
            box-shadow: 0 0 0 2px rgba(99,102,241,0.3);
        }
        button {
            width: 100%;
            background-color: #4f46e5;
            color: #fff;
            font-weight: 600;
            padding: 0.75rem;
            border: none;
            border-radius: 0.5rem;
            margin-top: 1rem;
            cursor: pointer;
            transition: background 0.2s;
        }
        button:hover {
            background-color: #4338ca;
        }
        .error {
            color: #dc2626;
            font-size: 0.85rem;
            margin-top: 0.5rem;
        }
    </style>
</head>
<body>
    <div class="card">
        <h1>İki Faktorlu Doğrulama</h1>
        <p>Zəhmət olmasa Google Authenticator tətbiqindən kodu daxil edin</p>

        <form method="POST" action="{{ route('2fa.verify') }}">
            @csrf
            <label for="code">Google Authenticator kodu</label>
            <input type="text" name="code" id="code" required autofocus>

            @if ($errors->any())
                <div class="error">{{ $errors->first('code') }}</div>
            @endif

            <button type="submit">Təsdiqlə</button>
        </form>
    </div>
</body>
</html>
