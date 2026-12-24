<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Models\User;
use App\Services\EmailService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class TenantController extends Controller
{
    /**
     * Show tenant registration form.
     */
    public function showRegistrationForm()
    {
        return view('auth.register-tenant');
    }

    /**
     * Handle tenant registration.
     */
    public function register(Request $request)
    {
        $validated = $request->validate([
            // Tenant info
            'tenant_name' => [
                'required',
                'string',
                'max:100',
            ],
            'tenant_email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('tenants', 'email'),
            ],
            'institution_code' => [
                'nullable',
                'string',
                'max:20',
                'regex:/^[0-9]+$/',
                Rule::unique('tenants', 'institution_code'),
            ],
            'phone' => [
                'nullable',
                'string',
                'regex:/^(\+62|62|0)?8[0-9]{8,13}$/',
            ],
            'address' => [
                'nullable',
                'string',
                'max:500',
            ],
            'province' => [
                'nullable',
                'string',
                'max:50',
            ],
            'city' => [
                'nullable',
                'string',
                'max:50',
            ],
            
            // Admin user info
            'admin_name' => [
                'required',
                'string',
                'max:50',
                'regex:/^[a-zA-Z\s]+$/',
            ],
            'admin_email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email'),
            ],
            'admin_username' => [
                'required',
                'string',
                'min:8',
                'max:30',
                'regex:/^[a-z0-9]+$/',
                Rule::unique('users', 'username'),
            ],
            'admin_password' => [
                'required',
                'confirmed',
                Password::min(8)
                    ->mixedCase()
                    ->numbers()
                    ->symbols(),
            ],
        ], [
            'tenant_name.required' => 'Nama kampus wajib diisi.',
            'tenant_email.unique' => 'Email kampus sudah terdaftar.',
            'institution_code.regex' => 'Kode PT hanya boleh angka.',
            'institution_code.unique' => 'Kode PT sudah terdaftar.',
            'phone.regex' => 'Format telepon tidak valid. Contoh: 08123456789 atau +628123456789',
            'admin_name.regex' => 'Nama hanya boleh huruf dan spasi.',
            'admin_username.regex' => 'Username hanya boleh huruf kecil dan angka.',
            'admin_username.min' => 'Username minimal 8 karakter.',
            'admin_email.unique' => 'Email admin sudah terdaftar.',
            'admin_username.unique' => 'Username sudah digunakan.',
            'admin_password.mixed' => 'Password harus ada huruf besar dan kecil.',
            'admin_password.numbers' => 'Password harus ada angka.',
            'admin_password.symbols' => 'Password harus ada simbol.',
        ]);

        DB::beginTransaction();
        
        try {
            $tenant = Tenant::create([
                'name' => $validated['tenant_name'],
                'email' => $validated['tenant_email'],
                'institution_code' => $validated['institution_code'] ?? null,
                'phone' => $this->normalizePhone($validated['phone'] ?? null),
                'address' => $validated['address'] ?? null,
                'province' => $validated['province'] ?? null,
                'city' => $validated['city'] ?? null,
            ]);

            // Create admin user (requires email activation)
            $admin = User::create([
                'tenant_id' => $tenant->id,
                'name' => $validated['admin_name'],
                'email' => $validated['admin_email'],
                'username' => $validated['admin_username'],
                'password' => Hash::make($validated['admin_password']),
                'role' => 'admin_tenant',
                'email_verified_at' => null,
            ]);

            DB::commit();

            try {
                EmailService::sendTenantActivation($tenant, $admin);
            } catch (\Throwable $mailError) {
                Log::error('Failed to send tenant activation email on register', [
                    'tenant_id' => $tenant->id,
                    'admin_email' => $admin->email,
                    'error' => $mailError->getMessage(),
                ]);

                return redirect()->route('login')
                    ->with('unverified_email', $admin->email)
                    ->with('error', 'Pendaftaran berhasil, namun email aktivasi gagal dikirim. Silakan klik Kirim Ulang Link Aktivasi atau hubungi Super Admin.');
            }

            return redirect()->route('login')
                ->with('success', 'Pendaftaran berhasil! Link aktivasi telah dikirim ke ' . $admin->email . '. Silakan cek inbox atau folder spam.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()
                ->with('error', 'Terjadi kesalahan. Silakan coba lagi.');
        }
    }

    /**
     * Activate new tenant admin account via signed URL.
     */
    public function activate(Request $request, User $user, string $hash)
    {
        if (!hash_equals(sha1($user->email), $hash) || $user->role !== 'admin_tenant') {
            abort(403, 'Link aktivasi tidak valid.');
        }

        if ($user->email_verified_at) {
            return redirect()->route('login')
                ->with('success', 'Akun perguruan tinggi Anda sudah aktif sebelumnya. Silakan login.');
        }

        $user->forceFill(['email_verified_at' => now()])->save();

        return redirect()->route('login')
            ->with('success', 'Aktivasi berhasil! Akun dan perguruan tinggi Anda sudah aktif. Silakan login.');
    }

    /**
     * Resend tenant activation email.
     */
    public function resendActivation(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $admin = User::where('email', $request->email)
            ->where('role', 'admin_tenant')
            ->first();

        if (!$admin || !$admin->tenant) {
            return back()->with('error', 'Email admin perguruan tinggi tidak ditemukan.');
        }

        if ($admin->email_verified_at) {
            return redirect()->route('login')
                ->with('success', 'Akun sudah aktif. Silakan langsung login.');
        }

        try {
            EmailService::sendTenantActivation($admin->tenant, $admin);
        } catch (\Throwable $e) {
            Log::error('Failed to resend tenant activation email', [
                'user_id' => $admin->id,
                'error' => $e->getMessage(),
            ]);

            return back()
                ->with('unverified_email', $admin->email)
                ->with('error', 'Gagal mengirim ulang email aktivasi. Silakan coba lagi nanti.');
        }

        return redirect()->route('login')
            ->with('success', 'Link aktivasi baru telah dikirim ke ' . $admin->email . '.');
    }

    /**
     * Show tenant profile (for admin_tenant).
     */
    public function profile()
    {
        $tenant = auth()->user()->tenant;
        return view('tenant.profile', compact('tenant'));
    }

    /**
     * Update tenant profile.
     */
    public function updateProfile(Request $request)
    {
        $tenant = auth()->user()->tenant;

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', Rule::unique('tenants')->ignore($tenant->id)],
            'institution_code' => ['nullable', 'string', 'max:20', 'regex:/^[0-9]+$/', Rule::unique('tenants')->ignore($tenant->id)],
            'phone' => ['nullable', 'string', 'regex:/^(\+62|62|0)?8[0-9]{8,13}$/'],
            'address' => 'nullable|string|max:500',
            'province' => 'nullable|string|max:50',
            'city' => 'nullable|string|max:50',
            'website' => 'nullable|url|max:255',
        ], [
            'phone.regex' => 'Format telepon tidak valid. Contoh: 08123456789 atau +628123456789',
        ]);

        // Normalize phone number before saving
        if (isset($validated['phone'])) {
            $validated['phone'] = $this->normalizePhone($validated['phone']);
        }

        $tenant->update($validated);

        return back()->with('success', 'Profil kampus berhasil diperbarui.');
    }

    /**
     * Convert phone number from local format (08xxx, 8xxx, 628xxx) to international format (+62xxx).
     */
    protected function normalizePhone(?string $phone): ?string
    {
        if (empty($phone)) {
            return null;
        }

        // Remove all non-digit characters except +
        $phone = preg_replace('/[^0-9+]/', '', $phone);

        // Convert various formats to +62
        if (preg_match('/^0(\d+)$/', $phone, $matches)) {
            // 08xxx -> +62xxx
            return '+62' . $matches[1];
        } elseif (preg_match('/^62(\d+)$/', $phone, $matches)) {
            // 628xxx -> +628xxx
            return '+62' . $matches[1];
        } elseif (preg_match('/^\+62(\d+)$/', $phone, $matches)) {
            // Already +62 format
            return '+62' . $matches[1];
        } elseif (preg_match('/^8(\d+)$/', $phone, $matches)) {
            // 8xxx -> +628xxx
            return '+628' . $matches[1];
        }

        // Return original if no pattern matches
        return $phone;
    }

    /**
     * Send validation test email to verify replacement tenant email address.
     */
    public function validateEmail(Request $request)
    {
        $tenant = auth()->user()->tenant;

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255', Rule::unique('tenants')->ignore($tenant->id)],
        ], [
            'email.required' => 'Masukkan alamat email terlebih dahulu.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email tersebut sudah digunakan perguruan tinggi lain.',
        ]);

        try {
            EmailService::sendEmailValidationTest($validated['email'], 'Profil Perguruan Tinggi ADUSA');

            return response()->json([
                'success' => true,
                'message' => 'Email validasi terkirim ke ' . $validated['email'] . '. Silakan cek inbox.',
            ]);
        } catch (\Throwable $e) {
            Log::error('Tenant email validation test failed', [
                'tenant_id' => $tenant->id,
                'email' => $validated['email'],
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal mengirim email validasi: ' . $e->getMessage(),
            ], 500);
        }
    }
}
