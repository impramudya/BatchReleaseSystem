<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In - BatchReleasePro | Quality Assurance</title>

    <!-- Typography -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700&display=swap" rel="stylesheet">

    <!-- Stylesheets -->
    <link rel="stylesheet" href="{{ asset('css/login.css') }}?v={{ filemtime(public_path('css/login.css')) }}">
</head>
<body class="brp-wave-body">

    <!-- Rounded Screen Canvas with Layered Contour Separation -->
    <div class="brp-wave-canvas">

        <!-- ========================================================= -->
        <!-- LEFT SIDE: Deep Kalbe Green + Layered Wave/Contour Contour -->
        <!-- ========================================================= -->
        <div class="brp-wave-left">
            <!-- Subtle Building Background Shadow -->
            <div class="brp-wave-left-bg" style="background-image: url('{{ asset('images/kalbe-about-us.jpg') }}');"></div>

            <!-- Multi-layered Organic Cloud/Wave Contour on Right Edge -->
            <svg class="brp-wave-contour" viewBox="0 0 100 800" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M0,0 C35,70 10,130 45,200 C80,270 40,330 75,400 C110,470 65,530 95,600 C125,670 70,730 100,800 L100,0 Z" fill="#D2E4D6" opacity="0.85" />
                <path d="M0,0 C28,70 5,130 38,200 C70,270 30,330 62,400 C92,470 50,530 80,600 C108,670 55,730 88,800 L100,800 L100,0 Z" fill="#9EBFA5" opacity="0.85" />
                <path d="M0,0 C20,70 0,130 28,200 C58,270 20,330 48,400 C78,470 35,530 65,600 C92,670 40,730 72,800 L100,800 L100,0 Z" fill="#5E9367" opacity="0.9" />
                <path d="M0,0 C12,70 -5,130 18,200 C45,270 10,330 35,400 C62,470 22,530 50,600 C75,670 25,730 55,800 L100,800 L100,0 Z" fill="#FFFFFF" />
            </svg>

            <!-- Brand Logo at Top Left -->
            <div class="brp-wave-brand">
                <img src="{{ asset('images/kalbe-consumer-health-dark.png') }}" alt="Kalbe Consumer Health" class="brp-wave-brand-logo">
            </div>

            <!-- Hero Typography Center Left -->
            <div class="brp-wave-hero-text">
                <h1 class="brp-wave-title">Quality Assurance</h1>
                <p class="brp-wave-subtitle">Batch Release System</p>
            </div>

            <!-- Bottom Note -->
            <div class="brp-wave-footer-left">
                <span>&copy; {{ date('Y') }} - PT. Saka Farma Laboratories</span>
            </div>
        </div>

        <!-- ========================================================= -->
        <!-- RIGHT SIDE: Minimalist Aesthetic White Form               -->
        <!-- ========================================================= -->
        <div class="brp-wave-right">

            <div class="brp-wave-form-wrap">

                <!-- Header in English -->
                <div class="brp-wave-form-header">
                    <h2 class="brp-wave-form-title">Welcome Back!</h2>
                    <p class="brp-wave-form-sub">Please enter your company credentials</p>
                </div>

                <!-- Status Flash Message -->
                @if (session('status'))
                <div class="brp-wave-alert" role="alert">
                    {{ session('status') }}
                </div>
                @endif

                <form method="POST" action="{{ route('login') }}" novalidate>
                    @csrf

                    <!-- Field: Email with Floating Label -->
                    <div class="brp-outline-field">
                        <label for="email" class="brp-outline-label">Email</label>
                        <div class="brp-outline-wrap">
                            <input id="email" type="email" name="email" class="brp-outline-input @error('email') is-invalid @enderror" value="{{ old('email') }}" placeholder="name@kalbeconsumerhealth.co.id" required autofocus autocomplete="username">
                            <svg class="brp-outline-icon" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd" />
                            </svg>
                        </div>
                        @error('email')
                        <p class="brp-outline-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Field: Password with Floating Label & Eye Toggle -->
                    <div class="brp-outline-field">
                        <label for="password" class="brp-outline-label">Password</label>
                        <div class="brp-outline-wrap">
                            <input id="password" type="password" name="password" class="brp-outline-input @error('password') is-invalid @enderror" placeholder="••••••••••••" required autocomplete="current-password">
                            <button type="button" class="brp-outline-toggle" id="password-toggle" aria-label="Toggle password">
                                <svg class="icon-eye" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M1.5 10S4.5 4 10 4s8.5 6 8.5 6-3 6-8.5 6-8.5-6-8.5-6z" />
                                    <circle cx="10" cy="10" r="2.5" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                                <svg class="icon-eye-off" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.5 2.5l15 15" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.3 4.3A8.6 8.6 0 0110 4c5.5 0 8.5 6 8.5 6a15.6 15.6 0 01-2.7 3.6M5.9 5.9C3.2 7.5 1.5 10 1.5 10s3 6 8.5 6c1.1 0 2.1-.2 3-.6" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.1 8.1a2.3 2.3 0 003.2 3.3" />
                                </svg>
                            </button>
                        </div>
                        @error('password')
                        <p class="brp-outline-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Forgot password link in English -->
                    <div class="brp-outline-forgot">
                        <a href="{{ route('password.request') }}">Forgot password?</a>
                    </div>

                    <!-- Sign In Action Button in English -->
                    <button type="submit" class="brp-btn-masuk">
                        <span>Sign In</span>
                    </button>
                </form>

            </div>

        </div>

    </div>

    <script src="{{ asset('js/login.js') }}?v=5" defer></script>
</body>
</html>
