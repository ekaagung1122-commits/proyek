@php
    $tanggalNaik = $booking->tanggal_naik
        ? \Carbon\Carbon::parse($booking->tanggal_naik)->locale('id')->translatedFormat('d F Y')
        : '-';
    $statusLabel = ucfirst($booking->status ?? '-');
    $totalSewa = (float) ($booking->total_sewa_alat ?? 0);
    $detailSewa = $booking->detailSewa ?? collect();
    $gunungNama = $booking->basecamp->gunung->nama ?? '-';
    $basecampNama = $booking->basecamp->nama ?? '-';
    $basecampLokasi = $booking->basecamp->lokasi ?? '';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>E-Ticket {{ $booking->kode_booking }}</title>
    <style>
        @page { margin: 18mm 16mm; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            color: #1f2937;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 11px;
            line-height: 1.45;
        }
        .header-table { width: 100%; border-collapse: collapse; }
        .header-table td { vertical-align: middle; }
        .logo { width: 46px; height: auto; }
        .brand {
            color: #244275;
            font-size: 20px;
            font-weight: bold;
            letter-spacing: 1px;
        }
        .brand-sub { color: #64748b; font-size: 9px; letter-spacing: 1px; }
        .ticket-label {
            color: #244275;
            font-size: 9px;
            font-weight: bold;
            letter-spacing: 2px;
            text-align: right;
        }
        .ticket-code {
            color: #244275;
            font-size: 16px;
            font-weight: bold;
            letter-spacing: 1px;
            text-align: right;
        }
        .divider { border-top: 2px solid #244275; margin: 10px 0 14px; }
        .box {
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 14px;
        }
        .section-title {
            color: #244275;
            font-size: 9px;
            font-weight: bold;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            margin-bottom: 6px;
        }
        .data-table { width: 100%; border-collapse: collapse; }
        .data-table td { padding: 4px 0; vertical-align: top; font-size: 10.5px; }
        .data-table td.label { color: #64748b; width: 34%; }
        .data-table td.value { color: #111827; font-weight: bold; }
        .qr-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .qr-table td { vertical-align: middle; }
        .qr-box {
            width: 140px;
            text-align: center;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 8px;
        }
        .qr-image { width: 118px; height: 118px; }
        .qr-caption { color: #64748b; font-size: 8px; margin-top: 4px; }
        .info-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .info-table td { padding: 6px 0; width: 50%; vertical-align: top; }
        .note {
            background: #f1f5f9;
            border-left: 4px solid #244275;
            padding: 10px 12px;
            margin-top: 12px;
            color: #334155;
            font-size: 10px;
        }
        .items-table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        .items-table th {
            background: #e2e8f0;
            color: #244275;
            font-size: 9px;
            text-align: left;
            padding: 6px;
        }
        .items-table td { padding: 5px 6px; border-bottom: 1px solid #e2e8f0; font-size: 10px; }
        .right { text-align: right; }
        .total-table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        .total-table td { padding: 4px 0; font-size: 10.5px; }
        .total-table td.label { width: 70%; color: #64748b; }
        .total-table td.value { text-align: right; font-weight: bold; }
        .grand-total td { font-size: 14px; color: #244275; padding-top: 8px; }
        .badge {
            display: inline-block;
            border: 1px solid #244275;
            border-radius: 4px;
            color: #244275;
            font-size: 9px;
            font-weight: bold;
            letter-spacing: 1px;
            padding: 3px 8px;
            text-transform: uppercase;
        }
        .footer { margin-top: 14px; color: #94a3b8; font-size: 8.5px; text-align: center; }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td width="60%">
                @if (! empty($logoDataUri))
                    <img class="logo" src="{{ $logoDataUri }}" alt="SummitGo" />
                @endif
                <div class="brand">SUMMITGO</div>
                <div class="brand-sub">BOOKING PENDAKIAN GUNUNG</div>
            </td>
            <td width="40%" align="right">
                <div class="ticket-label">E-TICKET</div>
                <div class="ticket-code">{{ $booking->kode_booking }}</div>
                <div class="badge">{{ $statusLabel }}</div>
            </td>
        </tr>
    </table>

    <div class="divider"></div>

    <div class="box">
        <div class="section-title">Data Pemesanan</div>
        <table class="data-table">
            <tr>
                <td class="label">Nama Pemesan</td>
                <td class="value">{{ $user->name ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">Email</td>
                <td class="value">{{ $user->email ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">Gunung</td>
                <td class="value">{{ $gunungNama }}</td>
            </tr>
            <tr>
                <td class="label">Basecamp</td>
                <td class="value">
                    {{ $basecampNama }}
                    @if ($basecampLokasi)
                        <span style="color:#64748b;font-weight:normal;"> &mdash; {{ $basecampLokasi }}</span>
                    @endif
                </td>
            </tr>
            <tr>
                <td class="label">Tanggal Naik</td>
                <td class="value">{{ $tanggalNaik }}</td>
            </tr>
            <tr>
                <td class="label">Jumlah Pendaki</td>
                <td class="value">{{ $booking->jumlah_pendaki }} orang</td>
            </tr>
        </table>
    </div>

    <table class="qr-table">
        <tr>
            <td width="55%">
                <div class="box">
                    <div class="section-title">Rincian Biaya</div>
                    <table class="total-table">
                        <tr>
                            <td class="label">Harga tiket / orang</td>
                            <td class="value">Rp {{ number_format((float) $booking->harga_per_orang, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td class="label">Jumlah pendaki</td>
                            <td class="value">{{ $booking->jumlah_pendaki }} orang</td>
                        </tr>
                        <tr>
                            <td class="label">Total sewa alat</td>
                            <td class="value">Rp {{ number_format($totalSewa, 0, ',', '.') }}</td>
                        </tr>
                        @if ((float) ($booking->diskon ?? 0) > 0)
                        <tr>
                            <td class="label">Potongan promo{{ $booking->kode_promo ? ' ('.$booking->kode_promo.')' : '' }}</td>
                            <td class="value" style="color:#16a34a;">- Rp {{ number_format((float) $booking->diskon, 0, ',', '.') }}</td>
                        </tr>
                        @endif
                        <tr class="grand-total">
                            <td class="label" style="color:#244275;font-weight:bold;">TOTAL BAYAR</td>
                            <td class="value" style="color:#244275;">Rp {{ number_format((float) $booking->total_price, 0, ',', '.') }}</td>
                        </tr>
                    </table>
                </div>
            </td>
            <td width="45%" align="right">
                <table style="width:100%;border-collapse:collapse;">
                    <tr>
                        <td align="right">
                            <div class="qr-box" style="display:inline-block;">
                                <img class="qr-image" src="{{ $qrCodeDataUri }}" alt="QR {{ $booking->kode_booking }}" />
                                <div class="qr-caption">SCAN SAAT CHECK-IN</div>
                            </div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    @if ($detailSewa->count() > 0)
        <div class="box" style="margin-top:12px;">
            <div class="section-title">Sewa Peralatan</div>
            <table class="items-table">
                <thead>
                    <tr>
                        <th>Peralatan</th>
                        <th class="right">Jumlah</th>
                        <th class="right">Harga Satuan</th>
                        <th class="right">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($detailSewa as $sewa)
                        <tr>
                            <td>{{ $sewa->peralatan->nama_alat ?? 'Peralatan' }}</td>
                            <td class="right">{{ $sewa->jumlah }}</td>
                            <td class="right">Rp {{ number_format((float) $sewa->harga_satuan, 0, ',', '.') }}</td>
                            <td class="right">Rp {{ number_format((float) $sewa->subtotal, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="note">
        <strong>Tunjukkan e-ticket ini kepada petugas basecamp saat check-in.</strong><br />
        QR code akan dipindai untuk memvalidasi booking. Pastikan layar atau cetakan QR tetap jelas.
        Tiket ini hanya berlaku untuk tanggal dan basecamp yang tertera.
    </div>

    <div class="footer">
        Dicetak dari sistem SummitGo &middot; {{ now()->locale('id')->translatedFormat('d F Y H:i') }} WIB
    </div>
</body>
</html>
