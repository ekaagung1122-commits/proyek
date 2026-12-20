<?php

namespace App\Http\Controllers\AdminBasecamp;

use App\Http\Controllers\Controller;
use App\Models\BasecampKuota;
use App\Models\Booking;
use App\Models\Peralatan;
use App\Models\TrackingSession;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class BookingController extends Controller
{
    public function index(Request $request)
    {
        $query = Booking::with(['user', 'basecamp', 'members'])
            ->whereHas('basecamp', function ($query) {
                $query->where('admin_basecamp_id', auth()->id());
            });

        // Pencarian kode booking / nama / email pendaki.
        // Dilakukan di database supaya tiket lama (bukan hanya 10 data
        // terbaru) tetap bisa ditemukan saat validasi.
        if ($request->filled('search')) {
            $search = trim($request->input('search'));

            $query->where(function ($q) use ($search) {
                $q->where('order_id', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($user) use ($search) {
                        $user->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });

                if (is_numeric($search)) {
                    $q->orWhere('id', (int) $search);
                }

                // QR e-tiket bisa berisi kode fallback BOOK-{id}.
                if (preg_match('/^BOOK-(\d+)$/i', $search, $matches)) {
                    $q->orWhere('id', (int) $matches[1]);
                }
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $bookings = $query->latest()
            ->paginate(10)
            ->appends($request->query());

        return response()->json([
            'message' => 'Daftar Booking',
            'data' => $bookings,
        ]);
    }

    public function show($id)
    {
        $booking = Booking::with(['user', 'basecamp', 'members'])
            ->whereHas('basecamp', function ($query) {
                $query->where('admin_basecamp_id', auth()->id());
            })
            ->where('id', $id)
            ->firstOrFail();

        return response()->json([
            'message' => 'Detail Booking',
            'data' => $booking,
        ]);
    }

    public function checkin(Request $request, $id)
    {
        $booking = Booking::with('basecamp')
            ->whereHas('basecamp', function ($query) {
                $query->where('admin_basecamp_id', auth()->id());
            })
            ->where('id', $id)
            ->firstOrFail();

        if ($booking->status !== 'confirmed') {
            return response()->json([
                'message' => 'Booking belum dikonfirmasi',
            ], 400);
        }

        if ($booking->checkin_at) {
            return response()->json([
                'message' => 'Booking sudah di-check-in',
            ], 400);
        }

        $booking->checkin_at = now();
        $booking->checkin_by = auth()->id();
        $booking->save();

        NotificationService::send(
            $booking->user_id,
            'Check-in Berhasil',
            "Kamu sudah check-in di {$booking->basecamp->nama}. Selamat mendaki!",
            'checkin',
            ['booking_id' => $booking->id, 'status' => 'checked_in'],
        );

        return response()->json([
            'message' => 'Check-in berhasil',
            'data' => $booking,
        ]);
    }

    public function checkout($id)
    {
        $booking = Booking::with('basecamp')
            ->whereHas('basecamp', function ($query) {
                $query->where('admin_basecamp_id', auth()->id());
            })
            ->where('id', $id)
            ->firstOrFail();

        if ($booking->status !== 'confirmed') {
            return response()->json([
                'message' => 'Booking belum dikonfirmasi',
            ], 400);
        }

        if (! $booking->checkin_at) {
            return response()->json([
                'message' => 'Pendaki belum check-in',
            ], 400);
        }

        if ($booking->checkout_at) {
            return response()->json([
                'message' => 'Pendaki sudah check-out',
            ], 400);
        }

        $booking->update([
            'checkout_at' => now(),
            'checkout_by' => auth()->id(),
            'status' => 'completed',
        ]);

        // Tutup sesi tracking yang masih aktif saat pendaki checkout.
        TrackingSession::where('booking_id', $booking->id)
            ->where('status', 'active')
            ->update([
                'status' => 'ended',
                'ended_at' => now(),
                'ended_reason' => 'checkout',
            ]);

        NotificationService::send(
            $booking->user_id,
            'Pendakian Selesai',
            "Check-out berhasil. Terima kasih sudah mendaki di {$booking->basecamp->nama}. Jangan lupa beri ulasan!",
            'checkout',
            ['booking_id' => $booking->id, 'status' => 'completed'],
        );

        return response()->json([
            'message' => 'Check-out berhasil',
            'data' => $booking->fresh(),
        ]);
    }

    public function confirm($id)
    {
        $booking = Booking::with('basecamp')
            ->whereHas('basecamp', function ($query) {
                $query->where('admin_basecamp_id', auth()->id());
            })
            ->where('id', $id)
            ->firstOrFail();

        if ($booking->status !== 'pending') {
            return response()->json([
                'message' => 'Booking sudah diproses',
            ], 400);
        }

        if (! $booking->order_id) {
            return response()->json([
                'message' => 'Booking belum dibayar. Konfirmasi hanya bisa setelah pembayaran lunas.',
            ], 400);
        }

        $serverKey = env('MIDTRANS_SERVER_KEY');
        $isProd = env('MIDTRANS_IS_PRODUCTION', false);
        $baseUrl = $isProd ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com';
        $url = $baseUrl.'/v2/'.urlencode($booking->order_id).'/status';

        $response = Http::withoutVerifying()
            ->withBasicAuth($serverKey, '')
            ->get($url);

        if ($response->failed()) {
            return response()->json([
                'message' => 'Gagal memverifikasi status pembayaran. Coba lagi beberapa saat.',
            ], 400);
        }

        $txStatus = $response->json('transaction_status');

        if (! in_array($txStatus, ['settlement', 'capture'], true)) {
            return response()->json([
                'message' => 'Pembayaran belum lunas (status: '.($txStatus ?: 'unknown').'). Konfirmasi dibatalkan.',
            ], 400);
        }

        $booking->update([
            'status' => 'confirmed',
        ]);

        NotificationService::send(
            $booking->user_id,
            'Booking Dikonfirmasi',
            "Booking {$booking->kode_booking} sudah dikonfirmasi basecamp. E-tiket kamu aktif.",
            'booking',
            ['booking_id' => $booking->id, 'status' => 'confirmed'],
        );

        return response()->json([
            'message' => 'Booking berhasil dikonfirmasi',
            'data' => $booking->fresh(),
        ]);
    }

    /**
     * Batalkan tiket pendaki yang datanya tidak valid.
     * Kuota dan stok peralatan dikembalikan seperti saat user membatalkan.
     */
    public function cancel(Request $request, $id)
    {
        $booking = Booking::with(['basecamp', 'detailSewa.peralatan'])
            ->whereHas('basecamp', function ($query) {
                $query->where('admin_basecamp_id', auth()->id());
            })
            ->where('id', $id)
            ->firstOrFail();

        if (in_array($booking->status, ['completed', 'cancelled'], true)) {
            return response()->json([
                'message' => 'Tiket ini sudah selesai atau sudah dibatalkan',
            ], 400);
        }

        if ($booking->checkout_at) {
            return response()->json([
                'message' => 'Tiket yang sudah checkout tidak bisa dibatalkan',
            ], 400);
        }

        $alasan = trim((string) $request->input('alasan', ''));

        DB::transaction(function () use ($booking) {
            $booking = Booking::with('detailSewa.peralatan')
                ->where('id', $booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            $kuota = BasecampKuota::where('basecamp_id', $booking->basecamp_id)
                ->where('tanggal', $booking->tanggal_naik)
                ->lockForUpdate()
                ->first();

            if ($kuota) {
                $kuota->kuota_terpakai = max(
                    0,
                    (int) $kuota->kuota_terpakai - (int) $booking->jumlah_pendaki
                );
                $kuota->save();
            }

            foreach ($booking->detailSewa as $detail) {
                $alat = Peralatan::lockForUpdate()->find($detail->peralatan_id);
                if ($alat) {
                    $alat->stok = (int) $alat->stok + (int) $detail->jumlah;
                    $alat->save();
                }
            }

            TrackingSession::where('booking_id', $booking->id)
                ->where('status', 'active')
                ->update([
                    'status' => 'ended',
                    'ended_at' => now(),
                    'ended_reason' => 'cancelled_by_admin',
                ]);

            $booking->update(['status' => 'cancelled']);
        });

        $pesan = "Tiket {$booking->kode_booking} dibatalkan oleh admin basecamp.";
        if ($alasan !== '') {
            $pesan .= ' Alasan: '.$alasan;
        }

        NotificationService::send(
            $booking->user_id,
            'Tiket Dibatalkan Admin',
            $pesan,
            'booking',
            ['booking_id' => $booking->id, 'status' => 'cancelled'],
        );

        return response()->json([
            'message' => 'Tiket berhasil dibatalkan',
            'data' => $booking->fresh(['basecamp', 'user']),
        ]);
    }
}
