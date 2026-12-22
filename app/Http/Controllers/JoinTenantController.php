<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class JoinTenantController extends Controller
{
    public function showRegistrationForm()
    {
        return view('auth.register-join');
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'join_code' => ['required', 'string', 'exists:tenants,join_code'],
            'name' => ['required', 'string', 'max:50', 'regex:/^[a-zA-Z\s]+$/'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'username' => ['required', 'string', 'min:8', 'max:30', 'regex:/^[a-z0-9]+$/', 'unique:users'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'role' => ['required', Rule::in(['mahasiswa', 'staff_tenant'])],
            'identity_number' => ['nullable', 'string', 'max:20', 'regex:/^[0-9.\/]+$/'],
            'phone' => ['nullable', 'string', 'regex:/^(\+62|62|0)?8[0-9]{8,13}$/'],
        ], [
            'join_code.required' => 'Kode kampus wajib diisi.',
            'join_code.exists' => 'Kode kampus tidak ditemukan atau tidak aktif.',
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.max' => 'Nama maksimal 50 karakter.',
            'name.regex' => 'Nama hanya boleh berisi huruf dan spasi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar.',
            'username.required' => 'Username wajib diisi.',
            'username.min' => 'Username minimal 8 karakter.',
            'username.max' => 'Username maksimal 30 karakter.',
            'username.regex' => 'Username hanya boleh berisi huruf kecil dan angka.',
            'username.unique' => 'Username sudah digunakan.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'role.required' => 'Peran wajib dipilih.',
            'role.in' => 'Peran yang dipilih tidak valid.',
            'identity_number.regex' => 'NIP/NIM hanya boleh berisi angka, titik (.), atau garis miring (/).',
            'phone.regex' => 'Format nomor telepon tidak valid.',
        ]);

        $tenant = Tenant::where('join_code', $validated['join_code'])->first();

        // Create user with is_approved = false
        $user = User::create([
            'tenant_id' => $tenant->id,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'username' => $validated['username'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'identity_number' => $validated['identity_number'] ?? null,
            'phone' => $this->normalizePhone($validated['phone'] ?? null),
            'is_approved' => false,
        ]);

        return redirect()->route('login')->with('success', 'Pendaftaran berhasil! Akun Anda sedang menunggu persetujuan Admin Kampus.');
    }

    protected function normalizePhone(?string $phone): ?string
    {
        if (empty($phone))
            return null;
        $phone = preg_replace('/[^0-9+]/', '', $phone);
        if (preg_match('/^0(\d+)$/', $phone, $matches))
            return '+62' . $matches[1];
        if (preg_match('/^62(\d+)$/', $phone, $matches))
            return '+62' . $matches[1];
        if (preg_match('/^8(\d+)$/', $phone, $matches))
            return '+628' . $matches[1];
        return $phone;
    }
}
