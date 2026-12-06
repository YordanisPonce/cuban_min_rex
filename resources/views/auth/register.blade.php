@extends('layouts.auth')
@php
    $success = session('success');
    $error = session('error');
@endphp

@section('title', 'Crear Cuenta')
@section('description', 'Crea una cuenta en '. config('app.name'))
@section('robots', 'noindex, nofollow')

@push('styles')
    <style>
        :root {
            --bg: #0f0d0b;
            --surface: #221f1a;
            --fg: #f0e8d8;
            --muted: #b2a491;
            --border: #393129;
            --danger: #ff8282;
            --success: #83d5a2;
            --nav-bg: rgba(15, 13, 11, .96);
            --veil: rgba(15, 13, 11, .8);
            --shadow: 0 16px 48px rgba(0, 0, 0, .25)
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0
        }

        body {
            font-family: Inter, sans-serif;
            color: var(--fg);
            min-height: 100vh;
            letter-spacing: 0
        }

        a {
            color: var(--primary);
            text-decoration: none
        }

        a:hover {
            text-decoration: underline
        }

        button,
        input {
            font: inherit
        }

        button,
        a,
        input {
            touch-action: manipulation
        }

        button {
            cursor: pointer
        }

        :focus-visible {
            outline: 2px solid var(--primary);
            outline-offset: 4px
        }

        [hidden] {
            display: none !important
        }

        .topbar {
            position: fixed;
            inset: 0 0 auto;
            height: 56px;
            background: var(--nav-bg);
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 32px;
            z-index: 10
        }

        .logo {
            font-weight: 800;
            font-size: 19px;
            color: var(--fg);
            display: flex;
            gap: 10px;
            align-items: center
        }

        .logo i,
        .logo em {
            color: var(--primary)
        }

        .logo em {
            font-style: normal
        }

        .top-links {
            display: flex;
            gap: 24px;
            font-size: 12px;
            font-weight: 600
        }

        .top-links a {
            color: var(--muted)
        }

        .back {
            font-size: 12px
        }

        main {
            min-height: calc(100vh - 140px);
            padding: 94px 20px 36px;
            display: flex;
            justify-content: center;
            align-items: center;
            position: relative
        }

        .photo-band {
            position: absolute;
            inset: 56px 0 auto;
            height: 230px;
            background: linear-gradient(var(--veil), var(--bg)), url('public/images/category-cover.jpg') center 42%/cover;
            z-index: -1
        }

        .auth {
            width: 100%;
            max-width: 460px;
            background: var(--card);
            border: 1px solid var(--border);
            border-top: 3px solid var(--primary);
            border-radius: 8px;
            padding: 28px 32px;
            box-shadow: var(--shadow)
        }

        .brand-label {
            color: var(--primary);
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            margin-bottom: 10px
        }

        .heading-icon {
            font-size: 24px;
            color: var(--primary);
            margin-bottom: 18px
        }

        h1 {
            font-size: 27px;
            line-height: 1.25;
            margin-bottom: 10px
        }

        h2 {
            font-size: 25px;
            line-height: 1.3;
            margin-bottom: 12px
        }

        .intro {
            font-size: 13px;
            color: var(--muted);
            line-height: 1.65;
            margin-bottom: 24px
        }

        .field {
            margin-bottom: 17px
        }

        .field label {
            display: block;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 8px
        }

        .input-wrap {
            position: relative
        }

        .input-wrap>i {
            position: absolute;
            top: 16px;
            left: 14px;
            color: var(--muted);
            font-size: 14px;
            pointer-events: none
        }

        input:not([type=checkbox]) {
            width: 100%;
            min-width: 0;
            height: 46px;
            background: var(--bg);
            border: 1px solid var(--border);
            border-radius: 6px;
            padding: 0 42px;
            color: var(--fg);
            font-size: 13px
        }

        input::placeholder {
            color: var(--muted)
        }

        input:focus {
            border-color: var(--primary)
        }

        input[aria-invalid=true] {
            border-color: var(--danger)
        }

        .eye {
            position: absolute;
            right: 4px;
            top: 4px;
            height: 38px;
            width: 38px;
            border: 0;
            background: transparent;
            color: var(--muted);
            border-radius: 4px
        }

        .eye:hover {
            color: var(--primary);
            background: var(--surface)
        }

        .error {
            font-size: 11px;
            color: var(--danger);
            line-height: 1.5;
            margin-top: 6px
        }

        .error:empty {
            display: none
        }

        .forgot {
            text-align: right;
            font-size: 12px;
            margin: -3px 0 22px
        }

        .cta {
            width: 100%;
            min-height: 46px;
            border: 1px solid var(--primary);
            background: var(--primary);
            color: var(--bg);
            border-radius: 6px;
            font-size: 12px;
            font-weight: 800;
            display: flex;
            gap: 10px;
            align-items: center;
            justify-content: center;
            text-transform: uppercase;
            transition: background .2s, transform .2s
        }

        .cta:hover {
            transform: translateY(-1px)
        }

        .cta:disabled {
            opacity: .45;
            cursor: not-allowed;
            transform: none
        }

        .switch {
            font-size: 12px;
            text-align: center;
            color: var(--muted);
            margin-top: 22px;
            padding-top: 20px;
            border-top: 1px solid var(--border);
            line-height: 1.7
        }

        .switch a {
            font-weight: 600
        }

        .requirements {
            list-style: none;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            margin: 10px 0 4px;
            font-size: 11px;
            color: var(--muted)
        }

        .requirements li {
            display: flex;
            gap: 6px;
            align-items: center
        }

        .requirements .met {
            color: var(--success)
        }

        .meter {
            height: 3px;
            background: var(--border);
            margin-top: 12px;
            display: flex;
            gap: 3px
        }

        .meter span {
            flex: 1;
            background: var(--border)
        }

        .meter span.met {
            background: var(--success)
        }

        .consent {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            line-height: 1.6;
            font-size: 12px;
            color: var(--muted);
            margin: 18px 0
        }

        input[type=checkbox] {
            flex: 0 0 17px;
            width: 17px;
            height: 17px;
            margin-top: 2px;
            accent-color: var(--primary);
            cursor: pointer
        }

        .consent a {
            display: inline
        }

        .success-icon {
            width: 64px;
            height: 64px;
            background: var(--surface);
            color: var(--primary);
            display: grid;
            place-items: center;
            border-radius: 8px;
            font-size: 28px;
            margin-bottom: 22px
        }

        .success-copy {
            font-size: 13px;
            line-height: 1.75;
            color: var(--muted);
            margin-bottom: 24px
        }

        .success-copy strong {
            color: var(--fg);
            overflow-wrap: anywhere
        }

        .secondary {
            background: transparent;
            border-color: var(--border);
            color: var(--fg);
            margin-top: 12px
        }

        .terms {
            width: calc(100% - 32px);
            max-width: 500px;
            margin: auto;
            border: 1px solid var(--border);
            border-radius: 8px;
            background: var(--card);
            color: var(--fg);
            padding: 24px
        }

        .terms::backdrop {
            background: var(--veil)
        }

        .terms p {
            font-size: 13px;
            color: var(--muted);
            line-height: 1.7;
            margin: 16px 0
        }

        footer {
            text-align: center;
            color: var(--muted);
            font-size: 11px;
            padding: 20px 16px 100px;
            border-top: 1px solid var(--border)
        }

        .player {
            position: fixed;
            inset: auto 0 0;
            background: var(--nav-bg);
            border-top: 1px solid var(--border);
            z-index: 10
        }

        .player-inner {
            max-width: 1240px;
            margin: auto;
            padding: 12px 32px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px
        }

        .player-info {
            display: flex;
            gap: 12px;
            align-items: center;
            min-width: 0
        }

        .player-art {
            width: 40px;
            height: 40px;
            display: grid;
            place-items: center;
            background: var(--surface);
            color: var(--primary);
            border-radius: 6px
        }

        .player h3 {
            font-size: 12px
        }

        .player p {
            font-size: 11px;
            color: var(--muted);
            margin-top: 4px
        }

        .player a {
            font-size: 12px
        }

        .toasts {
            position: fixed;
            right: 20px;
            bottom: 90px;
            width: min(360px, calc(100% - 40px));
            z-index: 30;
            display: grid;
            gap: 10px
        }

        .toast {
            background: var(--surface);
            border: 1px solid var(--border);
            border-left: 3px solid var(--primary);
            border-radius: 6px;
            padding: 14px;
            box-shadow: var(--shadow);
            display: flex;
            align-items: flex-start;
            gap: 10px;
            font-size: 12px;
            line-height: 1.6;
            animation: enter .2s ease
        }

        .toast.error-toast {
            border-left-color: var(--danger)
        }

        .toast i {
            color: var(--primary);
            margin-top: 3px
        }

        .toast.error-toast i {
            color: var(--danger)
        }

        .toast p {
            flex: 1;
            overflow-wrap: anywhere
        }

        .toast button {
            border: 0;
            background: transparent;
            color: var(--muted);
            width: 24px;
            height: 24px;
            flex-shrink: 0
        }

        .toast button:hover {
            color: var(--fg)
        }

        @keyframes enter {
            from {
                opacity: 0;
                transform: translateY(8px)
            }

            to {
                opacity: 1;
                transform: none
            }
        }

        @media(max-width:640px) {
            .topbar {
                padding: 0 16px
            }

            .top-links {
                display: none
            }

            .auth {
                padding: 24px 22px
            }

            main {
                padding: 82px 16px 30px;
                align-items: flex-start
            }

            h1 {
                font-size: 25px
            }

            .player-inner {
                padding: 12px 16px
            }

            .player a {
                font-size: 11px
            }

            .player h3 {
                font-size: 11px
            }

            .back {
                font-size: 11px
            }
        }

        @media(max-width:350px) {
            .auth {
                padding: 22px 16px
            }

            .requirements {
                grid-template-columns: 1fr
            }

            .player-info {
                gap: 8px
            }

            .player-art {
                width: 30px
            }

            .player a {
                max-width: 85px;
                line-height: 1.5
            }

            .logo {
                font-size: 17px
            }

            .topbar {
                gap: 10px
            }
        }

        @media(prefers-reduced-motion:reduce) {

            *,
            *::before,
            *::after {
                animation: none !important;
                transition: none !important;
                scroll-behavior: auto !important
            }
        }
    </style>
