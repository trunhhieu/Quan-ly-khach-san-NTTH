<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Khu vực nhân viên | NTTH Hotel')</title>
    <link rel="stylesheet" href="{{ asset('staff/css/staff.css') }}">
</head>
<body>
    <div class="staff-shell">
        <aside class="staff-sidebar">
            <a class="brand" href="{{ route('staff.dashboard') }}"><span class="brand-mark">N</span><span>NTTH HOTEL<small>KHU VỰC NHÂN VIÊN</small></span></a>
            <div class="property-card"><span class="online-dot"></span><div><strong>NTTH Hotel</strong><span>Đang đăng nhập</span></div></div>
            <p class="nav-caption">QUẢN LÝ KHÁCH SẠN</p>
            <nav class="staff-navigation">
                <a class="is-active" href="{{ route('staff.dashboard') }}"><span>Tổng quan</span></a>
                <a href="{{ route('home') }}"><span>Về trang khách hàng</span></a>
            </nav>
            <div class="sidebar-bottom">
                <div class="shift-card"><span class="online-dot"></span><div><strong>{{ $staffName }}</strong><small>Phiên nhân viên đang hoạt động</small></div></div>
                <form action="{{ route('staff.logout') }}" method="post">
                    @csrf
                    <input type="hidden" name="csrf_token" value="{{ session('employee_csrf') }}">
                    <button class="button" type="submit">Đăng xuất</button>
                </form>
            </div>
        </aside>
        <div class="staff-main">
            <header class="staff-topbar"><div class="breadcrumb">Không gian nhân viên <span>/</span> <strong>@yield('title', 'Tổng quan')</strong></div></header>
            <main class="workspace">@yield('content')</main>
            <footer class="staff-footer"><span>NTTH Hotel · Khu vực nhân viên</span><span>Chăm chút từng kỳ nghỉ.</span></footer>
        </div>
    </div>
</body>
</html>
