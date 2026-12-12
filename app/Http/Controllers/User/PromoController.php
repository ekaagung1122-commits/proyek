<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Promo;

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
            ->get();

        return response()->json([
            'message' => 'Daftar promo aktif',
            'data' => $promos,
        ]);
    }
}
