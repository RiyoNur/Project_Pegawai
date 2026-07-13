<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class PegawaiController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $users = User::all();
        
        return response()->json($users->map(function ($u) {
            return [
                'id' => (string) $u->id,
                'nama' => $u->name,
                'nomor' => $u->nomor ?? '',
                'jabatan' => $u->jabatan ?? '',
                'unit' => $u->unit ?? '',
                'jumlah' => (int) $u->jumlah,
                'avatar' => $u->avatar ?? '',
                'role' => $u->role,
            ];
        }));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'nama' => 'required|string',
            'nomor' => 'required|string',
            'jabatan' => 'required|string',
            'unit' => 'required|string',
            'role' => 'required|in:Admin,Arsiparis Umum,Petugas Pencacahan',
        ]);

        // Auto-generate username from name
        $cleanName = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $data['nama']));
        $username = $cleanName . '_arsiparis';
        
        // Auto-generate avatar initials
        $words = explode(' ', $data['nama']);
        $avatar = '';
        foreach ($words as $w) {
            $avatar .= strtoupper(substr($w, 0, 1));
        }
        $avatar = substr($avatar, 0, 2);

        $user = User::create([
            'name' => $data['nama'],
            'username' => $username,
            'email' => $username . '@ardis.local',
            'password' => Hash::make('Arsipar!s2026'), // default password
            'nomor' => $data['nomor'],
            'jabatan' => $data['jabatan'],
            'unit' => $data['unit'],
            'avatar' => $avatar,
            'role' => $data['role'],
            'jumlah' => 0,
        ]);

        return response()->json([
            'id' => (string) $user->id,
            'nama' => $user->name,
            'nomor' => $user->nomor,
            'jabatan' => $user->jabatan,
            'unit' => $user->unit,
            'jumlah' => $user->jumlah,
            'avatar' => $user->avatar,
            'role' => $user->role,
        ], 201);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $data = $request->validate([
            'nama' => 'required|string',
            'nomor' => 'required|string',
            'jabatan' => 'required|string',
            'unit' => 'required|string',
            'role' => 'required|in:Admin,Arsiparis Umum,Petugas Pencacahan',
        ]);

        // Auto-generate avatar initials
        $words = explode(' ', $data['nama']);
        $avatar = '';
        foreach ($words as $w) {
            $avatar .= strtoupper(substr($w, 0, 1));
        }
        $avatar = substr($avatar, 0, 2);

        $user->update([
            'name' => $data['nama'],
            'nomor' => $data['nomor'],
            'jabatan' => $data['jabatan'],
            'unit' => $data['unit'],
            'avatar' => $avatar,
            'role' => $data['role'],
        ]);

        return response()->json([
            'id' => (string) $user->id,
            'nama' => $user->name,
            'nomor' => $user->nomor,
            'jabatan' => $user->jabatan,
            'unit' => $user->unit,
            'jumlah' => $user->jumlah,
            'avatar' => $user->avatar,
            'role' => $user->role,
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $user = User::findOrFail($id);
        $user->delete();

        return response()->json([
            'success' => true
        ]);
    }
}
