<?php

namespace App\Http\Controllers;

use App\Jobs\AnalyzeReportWithAi;
use App\Models\Report;
use App\Models\Tenant;
use App\Models\User;
use App\Services\DeveloperModeService;
use App\Services\GeminiService;
use App\Services\SentimentAnalysisService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DeveloperModeController extends Controller
{
    public function index()
    {
        $devEnabled = DeveloperModeService::isEnabled();
        $tenants = Tenant::orderBy('name')->get(['id', 'name', 'join_code']);

        $pendingReports = Report::with(['tenant:id,name', 'user:id,name'])
            ->whereNull('ai_sentiment')
            ->orderBy('id')
            ->limit(100)
            ->get(['id', 'tenant_id', 'user_id', 'title', 'category', 'created_at']);

        $pendingCount = Report::whereNull('ai_sentiment')->count();

        return view('admin.developer', compact('devEnabled', 'tenants', 'pendingReports', 'pendingCount'));
    }

    public function toggle(Request $request)
    {
        $enabled = $request->boolean('enabled');
        DeveloperModeService::setEnabled($enabled);

        return back()->with('success', $enabled
            ? 'Developer Mode diaktifkan. Status/error AI akan ditampilkan di detail aduan.'
            : 'Developer Mode dimatikan.');
    }

    public function tenantStudents(Tenant $tenant)
    {
        $students = User::where('tenant_id', $tenant->id)
            ->where('role', 'mahasiswa')
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'username', 'identity_number']);

        return response()->json([
            'students' => $students,
        ]);
    }

    public function bulkStore(Request $request)
    {
        $validated = $request->validate([
            'tenant_id' => ['required', 'exists:tenants,id'],
            'user_id' => ['required', 'exists:users,id'],
            'bulk_text' => ['nullable', 'string'],
            'csv_file' => ['nullable', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);

        $student = User::where('id', $validated['user_id'])
            ->where('tenant_id', $validated['tenant_id'])
            ->where('role', 'mahasiswa')
            ->first();

        if (!$student) {
            return back()->withErrors(['user_id' => 'Mahasiswa tidak ditemukan pada tenant yang dipilih.'])->withInput();
        }

        $items = [];

        if ($request->hasFile('csv_file')) {
            $handle = fopen($request->file('csv_file')->getRealPath(), 'r');
            if ($handle !== false) {
                $header = fgetcsv($handle);
                $headerLower = array_map(fn ($h) => strtolower(trim((string) $h)), $header ?: []);
                $hasHeader = in_array('content', $headerLower, true) || in_array('isi', $headerLower, true) || in_array('title', $headerLower, true);

                if (!$hasHeader && $header) {
                    $items[] = [
                        'title' => trim((string) ($header[0] ?? '')),
                        'content' => trim((string) ($header[1] ?? $header[0] ?? '')),
                        'category' => trim((string) ($header[2] ?? '')),
                    ];
                }

                while (($row = fgetcsv($handle)) !== false) {
                    if ($hasHeader) {
                        $mapped = array_combine($headerLower, array_pad($row, count($headerLower), ''));
                        $title = trim((string) ($mapped['title'] ?? $mapped['judul'] ?? ''));
                        $content = trim((string) ($mapped['content'] ?? $mapped['isi'] ?? ''));
                        $category = trim((string) ($mapped['category'] ?? $mapped['kategori'] ?? ''));
                    } else {
                        $title = trim((string) ($row[0] ?? ''));
                        $content = trim((string) ($row[1] ?? $row[0] ?? ''));
                        $category = trim((string) ($row[2] ?? ''));
                    }
                    if ($content !== '') {
                        $items[] = compact('title', 'content', 'category');
                    }
                }
                fclose($handle);
            }
        }

        if (!empty($validated['bulk_text'])) {
            $raw = str_replace(["\r\n", "\r"], "\n", trim($validated['bulk_text']));
            $blocks = str_contains($raw, "\n---\n") ? explode("\n---\n", $raw) : explode("\n", $raw);

            foreach ($blocks as $block) {
                $block = trim($block);
                if ($block === '') {
                    continue;
                }
                if (str_contains($block, '|')) {
                    [$title, $content] = array_map('trim', explode('|', $block, 2));
                } else {
                    $title = Str::limit($block, 60, '');
                    $content = $block;
                }
                if ($content !== '') {
                    $items[] = ['title' => $title, 'content' => $content, 'category' => ''];
                }
            }
        }

        if (empty($items)) {
            return back()->withErrors(['bulk_text' => 'Masukkan minimal satu aduan melalui teks atau file CSV.'])->withInput();
        }

        $createdCount = 0;
        foreach ($items as $item) {
            $category = in_array(strtolower($item['category']), Report::CATEGORIES, true)
                ? strtolower($item['category'])
                : 'aspirasi';

            $title = $item['title'] !== '' ? Str::limit($item['title'], 100, '') : Str::limit($item['content'], 60, '');

            Report::create([
                'tenant_id' => $validated['tenant_id'],
                'user_id' => $student->id,
                'title' => $title,
                'content' => $item['content'],
                'category' => $category,
                'ai_sentiment' => null,
                'ai_category' => null,
                'ai_summary' => null,
                'ai_analysis' => null,
                'ai_urgency' => null,
                'urgency' => 'normal',
                'status' => 'dikirim',
                'is_anonymous' => false,
            ]);
            $createdCount++;
        }

        return back()->with('success', "{$createdCount} aduan berhasil dimasukkan ke antrean tanpa langsung memanggil Gemini AI.");
    }

    public function processNextAi(Request $request, GeminiService $geminiService, SentimentAnalysisService $sentimentService)
    {
        $reportQuery = Report::whereNull('ai_sentiment')->orderBy('id');
        if ($request->filled('report_id')) {
            $reportQuery->where('id', (int) $request->input('report_id'));
        }

        $report = $reportQuery->first();
        if (!$report) {
            return response()->json([
                'done' => true,
                'remaining' => 0,
                'message' => 'Semua aduan sudah diproses.',
            ]);
        }

        (new AnalyzeReportWithAi($report->id, true, []))->handle($geminiService, $sentimentService);

        $report->refresh();
        $debug = DeveloperModeService::getAiDebug($report->id);
        $remaining = Report::whereNull('ai_sentiment')->count();

        return response()->json([
            'done' => $remaining === 0,
            'remaining' => $remaining,
            'report' => [
                'id' => $report->id,
                'title' => $report->title,
                'category' => $report->ai_category ?? $report->category,
                'urgency' => $report->urgency,
                'sentiment' => $report->ai_sentiment,
            ],
            'debug' => $debug,
        ]);
    }
}
