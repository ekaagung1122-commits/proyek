<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Models\Promo;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PromoController extends Controller
{
    // 1. Menampilkan semua data
    public function index()
    {
        $promo = Promo::latest('id')->get();

        return response()->json([
            'message' => 'Daftar promo',
            'data' => $promo,
        ]);
    }

    // 2. Menampilkan detail data berdasarkan ID
    public function show(Promo $promo)
    {
        return response()->json([
            'message' => 'Detail promo',
            'data' => $promo,
        ]);
    }

    // 3. Menyimpan data baru ke database
    public function store(Request $request)
    {
        $validated = $request->validate([
            'kode_promo' => ['required', 'string', 'unique:promos,kode_promo'],
            'jenis_potongan' => ['required', 'in:nominal,persen'],
            'nilai_potongan' => ['required', 'integer', 'min:1'],
            'kuota' => ['required', 'integer', 'min:0'],
            'berlaku_sampai' => ['required', 'date'],
            'status_aktif' => ['sometimes', 'boolean'],
        ]);

        $promo = Promo::create($validated);

        return response()->json([
            'message' => 'Data promo berhasil ditambahkan.',
            'data' => $promo,
        ], 201);
    }

    // 4. Mengupdate data di database
    public function update(Request $request, Promo $promo)
    {
        $validated = $request->validate([
            'kode_promo' => [
                'required',
                'string',
                Rule::unique('promos', 'kode_promo')->ignore($promo->id),
            ],
            'jenis_potongan' => ['required', 'in:nominal,persen'],
            'nilai_potongan' => ['required', 'integer', 'min:1'],
            'kuota' => ['required', 'integer', 'min:0'],
            'berlaku_sampai' => ['required', 'date'],
            'status_aktif' => ['sometimes', 'boolean'],
        ]);

        $promo->update($validated);

        return response()->json([
            'message' => 'Data promo berhasil diupdate.',
            'data' => $promo->fresh(),
        ]);
    }

    // 5. Menghapus data dari database
    public function destroy(Promo $promo)
    {
        $promo->delete();

        return response()->json([
            'message' => 'Data promo berhasil dihapus.',
        ]);
    }
}
