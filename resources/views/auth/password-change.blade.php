<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @php
        $isFirst = $isFirstLogin ?? is_null(auth()->user()->password_changed_at);
    @endphp
    <title>{{ $isFirst ? 'Account Activation' : 'Change Password' }} - BatchReleasePro</title>

    <!-- Typography -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700&display=swap" rel="stylesheet">

    <!-- Stylesheet -->
    <link rel="stylesheet" href="{{ asset('css/login.css') }}?v={{ filemtime(public_path('css/login.css')) }}">
</head>
<body class="brp-wave-body">

    <div class="brp-wave-canvas">

        <!-- LEFT SIDE: Layered Contour Green Wave -->
        <div class="brp-wave-left">
            <div class="brp-wave-left-bg" style="background-image: url('{{ asset('images/kalbe-about-us.jpg') }}');"></div>

            <svg class="brp-wave-contour" viewBox="0 0 100 800" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M0,0 C35,70 10,130 45,200 C80,270 40,330 75,400 C110,470 65,530 95,600 C125,670 70,730 100,800 L100,0 Z" fill="#D2E4D6" opacity="0.85" />
                <path d="M0,0 C28,70 5,130 38,200 C70,270 30,330 62,400 C92,470 50,530 80,600 C108,670 55,730 88,800 L100,800 L100,0 Z" fill="#9EBFA5" opacity="0.85" />
                <path d="M0,0 C20,70 0,130 28,200 C58,270 20,330 48,400 C78,470 35,530 65,600 C92,670 40,730 72,800 L100,800 L100,0 Z" fill="#5E9367" opacity="0.9" />
                <path d="M0,0 C12,70 -5,130 18,200 C45,270 10,330 35,400 C62,470 22,530 50,600 C75,670 25,730 55,800 L100,800 L100,0 Z" fill="#FFFFFF" />
            </svg>

            <div class="brp-wave-brand">
                <img src="{{ asset('images/kalbe-consumer-health-dark.png') }}" alt="Kalbe Consumer Health" class="brp-wave-brand-logo">
            </div>

            <div class="brp-wave-hero-text">
                <div class="brp-wave-pill">
                    <span class="brp-wave-dot"></span>
                    <span>{{ $isFirst ? 'First Login Activation' : 'Password Security' }}</span>
                </div>
                <h1 class="brp-wave-title">{{ $isFirst ? 'Account Activation' : 'Change Password' }}</h1>
                <p class="brp-wave-subtitle">{{ $isFirst ? 'Create your personal password to activate access' : 'Keep your corporate account protected' }}</p>
            </div>

            <div class="brp-wave-footer-left">
                <span>&copy; {{ date('Y') }} - PT. Saka Farma Laboratories</span>
            </div>
        </div>

        <!-- RIGHT SIDE: Minimalist Form in English -->
        <div class="brp-wave-right">
            <div class="brp-wave-form-wrap">

                <div class="brp-wave-form-header">
                    <h2 class="brp-wave-form-title">{{ $isFirst ? 'Set Your Password' : 'Change Password' }}</h2>
                    <p class="brp-wave-form-sub">{{ $isFirst ? 'Please set a secure new password' : 'Enter your current and new password' }}</p>
                </div>

                @if (session('status'))
                <div class="brp-wave-alert" role="alert">
                    {{ session('status') }}
                </div>
                @endif

                @if (session('warning'))
                <div class="brp-wave-alert alert-warning" role="alert">
                    {{ session('warning') }}
                </div>
                @endif

                <form method="POST" action="{{ route('password.change.update') }}" id="password-form" novalidate>
                    @csrf

                    @if (! $isFirst)
                    <div class="brp-outline-field">
                        <label for="current_password" class="brp-outline-label">Current Password</label>
                        <div class="brp-outline-wrap">
                            <input id="current_password" type="password" name="current_password" required
                                placeholder="••••••••••••" class="brp-outline-input @error('current_password') is-invalid @enderror">
                        </div>
                        @error('current_password')
                        <p class="brp-outline-error">{{ $message }}</p>
                        @enderror
                    </div>
                    @endif

                    <div class="brp-outline-field">
                        <label for="password" class="brp-outline-label">New Password</label>
                        <div class="brp-outline-wrap">
                            <input id="password" type="password" name="password" required autocomplete="new-password"
                                placeholder="••••••••••••" class="brp-outline-input @error('password') is-invalid @enderror">
                        </div>

                        <!-- Compact Requirement Pills in English -->
                        <div class="brp-wave-rules" id="policy-checklist">
                            <span id="rule-length" class="brp-wave-rule-pill">Min. 8 chars</span>
                            <span id="rule-uppercase" class="brp-wave-rule-pill">Uppercase</span>
                            <span id="rule-lowercase" class="brp-wave-rule-pill">Lowercase</span>
                            <span id="rule-number" class="brp-wave-rule-pill">Number</span>
                            <span id="rule-symbol" class="brp-wave-rule-pill">Symbol</span>
                        </div>

                        @error('password')
                        <p class="brp-outline-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="brp-outline-field">
                        <label for="password_confirmation" class="brp-outline-label">Confirm Password</label>
                        <div class="brp-outline-wrap">
                            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                                placeholder="••••••••••••" class="brp-outline-input">
                        </div>
                        <div id="match-indicator" class="brp-wave-match" style="display: none;"></div>
                    </div>

                    <button type="submit" id="submit-btn" class="brp-btn-masuk">
                        <span>{{ $isFirst ? 'Activate Account' : 'Update Password' }}</span>
                    </button>
                </form>

                <div class="brp-wave-back-link">
                    @if (! $isFirst)
                        <a href="{{ route('dashboard') }}">&larr; Return to Dashboard</a>
                    @else
                        <form method="POST" action="{{ route('logout') }}" style="display: inline;">
                            @csrf
                            <button type="submit" style="background:none; border:none; cursor:pointer; color:var(--text-label); font-size:0.8rem; font-family:inherit; text-decoration:underline;">&larr; Sign out</button>
                        </form>
                    @endif
                </div>

            </div>
        </div>

    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const pwdInput = document.getElementById('password');
            const confirmInput = document.getElementById('password_confirmation');
            const matchIndicator = document.getElementById('match-indicator');

            const ruleLength = document.getElementById('rule-length');
            const ruleUpper = document.getElementById('rule-uppercase');
            const ruleLower = document.getElementById('rule-lowercase');
            const ruleNumber = document.getElementById('rule-number');
            const ruleSymbol = document.getElementById('rule-symbol');

            function checkRules() {
                const val = pwdInput.value || '';
                ruleLength.classList.toggle('valid', val.length >= 8);
                ruleUpper.classList.toggle('valid', /[A-Z]/.test(val));
                ruleLower.classList.toggle('valid', /[a-z]/.test(val));
                ruleNumber.classList.toggle('valid', /[0-9]/.test(val));
                ruleSymbol.classList.toggle('valid', /[^A-Za-z0-9]/.test(val));
                checkMatch();
            }

            function checkMatch() {
                const pwdVal = pwdInput.value || '';
                const confirmVal = confirmInput.value || '';

                if (!confirmVal) {
                    matchIndicator.style.display = 'none';
                    return;
                }

                matchIndicator.style.display = 'block';
                if (pwdVal === confirmVal) {
                    matchIndicator.className = 'brp-wave-match matched';
                    matchIndicator.textContent = 'Passwords match';
                } else {
                    matchIndicator.className = 'brp-wave-match unmatched';
                    matchIndicator.textContent = 'Passwords do not match';
                }
            }

            pwdInput.addEventListener('input', checkRules);
            confirmInput.addEventListener('input', checkMatch);

            if (pwdInput.value) checkRules();
        });
    </script>
</body>
</html>
