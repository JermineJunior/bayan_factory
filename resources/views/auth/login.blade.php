@extends('layouts.login')

@section('title', 'تسجيل الدخول')

@section('css')
    <style>
        html,
        body {
            height: 100%;
        }

        .login-v2 {
            --brand-blue: #0162e8;
            --brand-blue-dark: #0a3fb0;
            --brand-maroon: #a01c3c;
            --ink: #16213d;
            position: relative;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 32px 18px;
            direction: rtl;
            overflow: hidden;
            background:
                radial-gradient(900px 600px at 88% 8%, rgba(1, 98, 232, .38), transparent 60%),
                radial-gradient(700px 500px at 6% 92%, rgba(160, 28, 60, .28), transparent 62%),
                linear-gradient(140deg, #060f24 0%, #0a1d44 52%, #111a3a 100%);
        }

        .login-v2::before {
            content: "";
            position: absolute;
            inset: 0;
            background-image:
                linear-gradient(rgba(255, 255, 255, .04) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 255, 255, .04) 1px, transparent 1px);
            background-size: 46px 46px;
            -webkit-mask-image: radial-gradient(circle at 50% 45%, #000 0%, transparent 78%);
            mask-image: radial-gradient(circle at 50% 45%, #000 0%, transparent 78%);
            pointer-events: none;
        }

        .login-v2 .login-card {
            position: relative;
            z-index: 2;
            width: 100%;
            max-width: 1030px;
            display: flex;
            overflow: hidden;
            border-radius: 28px;
            background: #fff;
            box-shadow:
                0 40px 90px -30px rgba(0, 0, 0, .65),
                0 0 0 1px rgba(255, 255, 255, .06);
            animation: loginCardIn .55s cubic-bezier(.22, 1, .36, 1) both;
        }

        @keyframes loginCardIn {
            from {
                opacity: 0;
                transform: translateY(26px) scale(.985);
            }

            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        /* ---------- Form side ---------- */
        .login-v2 .login-form {
            flex: 1 1 54%;
            min-width: 0;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: clamp(28px, 4.4vw, 62px);
        }

        .login-v2 .brand-chip {
            display: none;
            align-items: center;
            gap: 12px;
            margin-bottom: 26px;
        }

        .login-v2 .brand-chip img {
            width: 46px;
            height: 46px;
            border-radius: 12px;
            object-fit: cover;
            box-shadow: 0 6px 14px -6px rgba(1, 98, 232, .6);
        }

        .login-v2 .brand-chip strong {
            font-size: 15px;
            font-weight: 800;
            color: var(--ink);
        }

        .login-v2 .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: .3px;
            color: var(--brand-blue);
            background: rgba(1, 98, 232, .09);
            border: 1px solid rgba(1, 98, 232, .16);
            border-radius: 999px;
            padding: 6px 13px;
            margin-bottom: 18px;
        }

        .login-v2 .eyebrow i {
            font-size: 11px;
        }

        .login-v2 .login-title {
            margin: 0 0 8px;
            font-size: clamp(25px, 2.6vw, 33px);
            font-weight: 800;
            line-height: 1.35;
            color: var(--ink);
        }

        .login-v2 .login-title span {
            color: var(--brand-blue);
        }

        .login-v2 .login-sub {
            margin: 0 0 28px;
            font-size: 14px;
            line-height: 1.9;
            color: #6b7796;
        }

        .login-v2 .login-alert {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 12px 15px;
            margin-bottom: 20px;
            border-radius: 12px;
            border: 1px solid #f3c3ce;
            background: #fff4f6;
            color: #98223d;
            font-size: 13px;
            font-weight: 700;
        }

        .login-v2 .login-alert i {
            margin-top: 2px;
            color: var(--brand-maroon);
        }

        .login-v2 .field {
            margin-bottom: 18px;
        }

        .login-v2 .field label {
            display: block;
            margin-bottom: 8px;
            font-size: 13.5px;
            font-weight: 700;
            color: #2b3857;
        }

        .login-v2 .input-wrap {
            position: relative;
        }

        .login-v2 .input-wrap .field-icon {
            position: absolute;
            top: 50%;
            right: 17px;
            transform: translateY(-50%);
            font-size: 15px;
            color: #97a2bd;
            pointer-events: none;
            transition: color .18s ease;
        }

        .login-v2 .input-wrap .form-control {
            width: 100%;
            height: 54px;
            border: 1.5px solid #e3e8f7;
            border-radius: 14px;
            background: #f7f9ff;
            padding: 0 46px 0 16px;
            font-size: 14px;
            font-weight: 600;
            color: var(--ink);
            box-shadow: none;
            transition: border-color .18s ease, box-shadow .18s ease, background .18s ease;
        }

        .login-v2 .input-wrap .form-control::placeholder {
            color: #a7b0c7;
            font-weight: 500;
        }

        .login-v2 .input-wrap .form-control:focus {
            outline: 0;
            border-color: var(--brand-blue);
            background: #fff;
            box-shadow: 0 0 0 4px rgba(1, 98, 232, .12);
        }

        .login-v2 .input-wrap:focus-within .field-icon {
            color: var(--brand-blue);
        }

        .login-v2 .input-wrap .form-control.is-invalid {
            border-color: #e23c5c;
            background: #fff7f9;
        }

        .login-v2 .input-wrap.has-toggle .form-control {
            padding-left: 52px;
        }

        .login-v2 .toggle-pass {
            position: absolute;
            top: 50%;
            left: 7px;
            transform: translateY(-50%);
            width: 40px;
            height: 40px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 0;
            border-radius: 11px;
            background: transparent;
            color: #97a2bd;
            cursor: pointer;
            transition: background .18s ease, color .18s ease;
        }

        .login-v2 .toggle-pass:hover {
            background: rgba(1, 98, 232, .08);
            color: var(--brand-blue);
        }

        .login-v2 .invalid-feedback {
            display: block;
            margin-top: 7px;
            font-size: 12.5px;
            font-weight: 700;
            color: #d9284d;
        }

        .login-v2 .form-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin: 4px 0 24px;
        }

        .login-v2 .remember {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            margin: 0;
            font-size: 13.5px;
            font-weight: 600;
            color: #4d5875;
            cursor: pointer;
            user-select: none;
        }

        .login-v2 .remember input {
            position: relative;
            width: 18px;
            height: 18px;
            margin: 0;
            appearance: none;
            -webkit-appearance: none;
            border: 1.5px solid #cfd7ec;
            border-radius: 6px;
            background: #f7f9ff;
            cursor: pointer;
            transition: all .18s ease;
        }

        .login-v2 .remember input:checked {
            border-color: var(--brand-blue);
            background: var(--brand-blue);
        }

        .login-v2 .remember input:checked::after {
            content: "";
            position: absolute;
            top: 2px;
            left: 5px;
            width: 6px;
            height: 10px;
            border: solid #fff;
            border-width: 0 2px 2px 0;
            transform: rotate(45deg);
        }

        .login-v2 .secure-note {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            font-weight: 700;
            color: #8a95b2;
        }

        .login-v2 .secure-note i {
            color: #22c03c;
        }

        .login-v2 .btn-login {
            width: 100%;
            height: 56px;
            border: 0;
            border-radius: 15px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            font-size: 16px;
            font-weight: 800;
            color: #fff;
            background: linear-gradient(135deg, var(--brand-blue) 0%, var(--brand-blue-dark) 100%);
            box-shadow: 0 16px 30px -12px rgba(1, 98, 232, .85);
            cursor: pointer;
            transition: transform .18s ease, box-shadow .18s ease, filter .18s ease;
        }

        .login-v2 .btn-login:hover,
        .login-v2 .btn-login:focus {
            color: #fff;
            transform: translateY(-2px);
            filter: brightness(1.04);
            box-shadow: 0 22px 38px -14px rgba(1, 98, 232, .95);
        }

        .login-v2 .btn-login:active {
            transform: translateY(0);
        }

        .login-v2 .login-foot {
            margin: 26px 0 0;
            text-align: center;
            font-size: 12px;
            color: #9aa4bd;
        }

        /* ---------- Visual side ---------- */
        .login-v2 .login-visual {
            position: relative;
            flex: 1 1 46%;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 46px 40px;
            overflow: hidden;
            background:
                radial-gradient(500px 380px at 82% 14%, rgba(255, 255, 255, .16), transparent 60%),
                linear-gradient(155deg, #0162e8 0%, #0b3fa0 46%, #131c4a 100%);
        }

        .login-v2 .login-visual::before,
        .login-v2 .login-visual::after {
            content: "";
            position: absolute;
            border-radius: 50%;
            border: 1px solid rgba(255, 255, 255, .14);
            pointer-events: none;
        }

        .login-v2 .login-visual::before {
            width: 360px;
            height: 360px;
            top: -120px;
            left: -110px;
        }

        .login-v2 .login-visual::after {
            width: 240px;
            height: 240px;
            bottom: -90px;
            right: -70px;
            background: radial-gradient(circle, rgba(160, 28, 60, .55), transparent 68%);
            border-color: rgba(255, 255, 255, .1);
        }

        .login-v2 .visual-inner {
            position: relative;
            z-index: 1;
            text-align: center;
            color: #fff;
            animation: loginFadeUp .7s .12s cubic-bezier(.22, 1, .36, 1) both;
        }

        @keyframes loginFadeUp {
            from {
                opacity: 0;
                transform: translateY(18px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .login-v2 .visual-logo-tile {
            width: 158px;
            height: 158px;
            margin: 0 auto 26px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 30px;
            background: #fff;
            padding: 12px;
            box-shadow:
                0 24px 50px -22px rgba(0, 0, 0, .6),
                0 0 0 1px rgba(255, 255, 255, .35);
        }

        .login-v2 .visual-logo-tile img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
            border-radius: 20px;
        }

        .login-v2 .visual-inner h3 {
            margin: 0 0 10px;
            font-size: 24px;
            font-weight: 800;
            letter-spacing: .2px;
        }

        .login-v2 .visual-inner>p {
            margin: 0 auto;
            max-width: 300px;
            font-size: 13.5px;
            line-height: 1.9;
            color: rgba(255, 255, 255, .78);
        }

        .login-v2 .visual-divider {
            width: 54px;
            height: 3px;
            margin: 22px auto;
            border-radius: 99px;
            background: linear-gradient(90deg, #fff, rgba(255, 255, 255, .25));
        }

        .login-v2 .visual-tags {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 8px;
            margin-top: 4px;
        }

        .login-v2 .visual-tags span {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 12px;
            border-radius: 999px;
            font-size: 11.5px;
            font-weight: 700;
            color: rgba(255, 255, 255, .9);
            background: rgba(255, 255, 255, .1);
            border: 1px solid rgba(255, 255, 255, .16);
            backdrop-filter: blur(4px);
        }

        .login-v2 .visual-tags i {
            font-size: 10px;
            color: #9fd0ff;
        }

        /* ---------- Responsive ---------- */
        @media (max-width: 991.98px) {
            .login-v2 {
                padding: 22px 14px;
            }

            .login-v2 .login-card {
                max-width: 520px;
                min-height: 0;
            }

            .login-v2 .login-form {
                flex: 1 1 100%;
                padding: clamp(26px, 6vw, 44px);
            }

            .login-v2 .login-visual {
                display: none;
            }

            .login-v2 .brand-chip {
                display: flex;
            }
        }

        @media (max-width: 420px) {
            .login-v2 .form-meta {
                flex-direction: column;
                align-items: flex-start;
            }

            .login-v2 .login-form {
                padding: 24px 20px;
            }
        }

        @media (prefers-reduced-motion: reduce) {

            .login-v2 .login-card,
            .login-v2 .visual-inner {
                animation: none;
            }

            .login-v2 .btn-login:hover {
                transform: none;
            }
        }
    </style>
@endsection

@section('content')
    <div class="login-v2">
        <div class="login-card">
            {{-- Form side --}}
            <div class="login-form">
                <div class="brand-chip">
                    <img src="{{ asset('image/login/bayan.jpg') }}" alt="{{ GeneralSiteSettings('name') }}">
                    <strong>{{ GeneralSiteSettings('name') }}</strong>
                </div>

                <span class="eyebrow"><i class="fas fa-shield-alt"></i> دخول آمن</span>
                <h1 class="login-title">مرحباً بعودتك إلى <span>{{ GeneralSiteSettings('name') }}</span></h1>
                <p class="login-sub">سجّل الدخول إلى حسابك للوصول إلى لوحة التحكم وإدارة أعمالك.</p>

                @if ($errors->any())
                    <div class="login-alert">
                        <i class="fas fa-exclamation-circle"></i>
                        <span>
                            @foreach ($errors->all() as $error)
                                {{ $error }}<br>
                            @endforeach
                        </span>
                    </div>
                @endif

                <form method="POST" action="{{ route('login') }}">
                    @csrf

                    <div class="field">
                        <label for="username">البريد الالكتروني أو رقم التلفون</label>
                        <div class="input-wrap">
                            <i class="fas fa-user field-icon"></i>
                            <input id="username" type="text"
                                class="form-control @error('username') is-invalid @enderror" name="username"
                                value="{{ old('username') }}" required autocomplete="off" autofocus
                                placeholder="رقم الهاتف أو البريد الالكتروني">
                        </div>
                        @error('username')
                            <span class="invalid-feedback" role="alert">
                                <strong>{{ $message }}</strong>
                            </span>
                        @enderror
                    </div>

                    <div class="field">
                        <label for="password">كلمة المرور</label>
                        <div class="input-wrap has-toggle">
                            <i class="fas fa-lock field-icon"></i>
                            <input id="password" type="password"
                                class="form-control @error('password') is-invalid @enderror" name="password" required
                                autocomplete="current-password" placeholder="من فضلك أدخل كلمة المرور">
                            <button type="button" class="toggle-pass" id="togglePassword" aria-label="إظهار كلمة المرور">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        @error('password')
                            <span class="invalid-feedback" role="alert">
                                <strong>{{ $message }}</strong>
                            </span>
                        @enderror
                    </div>

                    <div class="form-meta">
                        <label class="remember" for="remember">
                            <input type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                            {{ __('تذكرني') }}
                        </label>
                        <span class="secure-note"><i class="fas fa-shield-alt"></i> اتصال مشفّر</span>
                    </div>

                    <button type="submit" class="btn-login">
                        <i class="fas fa-sign-in-alt"></i>
                        {{ __('تسجيل الدخول') }}
                    </button>
                </form>

                <p class="login-foot">&copy; {{ date('Y') }} {{ GeneralSiteSettings('name') }} — جميع الحقوق محفوظة</p>
            </div>

            {{-- Visual side --}}
            <div class="login-visual">
                <div class="visual-inner">
                    <div class="visual-logo-tile">
                        <img src="{{ asset('image/login/bayan.jpg') }}" alt="{{ GeneralSiteSettings('name') }}">
                    </div>
                    <h3>{{ GeneralSiteSettings('name') }}</h3>
                    <p>نظام متكامل لإدارة المخازن والمبيعات والمشتريات والحسابات في مكان واحد.</p>
                    <div class="visual-divider"></div>
                    <div class="visual-tags">
                        <span><i class="fas fa-boxes"></i> المخازن</span>
                        <span><i class="fas fa-file-invoice-dollar"></i> المحاسبة</span>
                        <span><i class="fas fa-chart-line"></i> التقارير</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('js')
    <script>
        (function() {
            var toggle = document.getElementById('togglePassword');
            var password = document.getElementById('password');

            if (toggle && password) {
                toggle.addEventListener('click', function() {
                    var isPassword = password.getAttribute('type') === 'password';
                    password.setAttribute('type', isPassword ? 'text' : 'password');

                    var icon = toggle.querySelector('i');
                    icon.classList.toggle('fa-eye', !isPassword);
                    icon.classList.toggle('fa-eye-slash', isPassword);

                    toggle.setAttribute('aria-label', isPassword ? 'إخفاء كلمة المرور' : 'إظهار كلمة المرور');
                });
            }
        })();
    </script>
@endsection
