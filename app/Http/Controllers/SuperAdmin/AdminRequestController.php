<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Mail\RequestStatusMail;
use App\Models\AdminRequest;
use App\Models\Basecamp;
use App\Models\Role;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class AdminRequestController extends Controller
{
    public function index(Request $request)
    {
        $query = AdminRequest::with(['user', 'userByEmail', 'documents']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('request_type')) {
            $query->where('request_type', $request->request_type);
        }
        if ($request->filled('search')) {
            $search = $request->input('search');

            $query->where(function ($q) use ($search) {
                $q->where('email', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($u) use ($search) {
                        $u->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    })
                    ->orWhereHas('userByEmail', function ($u) use ($search) {
                        $u->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        $data = $query->latest()
            ->paginate(10)
            ->appends($request->query());

        // Request admin basecamp hanya menyimpan email (user_id null),
        // jadi fallback ambil data user berdasarkan email.
        $data->getCollection()->transform(function ($item) {
            if (! $item->user && $item->userByEmail) {
                $item->setRelation('user', $item->userByEmail);
            }

            $item->unsetRelation('userByEmail');

            return $item;
        });

        return response()->json([
            'message' => 'Daftar Request Admin',
            'data' => $data,
        ]);
    }

    public function show($id)
    {
        return AdminRequest::with('documents')->findOrFail($id);
    }

    public function approve(Request $request, $id)
    {
        $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        $req = AdminRequest::findOrFail($id);
        if ($req->status !== 'pending') {
            return response()->json([
                'message' => 'Request sudah diproses sebelumnya',
            ], 400);
        }

        $targetUser = null;

        if (! empty($req->user_id)) {
            $targetUser = User::find($req->user_id);
        } elseif (! empty($req->email)) {
            $targetUser = User::where('email', $req->email)->first();
        }

        $roleName = ! empty($req->basecamp_id) ? 'admin_basecamp' : 'admin_gunung';
        $role = Role::where('name', $roleName)->first();

        if ($targetUser && $role) {
            $targetUser->roles()->syncWithoutDetaching($role->id);
            if ($req->basecamp_id) {
                $basecamp = Basecamp::find($req->basecamp_id);
                if ($basecamp) {
                    $basecamp->update(['admin_basecamp_id' => $targetUser->id]);
                }
            }
        } else {
            return response()->json([
                'message' => 'Gagal menambah role karena data di VPS tidak lengkap!',
                'detail_error' => [
                    'apakah_user_ada_di_vps' => $targetUser ? 'ADA (ID: '.$targetUser->id.')' : 'TIDAK ADA/NULL (Email pengaju belum terdaftar sebagai akun di web)',
                    'nama_role_yang_dicari' => $roleName,
                    'apakah_role_ada_di_vps_db' => $role ? 'ADA (ID: '.$role->id.')' : 'TIDAK ADA/NULL',
                    'email_dari_tabel_request' => $req->email,
                ],
            ], 422);
        }

        $req->update([
            'status' => 'approved',
            'reason' => $request->reason,
        ]);

        logActivity('approve', 'admin_request', 'Super Admin menyetujui request admin ID '.$req->id);

        try {
            if (! empty($req->email)) {
                Mail::to($req->email)->send(new RequestStatusMail($req, $targetUser));
            } elseif ($targetUser && $targetUser->email) {
                Mail::to($targetUser->email)->send(new RequestStatusMail($req, $targetUser));
            }
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim email approve request admin ID '.$req->id.': '.$e->getMessage());
        }

        try {
            NotificationService::send(
                $targetUser,
                'Pengajuan Admin Disetujui',
                "Selamat! Pengajuan sebagai {$roleName} kamu telah disetujui.",
                'admin_request',
                ['request_id' => $req->id, 'status' => 'approved', 'role' => $roleName],
            );
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim notifikasi approve request admin ID '.$req->id.': '.$e->getMessage());
        }

        return response()->json([
            'message' => 'Request admin berhasil disetujui',
            'data' => ['user' => $targetUser->email, 'role' => $role->name],
        ]);
    }

    public function reject(Request $request, $id)
    {
        $req = AdminRequest::findOrFail($id);
        if ($req->status !== 'pending') {
            return response()->json([
                'message' => 'Request sudah diproses sebelumnya',
            ], 400);
        }

        $request->validate([
            'reason' => 'required|string|max:255',
        ]);

        $targetUser = null;

        if (! empty($req->user_id)) {
            $targetUser = User::find($req->user_id);
        } elseif (! empty($req->email)) {
            $targetUser = User::where('email', $req->email)->first();
        }

        $req->update([
            'status' => 'rejected',
            'reason' => $request->reason,
        ]);

        $req->refresh();

        logActivity(
            'reject',
            'admin_request',
            'Super Admin menolak request admin ID '.$req->id
        );

        try {
            $mailTo = $req->email ?: ($targetUser?->email);

            if ($mailTo) {
                Mail::to($mailTo)->send(new RequestStatusMail($req, $targetUser));
            }
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim email reject request admin ID '.$req->id.': '.$e->getMessage());
        }

        try {
            NotificationService::send(
                $targetUser,
                'Pengajuan Admin Ditolak',
                'Pengajuan admin kamu ditolak. Alasan: '.$request->reason,
                'admin_request',
                ['request_id' => $req->id, 'status' => 'rejected'],
            );
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim notifikasi reject request admin ID '.$req->id.': '.$e->getMessage());
        }

        return response()->json([
            'message' => 'Request admin berhasil ditolak',
        ]);
    }
}