@endpush

@section('content')
    <article class="auth">
        <div id="form-view">
            <div class="heading-icon"><i class="fa-solid fa-user-plus" aria-hidden="true"></i></div>
            <p class="brand-label">Crear cuenta</p>
            <h1>Unéte a {{ config('app.name') }}</h1>
            <p class="intro">Tu próximo set empieza aquí.</p>
            <form id="auth-form" action="{{ route('register') }}" method="POST" novalidate>
                @csrf
                <div class="field"><label for="username">Usuario</label>
                    <div class="input-wrap"><i class="fa-solid fa-user" aria-hidden="true"></i><input id="username"
                            name="name" type="text" placeholder="Tu nombre de usuario" autocomplete="username"
                            maxlength="30" required aria-describedby="username-error" aria-invalid="false"></div>
                    <p class="error" id="username-error" aria-live="polite"></p>
                </div>
                <div class="field"><label for="email">Correo electrónico</label>
                    <div class="input-wrap"><i class="fa-solid fa-envelope" aria-hidden="true"></i><input id="email"
                            name="email" type="email" placeholder="tu@correo.com" autocomplete="email"
                            maxlength="254" required aria-describedby="email-error" aria-invalid="false"></div>
                    <p class="error" id="email-error" aria-live="polite"></p>
                </div>
                <div class="field"><label for="password">Contraseña</label>
                    <div class="input-wrap"><i class="fa-solid fa-lock" aria-hidden="true"></i><input id="password"
                            name="password" type="password" placeholder="Crea una contraseña segura"
                            autocomplete="new-password" maxlength="16" required
                            aria-describedby="password-error password-rules" aria-invalid="false"><button
                            type="button" class="eye" data-toggle="password" aria-label="Mostrar contraseña"
                            aria-pressed="false" title="Mostrar contraseña"><i class="fa-regular fa-eye"
                                aria-hidden="true"></i></button></div>
                    <div class="meter" aria-hidden="true"><span></span><span></span><span></span><span></span></div>
                    <ul class="requirements" id="password-rules">
                        <li data-rule="length"><i class="fa-regular fa-circle" aria-hidden="true"></i>8–16
                            caracteres</li>
                        <li data-rule="uppercase"><i class="fa-regular fa-circle" aria-hidden="true"></i>Una
                            mayúscula</li>
                        <li data-rule="number"><i class="fa-regular fa-circle" aria-hidden="true"></i>Un número</li>
                        <li data-rule="symbol"><i class="fa-regular fa-circle" aria-hidden="true"></i>Un signo o
                            símbolo</li>
                    </ul>
                    <p class="error" id="password-error" aria-live="polite"></p>
                </div>
                <div class="field"><label for="confirmation">Verificar contraseña</label>
                    <div class="input-wrap"><i class="fa-solid fa-lock" aria-hidden="true"></i><input
                            id="confirmation" name="password_confirmation" type="password" placeholder="Repite tu contraseña"
                            autocomplete="new-password" maxlength="16" required
                            aria-describedby="confirmation-error" aria-invalid="false"><button type="button"
                            class="eye" data-toggle="confirmation" aria-label="Mostrar verificar contraseña"
                            aria-pressed="false" title="Mostrar verificar contraseña"><i class="fa-regular fa-eye"
                                aria-hidden="true"></i></button></div>
                    <p class="error" id="confirmation-error" aria-live="polite"></p>
                </div>
                <div class="consent"><input id="consent" name="consent" type="checkbox" required
                        aria-describedby="consent-error"><label for="consent">Soy mayor de 13 años y acepto los <a
                            href="{{ route('terms') }}" id="terms-link">Términos y Condiciones de uso.</a></label></div>
                <p class="error" id="consent-error" aria-live="polite"></p><button class="cta" type="submit"
                    disabled><i class="fa-solid fa-user-plus" aria-hidden="true"></i>Crear cuenta</button>
            </form>
            <p class="switch">¿Ya tienes cuenta? <a href="{{ route('login') }}">Iniciar sesión</a></p>
        </div>
    </article>
    <div id="toasts" class="toasts" aria-label="Avisos"></div>
