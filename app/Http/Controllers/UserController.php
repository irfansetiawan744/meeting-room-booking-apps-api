<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class UserController extends Controller
{
    public function index()
    {
        return response()->json(User::latest()->get());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:6',
            'phone' => 'nullable|string',
            'department' => 'nullable|string',
            'role' => 'required|in:admin,user',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048'
        ]);

        // ✅ upload photo kalau ada
        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store('users', 'public');
        }

        /**
         * ✅ password otomatis di-hash kalau User model sudah pakai:
         * protected $casts = ['password' => 'hashed'];
         * jadi tidak perlu Hash::make() atau bcrypt()
         */

        $user = User::create($data);

        return response()->json($user, 201);
    }

    public function show(User $user)
    {
        return response()->json($user);
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'password' => 'nullable|min:6',
            'phone' => 'nullable|string',
            'department' => 'nullable|string',
            'role' => 'required|in:admin,user',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048'
        ]);

        // ✅ kalau password kosong, jangan update
        if (empty($data['password'])) {
            unset($data['password']);
        }

        // ✅ jika upload foto baru
        if ($request->hasFile('photo')) {
            // hapus foto lama dulu
            if ($user->photo && Storage::disk('public')->exists($user->photo)) {
                Storage::disk('public')->delete($user->photo);
            }

            $data['photo'] = $request->file('photo')->store('users', 'public');
        }

        $user->update($data);

        return response()->json($user);
    }

    public function destroy(User $user)
    {
        // ✅ hapus foto juga kalau ada
        if ($user->photo && Storage::disk('public')->exists($user->photo)) {
            Storage::disk('public')->delete($user->photo);
        }

        $user->delete();

        return response()->json(['message' => 'User deleted']);
    }
}
