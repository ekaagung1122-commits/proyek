<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Models\User;
use App\Models\Role;
use App\Http\Controllers\Controller;

use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::with('roles');

        if ($request->filled('search')) {
            $search = $request->input('search');

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $role = $request->input('role');

            $query->whereHas('roles', function ($q) use ($role) {
                $q->where('name', $role);
            });
        }

        $data = $query->latest()
            ->paginate(10)
            ->appends($request->query());

        return response()->json([
            'message' => 'Daftar User',
            'data' => $data
        ]);
    }

    public function destroy($id)
    {
        $user = User::findOrFail($id);

        $user->roles()->detach();
        $user->delete();

        return response()->json([
            'message' => 'User berhasil dihapus'
        ]);
    }

    public function removeRole($id, $role) 
    {
        $user = User::findOrFail($id);
        $role = Role::where('name', $role)->first();

        if (!$role) {
            return response()->json(['message' => 'Role tidak ditemukan'], 404);
        }

        $user->roles()->detach($role->id);

        if ($user->roles()->exists()) {
            return response()->json([
                'message' => 'user tidak memiliki role apapun',
                'data' => [
                    'user' => $user->email
                ]
            ]);
        }

        return response()->json([
            'message' => 'Role berhasil dihapus dari user',
            'data' => [
                'user' => $user->email,
                'removed_role' => $role
            ]
        ]);
    }
}
