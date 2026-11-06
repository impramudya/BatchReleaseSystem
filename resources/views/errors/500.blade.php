<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>500 - Server Error | BatchReleasePro</title>

    <!-- Typography -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">

    <!-- Stylesheets -->
    <link rel="stylesheet" href="{{ asset('css/login.css') }}?v={{ filemtime(public_path('css/login.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/error-404.css') }}?v={{ filemtime(public_path('css/error-404.css')) }}">
</head>
<body class="brp-wave-body">

    <!-- Rounded Screen Canvas with Layered Contour Separation -->
    <div class="brp-wave-canvas">

        <!-- ========================================================= -->
        <!-- LEFT SIDE: Deep Kalbe Green + Layered Wave/Contour Contour -->
        <!-- ========================================================= -->
        <div class="brp-wave-left">
            <div class="brp-wave-left-bg" style="background-image: url('{{ asset('images/kalbe-about-us.jpg') }}');"></div>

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
        <!-- RIGHT SIDE: Minimalist 500 Error Content                  -->
        <!-- ========================================================= -->
        <div class="brp-wave-right">

            <div class="brp-wave-form-wrap" style="text-align: center;">

                <div class="brp-404-number">500</div>

                <div class="brp-wave-form-header" style="margin-bottom: 1rem;">
                    <h2 class="brp-wave-form-title">Internal Server Error</h2>
                    <p class="brp-wave-form-sub" style="line-height: 1.6; max-width: 34ch; margin: 0.5rem auto 0;">
                        An unexpected error occurred while processing your request. Please try again or contact support if the issue persists.
                    </p>
                </div>

                <div class="brp-404-actions">
                    <a href="javascript:history.back()" class="brp-btn-outline">
                        &larr; Go Back
                    </a>
                    <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="brp-btn-solid">
                        {{ auth()->check() ? 'Dashboard' : 'Sign In' }}
                    </a>
                </div>

            </div>

        </div>

    </div>

</body>
</html>
