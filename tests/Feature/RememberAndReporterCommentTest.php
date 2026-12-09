<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RememberAndReporterCommentTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_with_remember_me_sets_remember_token_and_extends_session(): void
    {
        $tenant = Tenant::create([
            'name' => 'Kampus Test',
            'email' => 'admin@kampustest.ac.id',
            'institution_code' => '999001',
            'join_code' => 'TEST01',
        ]);

        $user = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Budi Mahasiswa',
            'email' => 'budi@kampustest.ac.id',
            'username' => 'budimhs01',
            'password' => Hash::make('Password123!'),
            'role' => 'mahasiswa',
            'is_approved' => true,
            'email_verified_at' => now(),
        ]);

        $response = $this->post('/login', [
            'username' => 'budimhs01',
            'password' => 'Password123!',
            'remember' => '1',
        ]);

        $response->assertRedirect();
        $response->assertCookie('remembered_username', 'budimhs01');
        $this->assertNotNull($user->fresh()->remember_token);
        $this->assertSame(60 * 24 * 30, config('session.lifetime'));
    }

    public function test_reporter_can_reply_to_own_report_but_cannot_force_private_or_action_taken(): void
    {
        $tenant = Tenant::create([
            'name' => 'Kampus Komentar',
            'email' => 'admin@komentar.ac.id',
            'institution_code' => '999002',
            'join_code' => 'KOMN01',
        ]);

        $staff = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Staff Kampus',
            'email' => 'staff@komentar.ac.id',
            'username' => 'staffkomn1',
            'password' => Hash::make('Password123!'),
            'role' => 'staff_tenant',
            'is_approved' => true,
            'email_verified_at' => now(),
        ]);

        $reporter = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Pelapor Mahasiswa',
            'email' => 'pelapor@komentar.ac.id',
            'username' => 'pelapor01',
            'password' => Hash::make('Password123!'),
            'role' => 'mahasiswa',
            'is_approved' => true,
            'email_verified_at' => now(),
        ]);

        $otherStudent = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Mahasiswa Lain',
            'email' => 'lain@komentar.ac.id',
            'username' => 'mhslain01',
            'password' => Hash::make('Password123!'),
            'role' => 'mahasiswa',
            'is_approved' => true,
            'email_verified_at' => now(),
        ]);

        $report = Report::create([
            'tenant_id' => $tenant->id,
            'user_id' => $reporter->id,
            'assigned_to' => $staff->id,
            'title' => 'Lampu Kelas Rusak',
            'content' => 'Lampu ruang 101 mati total sejak pagi.',
            'category' => 'fasilitas',
            'status' => 'in_progress',
        ]);

        // Reporter replies (even if tampering type/is_private, forced to public comment)
        $response = $this->actingAs($reporter)->post(route('reports.comments.store', $report), [
            'content' => 'Terima kasih, ruang 101 sudah bisa dicek hari ini.',
            'type' => 'action_taken',
            'is_private' => '1',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('report_comments', [
            'report_id' => $report->id,
            'user_id' => $reporter->id,
            'type' => 'comment',
            'is_private' => false,
        ]);

        // Another mahasiswa cannot comment on someone else's report
        $forbidden = $this->actingAs($otherStudent)->post(route('reports.comments.store', $report), [
            'content' => 'Coba ikut komentar di aduan orang lain.',
        ]);
        $forbidden->assertStatus(403);
    }
}
