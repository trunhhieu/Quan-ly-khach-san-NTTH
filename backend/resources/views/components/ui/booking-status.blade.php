@props([
    'status' => 'Pending',
])

@php
    $map = [
        'Pending'   => ['Chờ xác nhận', 'warning'],
        'Confirmed' => ['Đã xác nhận', 'success'],
        'InHouse'   => ['Đang lưu trú', 'info'],
        'Completed' => ['Hoàn tất', 'success'],
        'Cancelled' => ['Đã huỷ', 'danger'],
        'Paid'      => ['Đã thanh toán', 'success'],
        'Unpaid'    => ['Chờ thanh toán', 'warning'],
        'Available' => ['Đang trống', 'success'],
        'Maintenance' => ['Bảo trì', 'warning'],
        'Inactive'  => ['Ngừng hoạt động', 'neutral'],
    ];
    [$label, $variant] = $map[$status] ?? [$status, 'neutral'];
@endphp

<x-ui.badge :variant="$variant" {{ $attributes }}>{{ $label }}</x-ui.badge>
