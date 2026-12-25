<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'NTTH Stays — Khám phá kỳ nghỉ hoàn hảo')</title>
    <meta name="description" content="Khám phá hệ thống khách sạn và khu nghỉ dưỡng tinh tuyển NTTH Stays tại Hà Nội, Đà Nẵng, TP. Hồ Chí Minh, Nha Trang và Đà Lạt.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ url('/assets/css/design-tokens.css') }}?v=1">
    <link rel="stylesheet" href="{{ url('/assets/css/aurelia.css') }}?v=9">
    <link rel="stylesheet" href="{{ url('/assets/css/login-modal.css') }}">
    <link rel="stylesheet" href="{{ url('/assets/css/register-modal.css') }}">
    <link rel="stylesheet" href="{{ url('/assets/css/auth-figma.css') }}?v=3">
    @stack('styles')
</head>
<body>
    <x-site-header />
    <x-auth-modals />

    @yield('content')

    <x-site-footer />

    <script src="{{ url('/assets/js/app-paths.js') }}"></script>
    <script src="{{ url('/assets/js/aurelia.js') }}?v=3" defer></script>
    <script src="{{ url('/assets/js/login-modal.js') }}" defer></script>
    <script src="{{ url('/assets/js/register-modal.js') }}" defer></script>
    @stack('scripts')
</body>
</html>
