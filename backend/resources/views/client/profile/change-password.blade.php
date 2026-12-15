@extends('layouts.client')

@section('title', 'Đổi mật khẩu | NTTH Hotel')

@push('styles')
<link rel="stylesheet" href="{{ asset('client/css/account.css') }}">
@endpush

@section('content')
<main class="account-page">
    <section class="account-card">
        <h1>Đổi mật khẩu</h1>
        <p>Để cập nhật mật khẩu, hãy mở mục <a href="{{ route('profile.show') }}?section=password">Mật khẩu</a> trong hồ sơ cá nhân.</p>
        <a class="account-button" href="{{ route('profile.show') }}?section=password">Mở hồ sơ cá nhân</a>
    </section>
</main>
@endsection
