<x-guest-layout>
    <h2 class="auth-card-title">
        <i class="fa-solid fa-shield-halved" style="margin-left: 6px; color: #2563eb;"></i>
        تسجيل الدخول إلى النظام
    </h2>

    @if (session('status'))
        <div class="auth-status-box">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <div class="auth-field">
            <label for="email">البريد الإلكتروني</label>
            <div class="auth-input-wrap">
                <i class="fa-solid fa-envelope auth-input-icon"></i>
                <input id="email" class="auth-input" type="email" name="email" value="{{ old('email') }}"
                    required autofocus autocomplete="username" placeholder="example@domain.com">
            </div>
            @if ($errors->get('email'))
                <ul class="auth-error-list">
                    @foreach ($errors->get('email') as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="auth-field">
            <label for="password">كلمة المرور</label>
            <div class="auth-input-wrap">
                <i class="fa-solid fa-lock auth-input-icon"></i>
                <input id="password" class="auth-input has-toggle" type="password" name="password"
                    required autocomplete="current-password" placeholder="أدخل كلمة المرور">
                <button type="button" class="auth-pass-toggle" onclick="toggleLoginPassword()" aria-label="إظهار أو إخفاء كلمة المرور">
                    <i id="loginPassIcon" class="fa-solid fa-eye"></i>
                </button>
            </div>
            @if ($errors->get('password'))
                <ul class="auth-error-list">
                    @foreach ($errors->get('password') as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="auth-remember-row">
            <label for="remember_me" class="auth-remember-label">
                <input id="remember_me" type="checkbox" name="remember">
                <span>تذكرني على هذا الجهاز</span>
            </label>
        </div>

        <button type="submit" class="auth-submit-btn">
            <i class="fa-solid fa-right-to-bracket"></i>
            <span>تسجيل الدخول</span>
        </button>
    </form>

    <script>
        function toggleLoginPassword() {
            const input = document.getElementById('password');
            const icon = document.getElementById('loginPassIcon');
            if (!input || !icon) return;
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
    </script>
</x-guest-layout>
