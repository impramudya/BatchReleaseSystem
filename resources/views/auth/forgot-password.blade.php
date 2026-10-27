<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - BatchReleasePro</title>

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
                    <span>Account Security</span>
                </div>
                <h1 class="brp-wave-title">Forgot Password?</h1>
                <p class="brp-wave-subtitle">We will help you recover access to your account</p>
            </div>

            <div class="brp-wave-footer-left">
                <span>&copy; {{ date('Y') }} - PT. Saka Farma Laboratories</span>
            </div>
        </div>

        <!-- RIGHT SIDE: Minimalist Form in English -->
        <div class="brp-wave-right">
            <div class="brp-wave-form-wrap">

                <div class="brp-wave-form-header">
                    <h2 class="brp-wave-form-title">Reset Password</h2>
                    <p class="brp-wave-form-sub">Enter your email to receive a password reset link</p>
                </div>

                @if (session('status'))
                <div class="brp-wave-alert" role="alert">
                    {{ session('status') }}
                </div>
                @endif

                <form method="POST" action="{{ route('password.email') }}" novalidate>
                    @csrf

                    <div class="brp-outline-field">
                        <label for="email" class="brp-outline-label">Email</label>
                        <div class="brp-outline-wrap">
                            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                                placeholder="name@kalbeconsumerhealth.co.id" class="brp-outline-input @error('email') is-invalid @enderror">
                            <svg class="brp-outline-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 5.5A1.5 1.5 0 014.5 4h11A1.5 1.5 0 0117 5.5v9a1.5 1.5 0 01-1.5 1.5h-11A1.5 1.5 0 013 14.5v-9z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.5 5.5L10 10.5l6.5-5" />
                            </svg>
                        </div>
                        @error('email')
                        <p class="brp-outline-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit" class="brp-btn-masuk">
                        <span>Send Reset Link</span>
                    </button>
                </form>

                <div class="brp-wave-back-link">
                    <a href="{{ route('login') }}">&larr; Back to Sign In</a>
                </div>

            </div>
        </div>

    </div>

</body>
</html>
