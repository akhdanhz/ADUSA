<?php

namespace Tests\Feature;

use App\Mail\TenantActivationMail;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class TenantActivationTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_tenant_registration_sends_activation_email_and_blocks_login_until_activated(): void
    {
        Mail::fake();

        $response = $this->post(route('register.store'), [
            'tenant_name' => 'Universitas Tes Aktivasi',
            'tenant_email' => 'info@utest.ac.id',
            'institution_code' => '991234',
            'phone' => '081234567890',
            'admin_name' => 'Admin Tes',
            'admin_email' => 'admin@utest.ac.id',
            'admin_username' => 'admintes01',
            'admin_password' => 'Password123!',
            'admin_password_confirmation' => 'Password123!',
        ]);

        $response->assertRedirect(route('login'));

        $admin = User::where('email', 'admin@utest.ac.id')->first();
        $this->assertNotNull($admin);
        $this->assertNull($admin->email_verified_at);

        Mail::assertSent(TenantActivationMail::class, function (TenantActivationMail $mail) {
            return $mail->hasTo('admin@utest.ac.id')
                && str_contains($mail->activationUrl, '/tenant/activate/');
        });

        // Login must be blocked before activation
        $loginResponse = $this->post(route('login'), [
            'username' => 'admintes01',
            'password' => 'Password123!',
        ]);

        $loginResponse->assertSessionHasErrors('username');
        $loginResponse->assertSessionHas('unverified_email', 'admin@utest.ac.id');
        $this->assertGuest();
    }

    public function test_signed_activation_link_activates_tenant_and_allows_login(): void
    {
        $tenant = Tenant::create([
            'name' => 'Kampus Aktivasi',
            'email' => 'info@kampusaktivasi.ac.id',
            'institution_code' => '991235',
        ]);

        $admin = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Admin Aktivasi',
            'email' => 'admin@kampusaktivasi.ac.id',
            'username' => 'adminakt01',
            'password' => Hash::make('Password123!'),
            'role' => 'admin_tenant',
            'is_approved' => true,
            'email_verified_at' => null,
        ]);

        $signedUrl = URL::temporarySignedRoute(
            'tenant.activate',
            now()->addHours(24),
            ['user' => $admin->id, 'hash' => sha1($admin->email)]
        );

        $activateResponse = $this->get($signedUrl);
        $activateResponse->assertRedirect(route('login'));
        $activateResponse->assertSessionHas('success');

        $admin->refresh();
        $this->assertNotNull($admin->email_verified_at);

        $loginResponse = $this->post(route('login'), [
            'username' => 'adminakt01',
            'password' => 'Password123!',
        ]);

        $loginResponse->assertRedirect('/dashboard/admin-tenant');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_tampered_activation_link_is_rejected(): void
    {
        $tenant = Tenant::create([
            'name' => 'Kampus Invalid',
            'email' => 'info@kampusinvalid.ac.id',
            'institution_code' => '991236',
        ]);

        $admin = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Admin Invalid',
            'email' => 'admin@kampusinvalid.ac.id',
            'username' => 'admininv01',
            'password' => Hash::make('Password123!'),
            'role' => 'admin_tenant',
            'is_approved' => true,
            'email_verified_at' => null,
        ]);

        $response = $this->get('/tenant/activate/' . $admin->id . '/' . sha1($admin->email));
        $response->assertStatus(403);
        $this->assertNull($admin->fresh()->email_verified_at);
    }

    public function test_super_admin_can_resend_and_manually_activate_tenant(): void
    {
        Mail::fake();

        $superAdmin = User::create([
            'name' => 'Super Admin',
            'email' => 'super@adusa.my.id',
            'username' => 'superadmin01',
            'password' => Hash::make('Password123!'),
            'role' => 'super_admin',
            'is_approved' => true,
            'email_verified_at' => now(),
        ]);

        $tenant = Tenant::create([
            'name' => 'Kampus Pending',
            'email' => 'info@kampuspending.ac.id',
            'institution_code' => '991237',
        ]);

        $admin = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Admin Pending',
            'email' => 'admin@kampuspending.ac.id',
            'username' => 'adminpend01',
            'password' => Hash::make('Password123!'),
            'role' => 'admin_tenant',
            'is_approved' => true,
            'email_verified_at' => null,
        ]);

        $this->actingAs($superAdmin)
            ->post(route('admin.tenant.resend-activation', $tenant))
            ->assertSessionHas('success');

        Mail::assertSent(TenantActivationMail::class, fn($mail) => $mail->hasTo('admin@kampuspending.ac.id'));

        $this->actingAs($superAdmin)
            ->post(route('admin.tenant.manual-activate', $tenant))
            ->assertSessionHas('success');

        $this->assertNotNull($admin->fresh()->email_verified_at);
    }

    public function test_admin_tenant_can_validate_replacement_email_on_profile_and_tenant_profile(): void
    {
        Mail::fake();

        $tenant = Tenant::create([
            'name' => 'Kampus Validasi',
            'email' => 'lama@kampusvalidasi.ac.id',
            'institution_code' => '991238',
        ]);

        $admin = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Admin Validasi',
            'email' => 'adminlama@kampusvalidasi.ac.id',
            'username' => 'adminval01',
            'password' => Hash::make('Password123!'),
            'role' => 'admin_tenant',
            'is_approved' => true,
            'email_verified_at' => now(),
        ]);

        $this->actingAs($admin)
            ->postJson(route('profile.validate-email'), ['email' => 'adminbaru@kampusvalidasi.ac.id'])
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->actingAs($admin)
            ->postJson(route('tenant.profile.validate-email'), ['email' => 'baru@kampusvalidasi.ac.id'])
            ->assertOk()
            ->assertJson(['success' => true]);
    }
}
