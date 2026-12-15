<?php

namespace App\Http\Controllers\User;

use Illuminate\Support\Facades\Storage;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function show()
    {
        return response()->json([
            'message' => 'Profile User',
            'data' => auth()->user(),
        ]);
    }

    public function update(Request $request)
    {
        $user = auth()->user();

        $validatedData = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'phone' => 'nullable|string|max:20',
            'alamat' => 'nullable|string|max:255',
            'foto' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:2048|dimensions:max_width=2000,max_height=2000',
            'tanggal_lahir' => 'nullable|date',
            'jenis_kelamin' => 'nullable|in:L,P',
            'experience_level' => 'nullable|in:beginner,intermediate,advanced',
            'preferensi' => 'nullable|array',
            'preferensi.lokasi_favorit' => 'nullable|string|max:255',
            'preferensi.budget_sewa' => 'nullable|numeric|min:0',
            'preferensi.alat_dimiliki' => 'nullable|array',
            'preferensi.alat_dimiliki.*' => 'nullable|string|max:100',
        ]);

        $fotoLama = $user->foto;
        $fotoBaru = null;

        if ($request->hasFile('foto')) {
            $fotoBaru = $request->file('foto')->store('profiles', 'public');

            if (!$fotoBaru) {
                return response()->json([
                    'message' => 'Gagal menyimpan foto profil.',
                ], 500);
            }

            $validatedData['foto'] = $fotoBaru;
        }

        try {
            $user->update($validatedData);
        } catch (\Throwable $e) {
            if ($fotoBaru) {
                Storage::disk('public')->delete($fotoBaru);
            }
            throw $e;
        }

        if ($fotoBaru && $fotoLama && $fotoLama !== $fotoBaru) {
            Storage::disk('public')->delete($fotoLama);
        }

        return response()->json([
            'message' => 'Profile berhasil diperbarui',
            'user' => $user->fresh(),
        ]);
    }

    public function uploadFoto(Request $request)
    {
        $user = auth()->user();

        $request->validate([
            'foto' => [
                'required',
                'image',
                'mimes:jpeg,jpg,png,webp',
                'max:2048',
                'dimensions:max_width=2000,max_height=2000',
            ],
        ], [
            'foto.required' => 'Foto profil wajib dipilih.',
            'foto.image' => 'File harus berupa gambar.',
            'foto.mimes' => 'Format foto harus JPG, PNG, atau WEBP.',
            'foto.max' => 'Ukuran foto maksimal 2MB.',
            'foto.dimensions' => 'Dimensi foto maksimal 2000x2000 piksel.',
            'foto.uploaded' => 'Foto gagal diunggah. Pastikan ukuran file tidak melebihi batas server.',
        ]);

        $fotoLama = $user->foto;
        $fotoBaru = $request->file('foto')->store('profiles', 'public');

        if (!$fotoBaru) {
            return response()->json([
                'message' => 'Gagal menyimpan foto profil.',
            ], 500);
        }

        try {
            $user->update([
                'foto' => $fotoBaru,
            ]);
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($fotoBaru);
            throw $e;
        }

        if ($fotoLama && $fotoLama !== $fotoBaru) {
            Storage::disk('public')->delete($fotoLama);
        }

        return response()->json([
            'message' => 'Foto profil berhasil diunggah',
            'data' => $user->fresh(),
        ]);
    }

    public function changePassword(Request $request)
    {
        $user = auth()->user();

        $validatedData = $request->validate([
            'current_password' => 'required',
            'new_password' => 'required|string|min:8|confirmed',
        ]);

        if (!\Hash::check($validatedData['current_password'], $user->password)) {
            return response()->json([
                'message' => 'Password salah'
            ], 400);
        }

        $user->update([
            'password' => \Hash::make($validatedData['new_password']),
        ]);

        return response()->json([
            'message' => 'Password berhasil diubah'
        ]);
    }
}
