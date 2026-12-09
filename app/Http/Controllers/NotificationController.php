<?php

namespace App\Http\Controllers;

use App\Models\DeviceToken;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $notifications = $request->user()
            ->notifications()
            ->latest()
            ->paginate(15)
            ->appends($request->query());

        $notifications->through(function ($notification) {
            $data = $notification->data ?? [];

            return [
                'id' => $notification->id,
                'title' => $data['title'] ?? 'Notifikasi',
                'message' => $data['message'] ?? '',
                'type' => $data['type'] ?? 'system',
                'data' => $data['data'] ?? [],
                'created_at' => optional($notification->created_at)->toIso8601String(),
                'read_at' => optional($notification->read_at)->toIso8601String(),
                'is_read' => $notification->read_at !== null,
            ];
        });

        return response()->json([
            'message' => 'Daftar Notifikasi',
            'data' => $notifications,
        ]);
    }

    public function unreadCount(Request $request)
    {
        return response()->json([
            'message' => 'Jumlah Notifikasi Belum Dibaca',
            'data' => [
                'unread_count' => $request->user()->notifications()->whereNull('read_at')->count(),
            ],
        ]);
    }

    public function read(Request $request, $id)
    {
        $notification = $request->user()
            ->notifications()
            ->where('id', $id)
            ->firstOrFail();

        if (! $notification->read_at) {
            $notification->markAsRead();
        }

        return response()->json([
            'message' => 'Notifikasi berhasil ditandai sebagai dibaca',
        ]);
    }

    public function unread(Request $request, $id)
    {
        $notification = $request->user()
            ->notifications()
            ->where('id', $id)
            ->firstOrFail();

        $notification->update(['read_at' => null]);

        return response()->json([
            'message' => 'Notifikasi berhasil ditandai sebagai belum dibaca',
        ]);
    }

    public function readAll(Request $request)
    {
        $request->user()->notifications()->whereNull('read_at')->update(['read_at' => now()]);

        return response()->json([
            'message' => 'Semua notifikasi berhasil ditandai sebagai dibaca',
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $notification = $request->user()
            ->notifications()
            ->where('id', $id)
            ->firstOrFail();

        $notification->delete();

        return response()->json([
            'message' => 'Notifikasi berhasil dihapus',
        ]);
    }

    public function clearAll(Request $request)
    {
        $request->user()->notifications()->delete();

        return response()->json([
            'message' => 'Semua notifikasi berhasil dihapus',
        ]);
    }

    /**
     * Simpan / perbarui token FCM milik device yang sedang login.
     */
    public function registerDevice(Request $request)
    {
        $validated = $request->validate([
            'token' => 'required|string|max:512',
            'platform' => 'nullable|string|in:android,ios,web,other',
        ]);

        DeviceToken::updateOrCreate(
            ['token' => $validated['token']],
            [
                'user_id' => $request->user()->id,
                'platform' => $validated['platform'] ?? 'other',
                'last_seen_at' => now(),
            ]
        );

        return response()->json([
            'message' => 'Token perangkat berhasil disimpan',
        ]);
    }

    /**
     * Hapus token FCM saat user logout.
     */
    public function unregisterDevice(Request $request)
    {
        $validated = $request->validate([
            'token' => 'required|string|max:512',
        ]);

        DeviceToken::where('user_id', $request->user()->id)
            ->where('token', $validated['token'])
            ->delete();

        return response()->json([
            'message' => 'Token perangkat berhasil dihapus',
        ]);
    }
}
