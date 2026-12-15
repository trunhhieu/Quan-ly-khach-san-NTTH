<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <base href="{{ rtrim(config('app.url'), '/') }}/">
    <title>@yield('title', 'NTTH Hotel')</title>
    <link rel="stylesheet" href="{{ asset('client/css/header.css') }}">
    <link rel="stylesheet" href="{{ asset('client/css/login-modal.css') }}">
    <link rel="stylesheet" href="{{ asset('client/css/register-modal.css') }}">
    <link rel="stylesheet" href="{{ asset('client/css/site-footer.css') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Allura&display=swap">
    @stack('styles')
</head>
<body>
    <x-site-header />
    <x-auth-modals />
    @yield('content')
    <x-site-footer />
    <script src="{{ asset('client/js/header.js') }}"></script>
    <script src="{{ asset('client/js/login-modal.js') }}"></script>
    <script src="{{ asset('client/js/register-modal.js') }}"></script>
    @stack('scripts')
</body>
</html>
