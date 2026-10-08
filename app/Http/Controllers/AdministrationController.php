<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AdministrationController extends Controller
{
    public function index()
    {
        $users = User::orderByDesc('id')->get([
            'id',
            'full_name',
            'login',
            'role',
            'status',
            'last_login_at',
        ]);

        return response()->json([
            'users' => $users,
            'counts' => [
                'total' => User::count(),
                'admins' => User::where('role', 'Администратор')->count(),
                'methodists' => User::where('role', 'Методист')->count(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'full_name' => 'required|string|max:255',
            'login' => 'required|string|max:255|unique:users,login',
            'password' => 'required|string|min:6',
            'role' => 'required|in:Администратор,Методист',
            'status' => 'required|in:Активен,Заблокирован',
        ]);

        $data['password'] = Hash::make($data['password']);
        $user = User::create($data);

        return response()->json($user->only([
            'id',
            'full_name',
            'login',
            'role',
            'status',
            'last_login_at',
        ]), 201);
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $data = $request->validate([
            'full_name' => 'required|string|max:255',
            'login' => 'required|string|max:255|unique:users,login,' . $id,
            'role' => 'required|in:Администратор,Методист',
            'status' => 'required|in:Активен,Заблокирован',
            'password' => 'nullable|string|min:6',
        ]);

        if (!empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $user->update($data);

        return response()->json($user->fresh()->only([
            'id',
            'full_name',
            'login',
            'role',
            'status',
            'last_login_at',
        ]));
    }

    public function toggleStatus($id)
    {
        $user = User::findOrFail($id);
        $user->update([
            'status' => $user->status === 'Активен' ? 'Заблокирован' : 'Активен',
        ]);

        return response()->json([
            'message' => 'Статус пользователя изменён',
            'status' => $user->status,
        ]);
    }
}
