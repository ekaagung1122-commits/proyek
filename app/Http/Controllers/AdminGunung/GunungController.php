<?php

namespace App\Http\Controllers\AdminGunung;

use App\Models\Gunung;
use App\Models\GunungGaleri;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class GunungController extends Controller
{
    public function index()
    {
        $gunungs = Gunung::where('created_by', auth()->id())
            ->latest()
            ->paginate(10);

        return response()->json([
            'message' => 'Daftar Gunung',
            'data' => $gunungs
        ]);
    }

    public function show($id)
    {
        $gunung = Gunung::where('id', $id)
            ->where('created_by', auth()->id())
            ->firstOrFail();

        return response()->json([
            'message' => 'Detail Gunung',
            'data' => $gunung
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama' => 'required|string',
            'lokasi' => 'required|string',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'ketinggian' => 'required|integer',
            'tingkat_kesulitan' => 'nullable|in:mudah,sedang,sulit',
            'deskripsi' => 'nullable|string',
            'status' => 'sometimes|boolean',
            'foto_utama' => 'nullable|image|mimes:jpg,jpeg,png|max:4096'
        ]);

        $fotoPath = null;

        if ($request->hasFile('foto_utama')) {

            $fotoPath = $request
                ->file('foto_utama')
                ->store('gunung', 'public');
        }

        $gunung = Gunung::create([
            'nama' => $request->nama,
            'lokasi' => $request->lokasi,
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'ketinggian' => $request->ketinggian,
            'tingkat_kesulitan' => $request->tingkat_kesulitan,
            'deskripsi' => $request->deskripsi,
            'foto_utama' => $fotoPath,
            'created_by' => auth()->id(),
            'status' => $request->boolean('status', true),
        ]);

        return response()->json([
            'message' => 'Gunung berhasil dibuat',
            'data' => $gunung
        ]);
    }

    public function update(Request $request, $id)
    {
        $gunung = Gunung::where('id', $id)
            ->where('created_by', auth()->id())
            ->firstOrFail();

        $request->validate([
            'nama' => 'sometimes|required|string',
            'lokasi' => 'sometimes|required|string',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'ketinggian' => 'sometimes|required|integer',
            'tingkat_kesulitan' => 'nullable|in:mudah,sedang,sulit',
            'deskripsi' => 'nullable|string',
            'status' => 'sometimes|boolean',
            'foto_utama' => 'nullable|image|mimes:jpg,jpeg,png|max:4096'
        ]);

        if ($request->filled('nama')) {
            $gunung->nama = $request->nama;
        }

        if ($request->filled('lokasi')) {
            $gunung->lokasi = $request->lokasi;
        }

        if ($request->exists('latitude')) {
            $gunung->latitude = $request->input('latitude') ?: null;
        }

        if ($request->exists('longitude')) {
            $gunung->longitude = $request->input('longitude') ?: null;
        }

        if ($request->filled('ketinggian')) {
            $gunung->ketinggian = $request->ketinggian;
        }

        if ($request->exists('tingkat_kesulitan')) {
            $gunung->tingkat_kesulitan = $request->input('tingkat_kesulitan') ?: null;
        }

        if ($request->filled('deskripsi')) {
            $gunung->deskripsi = $request->deskripsi;
        }

        if ($request->has('status')) {
            $gunung->status = $request->boolean('status');
        }

        if ($request->hasFile('foto_utama')) {

            $fotoPath = $request
                ->file('foto_utama')
                ->store('gunung', 'public');

            $gunung->foto_utama = $fotoPath;
        }

        $gunung->save();

        return response()->json([
            'message' => 'Gunung berhasil diperbarui',
            'data' => $gunung
        ]);
    }

    public function destroy($id)
    {
        $gunung = Gunung::where('id', $id)
            ->where('created_by', auth()->id())
            ->firstOrFail();

        $gunung->delete();

        return response()->json([
            'message' => 'Gunung berhasil dihapus'
        ]);
    }

    public function tambahGaleri(Request $request, $id)
    {
        $request->validate([
            'foto' => 'required|image|mimes:jpeg,jpg,png|max:4096',
        ]);

        $gunung = Gunung::where('id', $id)
            ->where('created_by', auth()->id())
            ->firstOrFail();

        
        $fotoPath = null;

        if ($request->hasFile('foto')) {

            $fotoPath = $request
                ->file('foto')
                ->store('gunung', 'public');
        }

        $galeri = GunungGaleri::create([
            'foto' => $fotoPath,
            'caption' => $request->caption,
            'gunung_id' => $id,
        ]);

        return response()->json([
            'message' => 'Galeri berhasil ditambahkan',
            'data' => $galeri
        ]);
    }
}