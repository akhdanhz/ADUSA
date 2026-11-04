<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Models\LecturerCase;
use App\Models\CaseLecturerFollowUp;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LecturerCaseController extends Controller
{
    /**
     * Display a listing of lecturer cases.
     * Access: pimpinan, admin_tenant only
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        
        $query = LecturerCase::with(['lecturer', 'handler', 'tenant'])
            ->where('tenant_id', $user->tenant_id)
            ->latest();

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter by priority
        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('case_number', 'like', "%{$search}%")
                  ->orWhereHas('lecturer', function ($q) use ($search) {
                      $q->where('name', 'like', "%{$search}%");
                  });
            });
        }

        $cases = $query->paginate(15);
        
        // Get available reports for creating case (lecturer reports - has lecturer accused)
        $availableReports = Report::where('tenant_id', $user->tenant_id)
            ->where('status', '!=', 'selesai')
            ->whereHas('accusedUsers', function ($q) {
                // Reports about lecturers
                $q->whereIn('role', ['dosen', 'staf_kemahasiswaan']);
            })
            ->whereDoesntHave('lecturerCases') // Not already in a case
            ->with('user')
            ->latest()
            ->get();

        return view('lecturer-cases.index', compact('cases', 'availableReports'));
    }

    /**
     * Store a newly created lecturer case.
     */
    public function store(Request $request)
    {
        $user = auth()->user();

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'summary' => ['nullable', 'string', 'max:1000'],
            'priority' => ['required', Rule::in(['low', 'medium', 'high', 'critical'])],
            'report_ids' => ['nullable', 'array'],
            'report_ids.*' => ['exists:reports,id'],
        ]);

        $case = LecturerCase::create([
            'tenant_id' => $user->tenant_id,
            'lecturer_id' => null, // No longer required
            'handler_id' => $user->id,
            'title' => $validated['title'],
            'summary' => $validated['summary'],
            'priority' => $validated['priority'],
            'status' => 'open',
        ]);

        // Link selected reports and update their status
        if (!empty($validated['report_ids'])) {
            $reports = Report::whereIn('id', $validated['report_ids'])
                ->where('tenant_id', $user->tenant_id)
                ->get();
            
            foreach ($reports as $report) {
                $case->reports()->attach($report->id);
                // Auto-update report status to 'diproses' when linked
                if ($report->status === 'dikirim') {
                    $report->update(['status' => 'diproses']);
                }
            }
        }

        return redirect()->route('lecturer-cases.show', $case)
            ->with('success', 'Kasus dosen baru berhasil dibuat.');
    }

    /**
     * Display the specified lecturer case.
     */
    public function show(LecturerCase $lecturerCase)
    {
        $user = auth()->user();

        if ($lecturerCase->tenant_id !== $user->tenant_id && !$user->isSuperAdmin()) {
            abort(403);
        }

        $lecturerCase->load(['lecturer', 'handler', 'reports.user', 'followUps.conductor']);

        // Get unlinked reports (not yet linked to this case)
        $availableReports = Report::where('tenant_id', $user->tenant_id)
            ->whereDoesntHave('lecturerCases', function ($query) use ($lecturerCase) {
                $query->where('lecturer_case_id', $lecturerCase->id);
            })
            ->latest()
            ->limit(20)
            ->get();

        return view('lecturer-cases.show', compact('lecturerCase', 'availableReports'));
    }

    /**
     * Update the specified lecturer case.
     */
    public function update(Request $request, LecturerCase $lecturerCase)
    {
        $user = auth()->user();

        if ($lecturerCase->tenant_id !== $user->tenant_id && !$user->isSuperAdmin()) {
            abort(403);
        }

        $validated = $request->validate([
            'title' => ['sometimes', 'string', 'max:200'],
            'summary' => ['nullable', 'string', 'max:1000'],
            'priority' => ['sometimes', Rule::in(['low', 'medium', 'high', 'critical'])],
            'status' => ['sometimes', Rule::in(['open', 'in_progress', 'resolved', 'closed'])],
        ]);

        // Don't allow changing status to resolved without resolution notes
        if (isset($validated['status']) && in_array($validated['status'], ['resolved', 'closed'])) {
            if (empty($lecturerCase->resolution_notes)) {
                return back()->with('error', 'Mohon lengkapi catatan penyelesaian terlebih dahulu.');
            }
        }

        $lecturerCase->update($validated);

        return back()->with('success', 'Kasus berhasil diperbarui.');
    }

    /**
     * Resolve a lecturer case.
     */
    public function resolve(Request $request, LecturerCase $lecturerCase)
    {
        $user = auth()->user();

        if ($lecturerCase->tenant_id !== $user->tenant_id && !$user->isSuperAdmin()) {
            abort(403);
        }

        $validated = $request->validate([
            'resolution_notes' => ['required', 'string', 'max:2000'],
            'resolution_outcome' => ['required', Rule::in(array_keys(LecturerCase::OUTCOMES))],
        ]);

        $lecturerCase->update([
            'resolution_notes' => $validated['resolution_notes'],
            'resolution_outcome' => $validated['resolution_outcome'],
            'status' => 'resolved',
            'resolved_at' => now(),
        ]);

        // Auto-complete all linked reports and update indexes
        foreach ($lecturerCase->reports as $report) {
            if ($report->status !== 'selesai') {
                $report->update(['status' => 'selesai']);
                // Update accused indexes when report is completed
                $report->updateAccusedIndexes();
            }
        }

        return back()->with('success', 'Kasus berhasil diselesaikan. Semua laporan terkait juga ditandai selesai.');
    }

    /**
     * Add a follow-up to a lecturer case.
     */
    public function addFollowUp(Request $request, LecturerCase $lecturerCase)
    {
        $user = auth()->user();

        if ($lecturerCase->tenant_id !== $user->tenant_id && !$user->isSuperAdmin()) {
            abort(403);
        }

        $validated = $request->validate([
            'type' => ['required', Rule::in(array_keys(CaseLecturerFollowUp::TYPES))],
            'follow_up_date' => ['required', 'date'],
            'notes' => ['required', 'string', 'max:2000'],
            'outcome' => ['nullable', 'string', 'max:500'],
            'next_action' => ['nullable', 'string', 'max:200'],
            'next_follow_up_date' => ['nullable', 'date', 'after:today'],
        ]);

        $lecturerCase->followUps()->create([
            'conducted_by' => $user->id,
            ...$validated,
        ]);

        // Update case status to in_progress if it was open
        if ($lecturerCase->status === 'open') {
            $lecturerCase->update(['status' => 'in_progress']);
        }

        return back()->with('success', 'Catatan tindak lanjut berhasil ditambahkan.');
    }

    /**
     * Link a report to a lecturer case.
     */
    public function linkReport(Request $request, LecturerCase $lecturerCase)
    {
        $user = auth()->user();

        if ($lecturerCase->tenant_id !== $user->tenant_id && !$user->isSuperAdmin()) {
            abort(403);
        }

        $validated = $request->validate([
            'report_id' => ['required', 'exists:reports,id'],
        ]);

        // Verify report belongs to same tenant
        $report = Report::where('id', $validated['report_id'])
            ->where('tenant_id', $user->tenant_id)
            ->firstOrFail();

        $lecturerCase->reports()->syncWithoutDetaching([$report->id]);

        // Auto-update report status to 'diproses' when linked
        if ($report->status === 'dikirim') {
            $report->update(['status' => 'diproses']);
        }

        return back()->with('success', 'Laporan berhasil ditautkan ke kasus.');
    }

    /**
     * Lecturer profile with all their cases and reports.
     */
    public function lecturerProfile(User $lecturer)
    {
        $user = auth()->user();

        if ($lecturer->tenant_id !== $user->tenant_id && !$user->isSuperAdmin()) {
            abort(403);
        }

        // Only allow viewing profiles of lecturers/staff
        if (!in_array($lecturer->role, ['dosen', 'staf_kemahasiswaan'])) {
            abort(404);
        }

        $cases = LecturerCase::where('lecturer_id', $lecturer->id)
            ->with(['handler', 'followUps'])
            ->latest()
            ->get();

        // Get reports where lecturer is accused
        $reports = Report::whereHas('accusedUsers', function ($q) use ($lecturer) {
            $q->where('users.id', $lecturer->id);
        })
            ->latest()
            ->get();

        // Stats
        $stats = [
            'total_cases' => $cases->count(),
            'open_cases' => $cases->where('status', 'open')->count(),
            'resolved_cases' => $cases->whereIn('status', ['resolved', 'closed'])->count(),
            'total_reports' => $reports->count(),
            'negative_reports' => $reports->filter(fn($r) => $r->getClassification() === 'negatif')->count(),
        ];

        return view('lecturer-cases.profile', compact('lecturer', 'cases', 'reports', 'stats'));
    }

    /**
     * Reassign case to a different handler.
     */
    public function reassignCase(Request $request, LecturerCase $lecturerCase)
    {
        $user = auth()->user();

        // Only admin and manajemen can reassign
        if (!$user->hasAnyRole(['admin_tenant', 'pimpinan']) && !$user->isSuperAdmin()) {
            abort(403);
        }

        if ($lecturerCase->tenant_id !== $user->tenant_id && !$user->isSuperAdmin()) {
            abort(403);
        }

        $validated = $request->validate([
            'handler_id' => ['required', 'exists:users,id'],
        ]);

        // Verify new handler is from same tenant and has appropriate role
        $newHandler = User::where('id', $validated['handler_id'])
            ->where('tenant_id', $lecturerCase->tenant_id)
            ->whereIn('role', ['admin_tenant', 'pimpinan'])
            ->first();

        if (!$newHandler) {
            return back()->withErrors(['handler_id' => 'Handler tidak valid atau tidak memiliki akses.']);
        }

        $oldHandlerId = $lecturerCase->handler_id;
        $lecturerCase->update(['handler_id' => $validated['handler_id']]);

        // Notify new handler
        \App\Models\Notification::create([
            'user_id' => $validated['handler_id'],
            'tenant_id' => $lecturerCase->tenant_id,
            'type' => 'case_assigned',
            'title' => 'Kasus Dosen Ditugaskan',
            'message' => "Anda ditugaskan untuk menangani kasus dosen '{$lecturerCase->title}'",
            'data' => ['case_id' => $lecturerCase->id],
        ]);

        return back()->with('success', 'Kasus berhasil ditugaskan ulang ke ' . $newHandler->name);
    }
}
