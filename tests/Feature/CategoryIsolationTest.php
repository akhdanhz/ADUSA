<?php

namespace Tests\Feature;

use App\Jobs\AnalyzeReportWithAi;
use App\Models\CategoryAssignment;
use App\Models\Notification;
use App\Models\Report;
use App\Models\Tenant;
use App\Models\User;
use App\Services\EmailService;
use App\Services\GeminiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class CategoryIsolationTest extends TestCase
{
    use RefreshDatabase;

    private function seedTenantAndUsers(): array
    {
        $tenant = Tenant::create([
            'name' => 'Kampus Isolasi',
            'email' => 'info@isolasi.ac.id',
            'institution_code' => '770001',
        ]);

        $admin = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Admin Kampus',
            'email' => 'admin@isolasi.ac.id',
            'username' => 'adminiso01',
            'password' => Hash::make('Password123!'),
            'role' => 'admin_tenant',
            'is_approved' => true,
            'email_verified_at' => now(),
        ]);

        $staffFasilitas = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Staff Fasilitas',
            'email' => 'fasilitas@isolasi.ac.id',
            'username' => 'stafffas01',
            'password' => Hash::make('Password123!'),
            'role' => 'staff_tenant',
            'assigned_categories' => ['fasilitas'],
            'is_approved' => true,
            'email_verified_at' => now(),
        ]);

        $student = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Mahasiswa Uji',
            'email' => 'mhs@isolasi.ac.id',
            'username' => 'mhsiso01',
            'password' => Hash::make('Password123!'),
            'role' => 'mahasiswa',
            'is_approved' => true,
            'email_verified_at' => now(),
        ]);

        return compact('tenant', 'admin', 'staffFasilitas', 'student');
    }

    public function test_staff_only_sees_and_accesses_assigned_categories(): void
    {
        $data = $this->seedTenantAndUsers();

        $fasilitasReport = Report::create([
            'tenant_id' => $data['tenant']->id,
            'user_id' => $data['student']->id,
            'title' => 'Lampu Mati',
            'content' => 'Lampu ruang 101 mati.',
            'category' => 'fasilitas',
            'status' => 'dikirim',
        ]);

        $akademikReport = Report::create([
            'tenant_id' => $data['tenant']->id,
            'user_id' => $data['student']->id,
            'title' => 'Nilai Belum Keluar',
            'content' => 'Nilai basis data belum keluar.',
            'category' => 'akademik',
            'status' => 'dikirim',
        ]);

        $this->actingAs($data['staffFasilitas'])
            ->get(route('reports.index'))
            ->assertOk()
            ->assertSee('Lampu Mati')
            ->assertDontSee('Nilai Belum Keluar');

        $this->actingAs($data['staffFasilitas'])
            ->get(route('reports.show', $fasilitasReport))
            ->assertOk();

        $this->actingAs($data['staffFasilitas'])
            ->get(route('reports.show', $akademikReport))
            ->assertStatus(403);
    }

    public function test_manual_assignment_notifies_staff_in_app_without_email_and_grants_access(): void
    {
        Mail::fake();
        $data = $this->seedTenantAndUsers();

        $akademikReport = Report::create([
            'tenant_id' => $data['tenant']->id,
            'user_id' => $data['student']->id,
            'title' => 'Jadwal Bentrok',
            'content' => 'Jadwal UTS bentrok.',
            'category' => 'akademik',
            'status' => 'dikirim',
        ]);

        $this->actingAs($data['admin'])
            ->post(route('reports.assign', $akademikReport), [
                'assigned_to' => $data['staffFasilitas']->id,
            ])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('notifications', [
            'user_id' => $data['staffFasilitas']->id,
            'type' => 'report_assigned',
        ]);

        Mail::assertNothingSent();

        // Direct assignment grants access even though category is outside assigned_categories
        $this->actingAs($data['staffFasilitas'])
            ->get(route('reports.show', $akademikReport))
            ->assertOk();
    }

    public function test_auto_assignment_and_notify_report_submitted_do_not_email_staff(): void
    {
        Mail::fake();
        Queue::fake();
        $data = $this->seedTenantAndUsers();

        CategoryAssignment::setAssignment(
            $data['tenant']->id,
            'fasilitas',
            $data['staffFasilitas']->id
        );

        $report = Report::create([
            'tenant_id' => $data['tenant']->id,
            'user_id' => $data['student']->id,
            'title' => 'AC Rusak',
            'content' => 'AC ruang 202 mati.',
            'category' => 'fasilitas',
            'status' => 'dikirim',
        ]);

        EmailService::notifyReportSubmitted($report);
        Queue::assertPushed(\App\Jobs\SendEmailJob::class, 1);
        Queue::assertPushed(\App\Jobs\SendEmailJob::class, fn ($job) => $job->recipientEmail === 'admin@isolasi.ac.id');

        $geminiMock = $this->createMock(GeminiService::class);
        $geminiMock->method('analyzeReport')->willReturn([
            'sentimen' => 'negatif',
            'kategori' => 'fasilitas',
            'urgensi' => 'normal',
            'analisis' => 'AC ruang 202 mati.',
        ]);

        (new AnalyzeReportWithAi($report->id))->handle($geminiMock, app(\App\Services\SentimentAnalysisService::class));

        $this->assertEquals($data['staffFasilitas']->id, $report->fresh()->assigned_to);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $data['staffFasilitas']->id,
            'type' => 'report_assigned',
        ]);
        Mail::assertNothingSent();
    }
}
