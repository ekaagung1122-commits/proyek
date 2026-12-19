<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Models\Promo;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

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
        $request->merge([
            'kode_promo' => strtoupper(trim((string) $request->input('kode_promo'))),
        ]);

        $validated = $request->validate([
            'kode_promo' => ['required', 'string', 'unique:promos,kode_promo'],
            'jenis_potongan' => ['required', 'in:nominal,persen'],
            'nilai_potongan' => ['required', 'integer', 'min:1'],
            'kuota' => ['required', 'integer', 'min:0'],
            'berlaku_sampai' => ['required', 'date'],
            'status_aktif' => ['sometimes', 'boolean'],
            'judul' => ['nullable', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        if ($validated['jenis_potongan'] === 'persen' && (int) $validated['nilai_potongan'] > 100) {
            throw ValidationException::withMessages([
                'nilai_potongan' => 'Nilai potongan persen maksimal 100.',
            ]);
        }

        if ($request->hasFile('gambar')) {
            $validated['gambar'] = $request
                ->file('gambar')
                ->store('promos', 'public');
        } else {
            unset($validated['gambar']);
        }

        $promo = Promo::create($validated);

        return response()->json([
            'message' => 'Data promo berhasil ditambahkan.',
            'data' => $promo,
        ], 201);
    }

    // 4. Mengupdate data di database
    public function update(Request $request, Promo $promo)
    {
        $request->merge([
            'kode_promo' => strtoupper(trim((string) $request->input('kode_promo'))),
        ]);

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
            'judul' => ['nullable', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        if ($validated['jenis_potongan'] === 'persen' && (int) $validated['nilai_potongan'] > 100) {
            throw ValidationException::withMessages([
                'nilai_potongan' => 'Nilai potongan persen maksimal 100.',
            ]);
        }

        $gambarLama = $promo->gambar;
        $gambarBaru = null;

        if ($request->hasFile('gambar')) {
            $gambarBaru = $request
                ->file('gambar')
                ->store('promos', 'public');
            $validated['gambar'] = $gambarBaru;
        } else {
            unset($validated['gambar']);
        }

        try {
            $promo->update($validated);
        } catch (\Throwable $e) {
            if ($gambarBaru) {
                Storage::disk('public')->delete($gambarBaru);
            }
            throw $e;
        }

        if ($gambarBaru && $gambarLama && $gambarLama !== $gambarBaru) {
            Storage::disk('public')->delete($gambarLama);
        }

        return response()->json([
            'message' => 'Data promo berhasil diupdate.',
            'data' => $promo->fresh(),
        ]);
    }

    // 5. Menghapus data dari database
    public function destroy(Promo $promo)
    {
        if ($promo->gambar) {
            Storage::disk('public')->delete($promo->gambar);
        }

        $promo->delete();

        return response()->json([
            'message' => 'Data promo berhasil dihapus.',
        ]);
    }
}
