<!DOCTYPE html>
<html lang="ar" dir="rtl">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>تسجيل الدخول | {{ $appSettings->company_name ?? config('app.name', 'نظام المحاسبة') }}</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css"
            integrity="sha512-xh6O/CkQoPOWDdYTDqeRdPCVd1SpvCA9XXcUnZS2FmJNp1coAFzvtCN9BmamE+4aHK8yyUHUSCcJHgXloTyT2A=="
            crossorigin="anonymous" referrerpolicy="no-referrer" />

        <style>
            *, *::before, *::after {
                box-sizing: border-box;
            }

            body {
                margin: 0;
                min-height: 100vh;
                font-family: 'Cairo', 'Segoe UI', Tahoma, sans-serif;
                direction: rtl;
                background: radial-gradient(circle at top right, #1e40af 0%, #0f172a 55%, #020617 100%);
                color: #0f172a;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 24px 16px;
                -webkit-font-smoothing: antialiased;
            }

            .auth-shell {
                width: 100%;
                max-width: 440px;
            }

            .auth-brand {
                text-align: center;
                color: #ffffff;
                margin-bottom: 22px;
            }

            .auth-brand-logo-wrap {
                width: 78px;
                height: 78px;
                margin: 0 auto 14px;
                border-radius: 20px;
                background: #ffffff;
                padding: 8px;
                display: flex;
                align-items: center;
                justify-content: center;
                box-shadow: 0 14px 30px rgba(0, 0, 0, 0.35);
            }

            .auth-brand-logo-wrap img {
                max-width: 100%;
                max-height: 100%;
                object-fit: contain;
            }

            .auth-brand-icon-wrap {
                width: 74px;
                height: 74px;
                margin: 0 auto 14px;
                border-radius: 20px;
                background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
                border: 1px solid rgba(255, 255, 255, 0.25);
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 30px;
                color: #ffffff;
                box-shadow: 0 14px 30px rgba(37, 99, 235, 0.4);
            }

            .auth-brand h1 {
                margin: 0 0 4px 0;
                font-size: 22px;
                font-weight: 800;
                color: #ffffff;
            }

            .auth-brand p {
                margin: 0;
                font-size: 13.5px;
                color: #bfdbfe;
                font-weight: 500;
            }

            .auth-card {
                background: #ffffff;
                border-radius: 18px;
                padding: 28px 28px 24px;
                box-shadow: 0 24px 60px rgba(2, 6, 23, 0.55);
                border: 1px solid rgba(226, 232, 240, 0.9);
            }

            .auth-card-title {
                margin: 0 0 18px 0;
                font-size: 18px;
                font-weight: 800;
                color: #1e3a8a;
                text-align: center;
                padding-bottom: 12px;
                border-bottom: 1px solid #e2e8f0;
            }

            .auth-field {
                margin-bottom: 16px;
            }

            .auth-field label {
                display: block;
                margin-bottom: 6px;
                font-size: 13.5px;
                font-weight: 700;
                color: #334155;
            }

            .auth-input-wrap {
                position: relative;
            }

            .auth-input-icon {
                position: absolute;
                right: 12px;
                top: 50%;
                transform: translateY(-50%);
                color: #94a3b8;
                font-size: 14px;
                pointer-events: none;
            }

            .auth-input {
                width: 100%;
                font-family: inherit;
                font-size: 14px;
                padding: 11px 38px 11px 14px;
                border: 1px solid #cbd5e1;
                border-radius: 10px;
                background: #f8fafc;
                color: #0f172a;
                transition: border-color 0.2s ease, box-shadow 0.2s ease, background-color 0.2s ease;
            }

            .auth-input.has-toggle {
                padding-left: 40px;
            }

            .auth-input:focus {
                background: #ffffff;
                border-color: #2563eb;
                box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
                outline: none;
            }

            .auth-pass-toggle {
                position: absolute;
                left: 10px;
                top: 50%;
                transform: translateY(-50%);
                background: transparent;
                border: none;
                color: #64748b;
                cursor: pointer;
                padding: 4px 6px;
                font-size: 14px;
            }

            .auth-pass-toggle:hover {
                color: #2563eb;
            }

            .auth-remember-row {
                display: flex;
                align-items: center;
                justify-content: space-between;
                margin: 12px 0 20px;
            }

            .auth-remember-label {
                display: inline-flex;
                align-items: center;
                gap: 8px;
                font-size: 13.5px;
                font-weight: 600;
                color: #475569;
                cursor: pointer;
            }

            .auth-remember-label input[type="checkbox"] {
                width: 16px;
                height: 16px;
                accent-color: #2563eb;
                cursor: pointer;
            }

            .auth-submit-btn {
                width: 100%;
                font-family: inherit;
                font-size: 15px;
                font-weight: 700;
                padding: 12px 18px;
                border: none;
                border-radius: 10px;
                background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 100%);
                color: #ffffff;
                cursor: pointer;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 8px;
                box-shadow: 0 8px 20px rgba(37, 99, 235, 0.28);
                transition: transform 0.15s ease, box-shadow 0.2s ease;
            }

            .auth-submit-btn:hover {
                background: linear-gradient(135deg, #1e3a8a 0%, #1d4ed8 100%);
                box-shadow: 0 10px 24px rgba(37, 99, 235, 0.35);
            }

            .auth-submit-btn:active {
                transform: translateY(1px);
            }

            .auth-error-list {
                margin: 6px 0 0;
                padding: 0;
                list-style: none;
                color: #dc2626;
                font-size: 12.5px;
                font-weight: 600;
            }

            .auth-status-box {
                background: #dcfce7;
                color: #166534;
                border: 1px solid #bbf7d0;
                border-radius: 8px;
                padding: 10px 12px;
                font-size: 13px;
                font-weight: 600;
                margin-bottom: 14px;
            }

            .auth-footer-note {
                text-align: center;
                margin-top: 16px;
                color: #94a3b8;
                font-size: 12px;
            }
        </style>
    </head>
    <body>
        <div class="auth-shell">
            <div class="auth-brand">
                @if (!empty($appSettings?->logo))
                    <div class="auth-brand-logo-wrap">
                        <img src="{{ asset($appSettings->logo) }}" alt="الشعار">
                    </div>
                @else
                    <div class="auth-brand-icon-wrap">
                        <i class="fa-solid fa-building-columns"></i>
                    </div>
                @endif
                <h1>{{ $appSettings->company_name ?? 'نظام إدارة المشتريات والمحاسبة' }}</h1>
                <p>بوابة الدخول الآمنة للنظام المالي والإداري</p>
            </div>

            <div class="auth-card">
                {{ $slot }}
            </div>

            <div class="auth-footer-note">
                جميع الحقوق محفوظة &copy; {{ date('Y') }}
            </div>
        </div>
    </body>
</html>
