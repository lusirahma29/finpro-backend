<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class PesertaController extends Controller
{
    // GET /admin/peserta - List semua peserta
    public function index()
    {
        $peserta = User::where('role', 'user')
                      ->orderBy('created_at', 'desc')
                      ->get()
                      ->makeVisible('password');

        return response()->json([
            'success' => true,
            'data' => $peserta
        ]);


    }

    // GET /admin/peserta/{id} - Detail peserta
    public function show($id)
    {
        $peserta = User::where('role', 'user')->find($id);

        if (!$peserta) {
            return response()->json([
                'success' => false,
                'message' => 'Peserta tidak ditemukan'
            ], 404);
        }
        $peserta->makeVisible('password');
        return response()->json([
            'success' => true,
            'data' => $peserta
        ]);
    }

    // POST /admin/peserta - Tambah peserta baru
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => ['required', 'confirmed', Password::min(8)],
            'role' => 'nullable|in:admin,user'
        ], [
                'name.required' => 'Nama wajib diisi',
                'email.required' => 'Email wajib diisi',
                'email.email' => 'Format email tidak valid',
                'email.unique' => 'Email sudah terdaftar',
                'password.required' => 'Password wajib diisi',
                'password.confirmed' => 'Konfirmasi password tidak cocok',
                'password.min' => 'Password minimal 8 karakter'
            ]
    );

        $peserta = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'] ?? 'user' // default role = user
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Peserta berhasil ditambahkan',
            'data' => $peserta
        ], 201);
    }

    // PUT /admin/peserta/{id} - Update peserta
    public function update(Request $request, $id)
    {
        $peserta = User::where('role', 'user')->find($id);

    if (!$peserta) {
        return response()->json([
            'success' => false,
            'message' => 'Peserta tidak ditemukan'
        ], 404);
    }

    $rules = [
        'name' => 'required|string|max:255',
        'email' => 'required|email|unique:users,email,' . $id,
        'role' => 'nullable|in:admin,user',
    ];

    // password opsional saat update
    if ($request->filled('password')) {
        $rules['password'] = ['confirmed', Password::min(8)];
    }

    $validated = $request->validate($rules, [
        'name.required' => 'Nama wajib diisi',
        'email.required' => 'Email wajib diisi',
        'email.email' => 'Format email tidak valid',
        'email.unique' => 'Email sudah digunakan',
        'password.confirmed' => 'Konfirmasi password tidak cocok',
        'password.min' => 'Password minimal 8 karakter'
    ]);

    $peserta->name = $validated['name'];
    $peserta->email = $validated['email'];
    $peserta->role = $validated['role'] ?? $peserta->role;

    if (!empty($validated['password'])) {
        $peserta->password = Hash::make($validated['password']);
    }

    $peserta->save();

    return response()->json([
        'success' => true,
        'message' => 'Peserta berhasil diperbarui',
        'data' => $peserta
    ]);
    }

    // DELETE /admin/peserta/{id} - Hapus peserta
    public function destroy($id)
    {
        $peserta = User::where('role', 'user')->find($id);

        if (!$peserta) {
            return response()->json([
                'success' => false,
                'message' => 'Peserta tidak ditemukan'
            ], 404);
        }

        $peserta->delete();

        return response()->json([
            'success' => true,
            'message' => 'Peserta berhasil dihapus'
        ]);
    }

}
