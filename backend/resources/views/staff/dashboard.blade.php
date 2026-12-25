@extends('layouts.staff')

@section('title', 'Tổng quan')

@section('content')
    <div class="workspace-heading">
        <div>
            <p class="eyebrow">NTTH HOTEL · KHU VỰC NHÂN VIÊN</p>
            <h1>Xin chào, {{ $staffName }}</h1>
            <p>Chọn khu vực nghiệp vụ để tiếp tục công việc.</p>
        </div>
        <a class="button button-primary" href="{{ route('staff.dashboard') }}">Mở trang quản lý</a>
    </div>
    <section class="panel">
        <div class="panel-header">
            <div><h2>Khu vực làm việc</h2><p>Các nghiệp vụ hiện có vẫn được duy trì trong khu quản lý cũ.</p></div>
        </div>
        <div class="panel-header"><a class="button" href="{{ route('staff.dashboard') }}">Quản lý đặt phòng, phòng và dịch vụ</a></div>
    </section>
@endsection
