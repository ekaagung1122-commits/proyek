<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Models\ActivityLog;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $logs = ActivityLog::with('user')
            ->when($request->filled('module'), function($query) use ($request) {
                $query->where('module', $request->module);
        })
            ->when($request->filled('search'), function($query) use ($request) {
                $search = $request->input('search');

                $query->where(function ($q) use ($search) {
                    $q->where('description', 'like', "%{$search}%")
                        ->orWhere('action', 'like', "%{$search}%")
                        ->orWhere('module', 'like', "%{$search}%")
                        ->orWhereHas('user', function ($u) use ($search) {
                            $u->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        });
                });
        })
        ->latest()
        ->paginate(10)
        ->appends($request->query());

        return response()->json([
            'message' => 'Daftar Activity Log',
            'data' => $logs
        ]);
    }
}
