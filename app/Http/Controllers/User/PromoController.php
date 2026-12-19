<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Promo;
use Illuminate\Http\Request;

class PromoController extends Controller
{
    /**
     * Daftar promo aktif untuk halaman publik (beranda & detail basecamp).
     */
    public function index()
    {
        $promos = Promo::query()
            ->where('status_aktif', true)
            ->whereDate('berlaku_sampai', '>=', now()->toDateString())
            ->orderBy('berlaku_sampai')
            ->get()
            ->filter(fn (Promo $promo) => $promo->alasanTidakValid() === null)
            ->values();

        return response()->json([
            'message' => 'Daftar promo aktif',
            'data' => $promos,
        ]);
    }

    /**
     * Validasi kode promo untuk estimasi potongan sebelum pembayaran.
     */
    public function validatePromo(Request $request)
    {
        $data = $request->validate([
            'kode_promo' => ['required', 'string', 'max:100'],
            'subtotal' => ['required', 'numeric', 'min:0'],
        ], [
            'kode_promo.required' => 'Kode promo wajib diisi.',
            'subtotal.required' => 'Subtotal wajib diisi.',
        ]);

        $promo = Promo::cariByKode($data['kode_promo']);
        if (! $promo) {
            return response()->json([
                'message' => 'Kode promo tidak ditemukan.',
            ], 422);
        }

        $alasan = $promo->alasanTidakValid();
        if ($alasan) {
            return response()->json([
                'message' => $alasan,
            ], 422);
        }

        $subtotal = (int) round((float) $data['subtotal']);
        $diskon = $promo->hitungDiskon($subtotal);

        return response()->json([
            'message' => 'Promo berhasil diterapkan.',
            'data' => [
                'promo' => $promo,
                'subtotal' => $subtotal,
                'diskon' => $diskon,
                'total_setelah_diskon' => max(0, $subtotal - $diskon),
                'sisa_kuota' => $promo->sisaKuota(),
            ],
        ]);
    }
}
