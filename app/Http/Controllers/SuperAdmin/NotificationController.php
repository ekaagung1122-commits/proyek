<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class NotificationController extends Controller
{
    public function broadcast(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:120',
            'message' => 'required|string|max:1000',
            'target' => 'nullable|string|in:all,user,admin_basecamp,admin_gunung,super_admin',
        ]);

        $target = $validated['target'] ?? 'all';

        $query = User::query()->select('id');

        if ($target !== 'all') {
            $query->whereHas('roles', function ($q) use ($target) {
                $q->where('name', $target);
            });
        }

        $service = new NotificationService;
        $total = 0;

        $query->chunkById(200, function ($users) use ($validated, $target, $service, &$total) {
            $total += $service->broadcastToUsers(
                $users->pluck('id'),
                $validated['title'],
                $validated['message'],
                'broadcast',
                ['target' => $target],
            );
        });

        if (class_exists(Log::class)) {
            Log::info('Broadcast notifikasi dikirim', [
                'target' => $target,
                'total' => $total,
                'admin_id' => $request->user()?->id,
            ]);
        }

        return response()->json([
            'message' => 'Broadcast notifikasi berhasil diantrekan',
            'data' => [
                'target' => $target,
                'total_user' => $total,
            ],
        ]);
    }
}
