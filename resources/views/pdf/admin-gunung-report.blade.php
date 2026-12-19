<style>
body {
    font-family: DejaVu Sans, sans-serif;
    font-size: 11px;
}

h2 {
    text-align: center;
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 10px;
}

th, td {
    border: 1px solid #000;
    padding: 5px;
    text-align: left;
}

th {
    background: #d9d9d9;
}

.summary td {
    border: none;
    padding: 3px 6px;
}

.text-center {
    text-align: center;
}
</style>

<h2>Laporan Admin Gunung</h2>

<p>Tanggal Cetak: {{ now()->format('d-m-Y H:i:s') }}</p>
<p>
    Periode:
    @if(($from ?? null) || ($to ?? null))
        {{ $from ?: '-' }} s/d {{ $to ?: '-' }}
    @else
        Semua Data
    @endif
</p>

<hr>

<table class="summary">
    <tr>
        <td>Total Gunung</td>
        <td>: {{ $summary['total_gunung'] }}</td>
        <td>Gunung Aktif</td>
        <td>: {{ $summary['gunung_aktif'] }}</td>
    </tr>
    <tr>
        <td>Gunung Tidak Aktif</td>
        <td>: {{ $summary['gunung_tidak_aktif'] }}</td>
        <td>Total Basecamp</td>
        <td>: {{ $summary['total_basecamp'] }}</td>
    </tr>
    <tr>
        <td>Total Galeri</td>
        <td>: {{ $summary['total_galeri'] }}</td>
        <td>Total Booking</td>
        <td>: {{ $summary['total_bookings'] }}</td>
    </tr>
    <tr>
        <td>Total Pendapatan</td>
        <td>: Rp {{ number_format($summary['total_income'], 0, ',', '.') }}</td>
        <td>Total Request</td>
        <td>: {{ $summary['total_request'] }}</td>
    </tr>
</table>

<p style="margin-top:10px;">
    Status Booking:
    Pending {{ $bookings_by_status['pending'] }} |
    Confirmed {{ $bookings_by_status['confirmed'] }} |
    Completed {{ $bookings_by_status['completed'] }} |
    Cancelled {{ $bookings_by_status['cancelled'] }}
</p>

<hr>

<h3>Rekap Per Gunung</h3>

<table>
    <thead>
        <tr>
            <th>No</th>
            <th>Nama Gunung</th>
            <th>Lokasi</th>
            <th>Status</th>
            <th>Tingkat Kesulitan</th>
            <th>Ketinggian</th>
            <th>Basecamp</th>
            <th>Galeri</th>
            <th>Booking</th>
            <th>Pendapatan</th>
        </tr>
    </thead>
    <tbody>
        @forelse($gunungData as $index => $data)
        <tr>
            <td class="text-center">{{ $index + 1 }}</td>
            <td>{{ $data['nama'] }}</td>
            <td>{{ $data['lokasi'] }}</td>
            <td>{{ $data['status_label'] }}</td>
            <td>{{ $data['tingkat_kesulitan'] ? ucfirst($data['tingkat_kesulitan']) : '-' }}</td>
            <td>{{ $data['ketinggian'] ? $data['ketinggian'] . ' mdpl' : '-' }}</td>
            <td class="text-center">{{ $data['basecamp_count'] }}</td>
            <td class="text-center">{{ $data['galeri_count'] }}</td>
            <td class="text-center">{{ $data['booking_count'] }}</td>
            <td>Rp {{ number_format($data['income'], 0, ',', '.') }}</td>
        </tr>
        @empty
        <tr>
            <td colspan="10" class="text-center">Belum ada data gunung</td>
        </tr>
        @endforelse
    </tbody>
</table>

<h3>Detail Booking</h3>

<table>
    <thead>
        <tr>
            <th>No</th>
            <th>Kode</th>
            <th>Nama Pendaki</th>
            <th>Gunung</th>
            <th>Basecamp</th>
            <th>Tanggal Naik</th>
            <th>Jumlah Pendaki</th>
            <th>Status</th>
            <th>Total</th>
        </tr>
    </thead>
    <tbody>
        @forelse($bookings as $index => $booking)
        <tr>
            <td class="text-center">{{ $index + 1 }}</td>
            <td>{{ $booking->kode_booking }}</td>
            <td>{{ $booking->user->name ?? '-' }}</td>
            <td>{{ $booking->basecamp->gunung->nama ?? '-' }}</td>
            <td>{{ $booking->basecamp->nama ?? '-' }}</td>
            <td>{{ $booking->tanggal_naik }}</td>
            <td class="text-center">{{ $booking->jumlah_pendaki }}</td>
            <td>{{ ucfirst($booking->status) }}</td>
            <td>Rp {{ number_format($booking->total_price, 0, ',', '.') }}</td>
        </tr>
        @empty
        <tr>
            <td colspan="9" class="text-center">Belum ada data booking</td>
        </tr>
        @endforelse
    </tbody>
</table>

<br><br>
<p>Dicetak oleh: {{ $user->name }}</p>

<p style="text-align:center;font-size:10px;">
Sistem Booking Pendakian
</p>