@endsection

@push('scripts')
    <script>
        const mode = 'signup';
        const form = document.getElementById('auth-form');
        const input = id => document.getElementById(id);
        const touched = new Set();

        function passwordRules(value) {
            return {
                length: value.length >= 8 && value.length <= 16,
                uppercase: /[A-ZÁÉÍÓÚÜÑ]/.test(value),
                number: /[0-9]/.test(value),
                symbol: /[^\p{L}\p{N}\s]/u.test(value)
            };
        }

        function validateEmail(value) {
            const email = value.trim();
            return email.length <= 254 && /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email) && email.split('@')[0].length <= 64;
        }

        function errors() {
            const result = {};
            const email = input('email').value;
            if (!validateEmail(email)) result.email = 'Introduce un correo electrónico válido.';
            if (mode === 'login' && !input('password').value) result.password = 'Introduce tu contraseña.';
            if (mode === 'signup') {
                const username = input('username').value.trim();
                if (!/^[\p{L}\p{N}_-]{3,30}$/u.test(username)) result.username =
                    'Usa de 3 a 30 letras, números, guiones o guiones bajos, sin espacios.';
                const password = input('password').value;
                if (!Object.values(passwordRules(password)).every(Boolean) || /\s/.test(password)) result.password =
                    'Usa 8–16 caracteres, una mayúscula, un número y un signo, sin espacios.';
                if (!input('confirmation').value || input('confirmation').value !== password) result.confirmation =
                    'Las contraseñas deben coincidir.';
                if (!input('consent').checked) result.consent =
                    'Debes confirmar que eres mayor de 13 años y aceptar los términos.';
            }
            return result;
        }

        function renderValidation(all = false) {
            const invalid = errors();
            form.querySelectorAll('input').forEach(el => {
                const show = all || touched.has(el.id);
                el.setAttribute('aria-invalid', String(show && Boolean(invalid[el.id])));
                const error = input(el.id + '-error');
                if (error) error.textContent = show ? invalid[el.id] || '' : '';
            });
            if (mode === 'signup') {
                const rules = passwordRules(input('password').value);
                document.querySelectorAll('[data-rule]').forEach(el => {
                    const met = rules[el.dataset.rule];
                    el.classList.toggle('met', met);
                    el.querySelector('i').className = met ? 'fa-solid fa-circle-check' : 'fa-regular fa-circle';
                });
                const score = Object.values(rules).filter(Boolean).length;
                document.querySelectorAll('.meter span').forEach((el, index) => el.classList.toggle('met', index < score));
                form.querySelector('[type=submit]').disabled = !input('consent').checked;
            }
            return invalid;
        }

        function showToast(message, type = 'info') {
            const container = input('toasts');
            const toast = document.createElement('div');
            toast.className = 'toast' + (type === 'error' ? ' error-toast' : '');
            toast.setAttribute('role', type === 'error' ? 'alert' : 'status');
            const icon = document.createElement('i');
            icon.className = type === 'error' ? 'fa-solid fa-circle-exclamation' : 'fa-solid fa-circle-info';
            icon.setAttribute('aria-hidden', 'true');
            const text = document.createElement('p');
            text.textContent = String(message);
            const close = document.createElement('button');
            close.type = 'button';
            close.setAttribute('aria-label', 'Cerrar aviso');
            close.textContent = '×';
            close.addEventListener('click', () => toast.remove());
            toast.append(icon, text, close);
            container.append(toast);
            while (container.children.length > 3) container.firstElementChild.remove();
            setTimeout(() => toast.remove(), 7000);
        }
        window.showToast = showToast;
        form.querySelectorAll('input').forEach(el => {
            el.addEventListener('blur', () => {
                touched.add(el.id);
                renderValidation();
            });
            el.addEventListener('input', () => renderValidation());
            el.addEventListener('change', () => renderValidation());
        });
        document.querySelectorAll('[data-toggle]').forEach(button => button.addEventListener('click', () => {
            const field = input(button.dataset.toggle);
            const reveal = field.type === 'password';
            field.type = reveal ? 'text' : 'password';
            const label = (reveal ? 'Ocultar ' : 'Mostrar ') + document.querySelector('label[for="' + field.id +
                '"]').textContent.toLowerCase();
            button.setAttribute('aria-label', label);
            button.title = label;
            button.setAttribute('aria-pressed', String(reveal));
            button.querySelector('i').className = reveal ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye';
        }));
        form.addEventListener('submit', event => {
            event.preventDefault();
            const invalid = renderValidation(true);
            const first = Object.keys(invalid)[0];
            if (first) {
                input(first).focus();
                showToast(invalid[first], 'error');
                return;
            }
            showToast('Creando cuenta...');
            form.querySelector('[type=submit]').disabled = !form.querySelector('[type=submit]').disabled;
            let formData = new FormData(form);
            fetch(form.action, {
                    method: "POST",
                    headers: {
                        "X-CSRF-TOKEN": document.querySelector(
                            'input[name="_token"]').value
                    },
                    body: formData
                })
                .then(async res => {
                    let data;

                    try {
                        data = await res.json();
                    } catch {
                        showToast('Respuesta Inesperada del Servidor', 'error');
                    }

                    if (res.status === 200) {
                        showToast('Cuenta creada. Iniciando sesión...');
                        window.location.href = "{{ route('home') }}";
                    } else {
                        showToast(data.error, 'error');
                        form.querySelector('[type=submit]').disabled = !form.querySelector('[type=submit]').disabled;
                    }
                })
                .catch(err => {
                    showToast(err.message, 'error');
                });
        });
        if (mode === 'recovery') input('retry').addEventListener('click', () => {
            input('sent-view').hidden = true;
            input('form-view').hidden = false;
            input('email').focus();
        });
        renderValidation();
    </script>
@endpush
