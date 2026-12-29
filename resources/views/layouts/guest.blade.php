<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="Login to CareerPilot AI and manage your job search, resume, and interview progress with AI-powered insights.">
    <meta name="theme-color" content="#0f172a">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="CareerPilot">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="apple-touch-icon" sizes="192x192" href="{{ asset('favicon-192.png') }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    <title>{{ config('app.name', 'CareerPilot AI') }}</title>
    @vite(['resources/css/pages/auth.css', 'resources/js/app.js'])
</head>

<body class="auth-shell">
    <div class="auth-page">
        <div class="auth-card">
            <a class="auth-brand" href="{{ route('home') }}" aria-label="CareerPilot AI home">
                <div class="brand-mark" aria-hidden="true">CP</div>
                <div><span>Career</span>Pilot AI</div>
            </a>
            <div class="auth-body">
                {{ $slot }}
            </div>
        </div>
    </div>

    @include('partials.toast-notifications')
    @include('partials.pwa-install')

    <script>
        document.querySelectorAll('[data-password-toggle]').forEach(function(button) {
            button.addEventListener('click', function() {
                const input = document.getElementById(button.getAttribute('data-target'));
                if (!input) return;
                const isPassword = input.type === 'password';
                input.type = isPassword ? 'text' : 'password';
                button.textContent = isPassword ? 'Hide' : 'Show';
            });
        });
    </script>
</body>

</html>