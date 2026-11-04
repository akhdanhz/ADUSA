<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TenantMigrationTest extends TestCase
{
    use RefreshDatabase;

    private function makeTenant(string $name, string $code): Tenant
    {
        return Tenant::create([
            'name' => $name,
            'email' => strtolower(str_replace(' ', '', $name)) . '@example.test',
            'institution_code' => $code,
            'subscription_status' => 'trial',
            'trial_ends_at' => now()->addDays(7),
        ]);
    }

    private function makeUser(Tenant $tenant, string $role, string $username): User
    {
        return User::forceCreate([
            'tenant_id' => $tenant->id,
            'name' => ucfirst($username),
            'email' => $username . '@example.test',
            'username' => $username,
            'password' => bcrypt('Password123!'),
            'role' => $role,
            'is_approved' => true,
            'email_verified_at' => now(),
        ]);
    }

    private function makeReport(Tenant $tenant, User $user, array $attrs = []): Report
    {
        return Report::create(array_merge([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'title' => 'Proyektor ruang kuliah rusak',
            'content' => 'Proyektor di ruang kuliah A2 sudah tidak berfungsi sejak minggu lalu.',
            'category' => 'fasilitas',
            'status' => 'dikirim',
        ], $attrs));
    }

    public function test_a_mahasiswa_registers_with_join_code(): void
    {
        $tenant = $this->makeTenant('Universitas A', '111111');

        $response = $this->post('/register/join', [
            'join_code' => $tenant->join_code,
            'name' => 'Mahasiswa Baru',
            'email' => 'baru@example.test',
            'username' => 'mahasiswabaru',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => 'mahasiswa',
            'identity_number' => '2021999001',
        ]);

        $response->assertRedirect(route('login'));
        $this->assertDatabaseHas('users', [
            'email' => 'baru@example.test',
            'tenant_id' => $tenant->id,
            'role' => 'mahasiswa',
            'identity_number' => '2021999001',
            'is_approved' => false,
        ]);
    }

    public function test_b_and_c_submit_report_runs_smart_triage(): void
    {
        config(['services.gemini.api_key' => 'test-key']);
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [[
                        'text' => json_encode([
                            'sentimen' => 'negatif',
                            'kategori' => 'fasilitas',
                            'urgensi' => 'high',
                            'ringkasan' => 'Proyektor ruang kuliah rusak.',
                            'analisis' => 'Fasilitas kelas terganggu.',
                        ]),
                    ]]],
                ]],
            ], 200),
        ]);

        $tenant = $this->makeTenant('Universitas A', '111111');
        $mhs = $this->makeUser($tenant, 'mahasiswa', 'mahasiswaa1');

        $response = $this->actingAs($mhs)->post(route('reports.store'), [
            'title' => 'Proyektor ruang kuliah rusak',
            'content' => 'Proyektor di ruang kuliah A2 sudah tidak berfungsi sejak minggu lalu sehingga perkuliahan terganggu.',
        ]);

        $response->assertSessionHasNoErrors();
        $report = Report::where('tenant_id', $tenant->id)->first();
        $this->assertNotNull($report, 'Report was not created');
        $this->assertSame('fasilitas', $report->ai_category);
        $this->assertSame('high', $report->ai_urgency);
        $this->assertSame('high', $report->urgency);
        $this->assertSame('negatif', $report->ai_sentiment);
        $this->assertSame('Proyektor ruang kuliah rusak.', $report->ai_summary);
        $this->assertContains($report->ai_category, Report::CATEGORIES);
    }

    public function test_d_escalation_after_5_and_12_hours(): void
    {
        $tenant = $this->makeTenant('Universitas A', '111111');
        $mhs = $this->makeUser($tenant, 'mahasiswa', 'mahasiswaa1');
        $staf = $this->makeUser($tenant, 'staf_kemahasiswaan', 'stafkemahasiswaa');
        $admin = $this->makeUser($tenant, 'admin_tenant', 'admintenanta');
        $pimpinan = $this->makeUser($tenant, 'pimpinan', 'pimpinana');

        $fresh = $this->makeReport($tenant, $mhs);
        $over5 = $this->makeReport($tenant, $mhs);
        $over12 = $this->makeReport($tenant, $mhs);
        Report::whereKey($fresh->id)->update(['created_at' => now()->subHours(2)]);
        Report::whereKey($over5->id)->update(['created_at' => now()->subHours(6)]);
        Report::whereKey($over12->id)->update(['created_at' => now()->subHours(13)]);

        Artisan::call('reports:escalate');
        $this->assertSame(0, $fresh->fresh()->escalation_level);
        $this->assertSame(1, $over5->fresh()->escalation_level);
        $this->assertSame(1, $over12->fresh()->escalation_level); // one level per run

        Artisan::call('reports:escalate');
        $this->assertSame(1, $over5->fresh()->escalation_level);
        $this->assertSame(2, $over12->fresh()->escalation_level);

        // Level 1 recipients: staf_kemahasiswaan + admin_tenant; level 2: pimpinan (+ admin_tenant)
        $this->assertDatabaseHas('notifications', ['user_id' => $staf->id, 'tenant_id' => $tenant->id, 'type' => 'escalation']);
        $this->assertDatabaseHas('notifications', ['user_id' => $pimpinan->id, 'tenant_id' => $tenant->id, 'type' => 'escalation']);
        $this->assertDatabaseMissing('notifications', ['user_id' => $mhs->id, 'type' => 'escalation']);
    }

    public function test_e_user_of_tenant_a_cannot_open_report_of_tenant_b(): void
    {
        $a = $this->makeTenant('Universitas A', '111111');
        $b = $this->makeTenant('Universitas B', '222222');
        $mhsA = $this->makeUser($a, 'mahasiswa', 'mahasiswaa1');
        $adminA = $this->makeUser($a, 'admin_tenant', 'admintenanta');
        $mhsB = $this->makeUser($b, 'mahasiswa', 'mahasiswab1');
        $reportB = $this->makeReport($b, $mhsB);

        $this->actingAs($mhsA)->get(route('reports.show', $reportB))->assertForbidden();
        $this->actingAs($adminA)->get(route('reports.show', $reportB))->assertForbidden();
    }

    public function test_f_super_admin_can_see_all_tenants(): void
    {
        $a = $this->makeTenant('Universitas A', '111111');
        $b = $this->makeTenant('Universitas B', '222222');
        $mhsA = $this->makeUser($a, 'mahasiswa', 'mahasiswaa1');
        $mhsB = $this->makeUser($b, 'mahasiswa', 'mahasiswab1');
        $reportA = $this->makeReport($a, $mhsA);
        $reportB = $this->makeReport($b, $mhsB);
        $super = User::forceCreate([
            'name' => 'Super Admin',
            'email' => 'super@example.test',
            'username' => 'superadmin',
            'password' => bcrypt('Password123!'),
            'role' => 'super_admin',
            'is_approved' => true,
            'email_verified_at' => now(),
        ]);

        $this->actingAs($super)->get(route('reports.show', $reportA))->assertOk();
        $this->actingAs($super)->get(route('reports.show', $reportB))->assertOk();
        $this->actingAs($super)->get(route('admin.tenants'))->assertOk()
            ->assertSee('Universitas A')->assertSee('Universitas B');
    }

    public function test_legacy_urls_redirect_with_301(): void
    {
        $this->get('/school/profile')->assertStatus(301)->assertRedirect('/tenant/profile');
        $this->get('/admin/schools')->assertStatus(301)->assertRedirect('/admin/tenants');
        $this->get('/dashboard/siswa')->assertStatus(301)->assertRedirect('/dashboard/mahasiswa');
    }
}

