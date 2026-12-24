<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hoá đơn {{ $invoiceCode }} | NTTH Hotel</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Allura&family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: "Be Vietnam Pro", system-ui, -apple-system, sans-serif;
            background: #f4f1ec;
            color: #1a2320;
            padding: 28px 16px 56px;
            line-height: 1.55;
        }
        .toolbar {
            max-width: 860px;
            margin: 0 auto 18px;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 18px;
            border-radius: 10px;
            border: 1px solid #d9cfb9;
            background: #fff;
            color: #1f3d34;
            font: 600 0.92rem/1 "Be Vietnam Pro", sans-serif;
            text-decoration: none;
            cursor: pointer;
            transition: transform 0.16s ease, background 0.16s ease;
        }
        .btn:hover { background: #e6dfd3; transform: translateY(-1px); }
        .btn-primary {
            border-color: #1f3d34;
            background: linear-gradient(135deg, #1f3d34, #284d42);
            color: #fbf3ef;
        }
        .btn-primary:hover { filter: brightness(1.08); background: linear-gradient(135deg, #1f3d34, #284d42); }
        .invoice-sheet {
            max-width: 860px;
            margin: 0 auto;
            background: #fff;
            border: 1px solid #ded7cb;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 20px 50px rgba(31, 61, 52, 0.08);
        }
        .inv-header {
            background: linear-gradient(135deg, #1f3d34, #19332b);
            color: #fff;
            padding: 32px 36px;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: flex-start;
            gap: 18px;
            border-bottom: 3px solid #c86d51;
        }
        .inv-logo {
            font-family: "Allura", Georgia, serif;
            font-size: 2.6rem;
            color: #f5e2da;
            line-height: 1;
        }
        .inv-brand p { font-size: 0.88rem; color: #cbd5e1; margin-top: 4px; max-width: 320px; }
        .inv-meta { text-align: right; }
        .inv-meta h1 { font-size: 1.45rem; font-weight: 700; letter-spacing: 0.02em; }
        .inv-code { color: #f5e2da; font-weight: 700; font-size: 1rem; margin-top: 4px; }
        .inv-status {
            display: inline-block;
            margin-top: 10px;
            padding: 5px 14px;
            border-radius: 999px;
            font-size: 0.78rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }
        .status-paid { background: #dcfce7; color: #166534; }
        .status-unpaid { background: #fef3c7; color: #92400e; }
        .status-cancelled { background: #fee2e2; color: #991b1b; }
        .inv-body { padding: 30px 36px 36px; }
        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
            margin-bottom: 26px;
        }
        .info-box {
            padding: 16px 18px;
            border-radius: 12px;
            background: #f4f1ec;
            border: 1px solid #ece4d4;
        }
        .info-box h2 {
            font-size: 0.76rem;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: #a65339;
            margin-bottom: 8px;
        }
        .info-box p { font-size: 0.92rem; color: #1a2320; }
        .info-box p + p { margin-top: 3px; color: #4b5563; }
        table.folio {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 22px;
            font-size: 0.93rem;
        }
        table.folio th {
            background: #ebe5db;
            color: #1f3d34;
            text-align: left;
            padding: 12px 14px;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            border-bottom: 2px solid #e0d4be;
        }
        table.folio td {
            padding: 13px 14px;
            border-bottom: 1px solid #f0eade;
            color: #1a2320;
        }
        table.folio th.num, table.folio td.num { text-align: right; white-space: nowrap; }
        .totals {
            margin-left: auto;
            max-width: 340px;
            display: grid;
            gap: 8px;
            padding: 16px 18px;
            border-radius: 12px;
            background: #f4f1ec;
            border: 1px solid #ece4d4;
        }
        .total-row {
            display: flex;
            justify-content: space-between;
            font-size: 0.93rem;
            color: #4b5563;
        }
        .total-row.grand {
            padding-top: 10px;
            border-top: 1.5px solid #dfd3bd;
            color: #1f3d34;
            font-size: 1.18rem;
            font-weight: 800;
        }
        .qr-panel {
            margin-top: 28px;
            padding: 22px;
            border-radius: 16px;
            background: #fffdf8;
            border: 1.5px dashed #c86d51;
            display: grid;
            grid-template-columns: 200px minmax(0, 1fr);
            gap: 22px;
            align-items: center;
        }
        .qr-panel img {
            width: 200px;
            height: auto;
            border-radius: 12px;
            border: 1px solid #ded7cb;
            background: #fff;
            padding: 6px;
        }
        .qr-panel h3 { color: #1f3d34; font-size: 1.08rem; margin-bottom: 6px; }
        .qr-panel .qr-note { font-size: 0.88rem; color: #4b5563; margin-bottom: 12px; }
        .bank-details { display: grid; gap: 6px; font-size: 0.9rem; }
        .bank-row { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
        .bank-row strong { color: #1f3d34; min-width: 118px; }
        .copy-btn {
            padding: 3px 9px;
            font-size: 0.76rem;
            font-weight: 600;
            border-radius: 6px;
            border: 1px solid #d7c7a7;
            background: #ebe5db;
            color: #8a3c25;
            cursor: pointer;
        }
        .copy-btn:hover { background: #e8dcc4; }
        .inv-footer {
            margin-top: 28px;
            padding-top: 18px;
            border-top: 1px solid #ece4d4;
            font-size: 0.84rem;
            color: #6b7280;
            text-align: center;
        }
        @media (max-width: 660px) {
            .inv-header, .inv-body { padding: 22px; }
            .info-grid, .qr-panel { grid-template-columns: 1fr; }
            .inv-meta { text-align: left; }
            .qr-panel img { margin: 0 auto; }
        }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar, .copy-btn { display: none !important; }
            .invoice-sheet { box-shadow: none; border: none; border-radius: 0; max-width: 100%; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <a class="btn" href="{{ $backUrl }}">← Quay lại</a>
        <button type="button" class="btn btn-primary" onclick="window.print()">In / Xuất PDF</button>
    </div>

    <article class="invoice-sheet">
        <header class="inv-header">
            <div class="inv-brand">
                <div class="inv-logo">NTTH</div>
                <p><strong>{{ $booking->BranchName ?: 'NTTH Hotels & Resorts' }}</strong></p>
                <p>{{ $booking->Address }}</p>
                @if (!empty($booking->BranchPhone))
                    <p>Hotline: {{ $booking->BranchPhone }}</p>
                @endif
            </div>
            <div class="inv-meta">
                <h1>HOÁ ĐƠN ĐẶT PHÒNG</h1>
                <div class="inv-code">#{{ $invoiceCode }}</div>
                <p style="font-size:0.84rem;color:#cbd5e1;margin-top:4px;">Ngày lập: {{ date('H:i d/m/Y', strtotime($booking->BookedAt)) }}</p>
                @if ($booking->BookingStatus === 'Cancelled')
                    <span class="inv-status status-cancelled">Đã huỷ</span>
                @elseif ($booking->PaymentStatus === 'Paid')
                    <span class="inv-status status-paid">✓ Đã thanh toán</span>
                @else
                    <span class="inv-status status-unpaid">Chờ thanh toán</span>
                @endif
            </div>
        </header>

        <div class="inv-body">
            <section class="info-grid">
                <div class="info-box">
                    <h2>Thông tin khách hàng</h2>
                    <p><strong>{{ $guestName }}</strong></p>
                    <p>Email: {{ $booking->ContactEmail ?: '—' }}</p>
                    <p>SĐT: {{ $booking->ContactPhone ?: '—' }}</p>
                </div>
                <div class="info-box">
                    <h2>Chi tiết lưu trú</h2>
                    <p><strong>Phòng {{ $booking->RoomNumber }}</strong> · {{ $booking->RoomTier ?: $booking->RoomType }}</p>
                    <p>Nhận phòng: {{ $checkIn->format('d/m/Y') }} (từ 14:00)</p>
                    <p>Trả phòng: {{ $checkOut->format('d/m/Y') }} (trước 12:00) · <strong>{{ $nights }} đêm</strong></p>
                </div>
            </section>

            <table class="folio">
                <thead>
                    <tr>
                        <th>Hạng mục</th>
                        <th class="num">Đơn giá</th>
                        <th class="num">Số lượng</th>
                        <th class="num">Thành tiền</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><strong>Tiền phòng {{ $booking->RoomNumber }}</strong> ({{ $booking->RoomTier ?: $booking->RoomType }})</td>
                        <td class="num">{{ number_format($roomCharge / $nights, 0, ',', '.') }} ₫</td>
                        <td class="num">{{ $nights }} đêm</td>
                        <td class="num"><strong>{{ number_format($roomCharge, 0, ',', '.') }} ₫</strong></td>
                    </tr>
                    @foreach ($services as $svc)
                        <tr>
                            <td>Dịch vụ: {{ $svc->ServiceName }}</td>
                            <td class="num">{{ number_format((float) $svc->PricePerPersonPerNight, 0, ',', '.') }} ₫</td>
                            <td class="num">{{ (int) $svc->GuestCount }} khách × {{ $nights }} đêm</td>
                            <td class="num">{{ number_format($svc->LineTotal, 0, ',', '.') }} ₫</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="totals">
                <div class="total-row"><span>Tiền phòng ({{ $nights }} đêm)</span><span>{{ number_format($roomCharge, 0, ',', '.') }} ₫</span></div>
                @if ($servicesTotal > 0)
                    <div class="total-row"><span>Dịch vụ đi kèm</span><span>{{ number_format($servicesTotal, 0, ',', '.') }} ₫</span></div>
                @endif
                <div class="total-row grand"><span>Tổng cộng</span><span>{{ number_format($grandTotal, 0, ',', '.') }} ₫</span></div>
            </div>

            @if ($booking->BookingStatus !== 'Cancelled' && $booking->PaymentStatus !== 'Paid')
                <section class="qr-panel" aria-label="Thanh toán VietQR động">
                    <img src="{{ $vietQrUrl }}" alt="Mã VietQR thanh toán đơn {{ $invoiceCode }}" loading="eager">
                    <div>
                        <h3>Thanh toán nhanh qua VietQR</h3>
                        <p class="qr-note">Quét mã bằng ứng dụng ngân hàng bất kỳ — số tiền và nội dung chuyển khoản đã được điền sẵn tự động.</p>
                        <div class="bank-details">
                            <div class="bank-row"><strong>Ngân hàng:</strong><span>{{ $bankInfo['bankName'] }}</span></div>
                            <div class="bank-row"><strong>Số tài khoản:</strong><span>{{ $bankInfo['accountNo'] }}</span><button type="button" class="copy-btn" data-copy="{{ $bankInfo['accountNo'] }}">Sao chép</button></div>
                            <div class="bank-row"><strong>Chủ tài khoản:</strong><span>{{ $bankInfo['accountName'] }}</span></div>
                            <div class="bank-row"><strong>Số tiền:</strong><span>{{ number_format($grandTotal, 0, ',', '.') }} ₫</span><button type="button" class="copy-btn" data-copy="{{ (int) round($grandTotal) }}">Sao chép</button></div>
                            <div class="bank-row"><strong>Nội dung CK:</strong><span>{{ $bankInfo['memo'] }}</span><button type="button" class="copy-btn" data-copy="{{ $bankInfo['memo'] }}">Sao chép</button></div>
                        </div>
                    </div>
                </section>
            @endif

            <footer class="inv-footer">
                <p>Cảm ơn quý khách đã lựa chọn NTTH Hotels &amp; Resorts. Đây là hoá đơn điện tử được tạo tự động từ hệ thống đặt phòng.</p>
            </footer>
        </div>
    </article>

    <script>
        document.querySelectorAll('.copy-btn').forEach(btn => {
            btn.addEventListener('click', async () => {
                try {
                    await navigator.clipboard.writeText(btn.dataset.copy || '');
                    const old = btn.textContent;
                    btn.textContent = 'Đã chép';
                    setTimeout(() => { btn.textContent = old; }, 1600);
                } catch {}
            });
        });
    </script>
</body>
</html>
