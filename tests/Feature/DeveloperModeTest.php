<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\Tenant;
use App\Models\User;
use App\Services\DeveloperModeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DeveloperModeTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_super_admin_can_access_developer_mode(): void
    {
        $tenant = Tenant::create([
            'name' => 'Kampus Dev',
            'email' => 'admin@kampusdev.ac.id',
            'institution_code' => '888001',
            'join_code' => 'DEV001',
        ]);

        $student = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Mahasiswa Dev',
            'email' => 'mhs@kampusdev.ac.id',
            'username' => 'mhsdev001',
            'password' => Hash::make('Password123!'),
            'role' => 'mahasiswa',
            'is_approved' => true,
            'email_verified_at' => now(),
        ]);

        $superAdmin = User::create([
            'name' => 'Super Admin',
            'email' => 'super@adusa.test',
            'username' => 'superdev01',
            'password' => Hash::make('Password123!'),
            'role' => 'super_admin',
            'is_approved' => true,
            'email_verified_at' => now(),
        ]);

        $this->actingAs($student)->get('/admin/developer')->assertStatus(403);
        $this->actingAs($superAdmin)->get('/admin/developer')->assertStatus(200);
    }

    public function test_bulk_store_creates_separate_reports_without_calling_gemini(): void
    {
        $tenant = Tenant::create([
            'name' => 'Amikom Demo',
            'email' => 'admin@amikomdemo.ac.id',
            'institution_code' => '888002',
            'join_code' => 'AMK001',
        ]);

        $student = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Mahasiswa Amikom',
            'email' => 'mhs@amikomdemo.ac.id',
            'username' => 'mhsamikom99',
            'password' => Hash::make('Password123!'),
            'role' => 'mahasiswa',
            'is_approved' => true,
            'email_verified_at' => now(),
        ]);

        $superAdmin = User::create([
            'name' => 'Super Admin',
            'email' => 'super2@adusa.test',
            'username' => 'superdev02',
            'password' => Hash::make('Password123!'),
            'role' => 'super_admin',
            'is_approved' => true,
            'email_verified_at' => now(),
        ]);

        $response = $this->actingAs($superAdmin)->post('/admin/developer/bulk-reports', [
            'tenant_id' => $tenant->id,
            'user_id' => $student->id,
            'bulk_text' => "Lampu Mati | Lampu ruang 101 mati sejak pagi sehingga gelap.\nAC Bocor | AC di lab komputer meneteskan air ke meja.",
        ]);

        $response->assertRedirect();
        $this->assertSame(2, Report::where('tenant_id', $tenant->id)->where('user_id', $student->id)->count());
        $this->assertSame(2, Report::where('tenant_id', $tenant->id)->whereNull('ai_sentiment')->count());
    }

    public function test_developer_mode_toggle_persists_state(): void
    {
        $superAdmin = User::create([
            'name' => 'Super Admin',
            'email' => 'super3@adusa.test',
            'username' => 'superdev03',
            'password' => Hash::make('Password123!'),
            'role' => 'super_admin',
            'is_approved' => true,
            'email_verified_at' => now(),
        ]);

        $this->actingAs($superAdmin)->post('/admin/developer/toggle', ['enabled' => '1'])->assertRedirect();
        $this->assertTrue(DeveloperModeService::isEnabled());

        $this->actingAs($superAdmin)->post('/admin/developer/toggle', ['enabled' => '0'])->assertRedirect();
        $this->assertFalse(DeveloperModeService::isEnabled());
    }
}
