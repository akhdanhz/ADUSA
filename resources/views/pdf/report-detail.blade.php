<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Dokumentasi Laporan #{{ $report->id }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 10.5px;
            line-height: 1.5;
            color: #1e293b;
            padding: 26px;
        }
        .header {
            text-align: center;
            border-bottom: 3px double #00509d;
            padding-bottom: 12px;
            margin-bottom: 18px;
        }
        .header h1 {
            font-size: 16px;
            color: #00509d;
            text-transform: uppercase;
            margin-bottom: 4px;
        }
        .header h2 {
            font-size: 12.5px;
            font-weight: bold;
            color: #334155;
            margin-bottom: 2px;
        }
        .header p {
            font-size: 9px;
            color: #64748b;
        }
        .section {
            margin-bottom: 16px;
        }
        .section-title {
            font-size: 11px;
            font-weight: bold;
            background: #ebf4ff;
            color: #003f88;
            padding: 6px 10px;
            margin-bottom: 8px;
            border-left: 4px solid #00509d;
            text-transform: uppercase;
        }
        table.info-table {
            width: 100%;
            border-collapse: collapse;
        }
        table.info-table td {
            padding: 5px 8px;
            border: 1px solid #cbd5e1;
            font-size: 10px;
            vertical-align: top;
        }
        table.info-table td.label {
            width: 24%;
            background: #f8fafc;
            font-weight: bold;
            color: #334155;
        }
        table.steps-table {
            width: 100%;
            border-collapse: collapse;
        }
        table.steps-table td {
            width: 25%;
            padding: 8px;
            border: 1px solid #cbd5e1;
            text-align: center;
            vertical-align: top;
        }
        .step-reached {
            background: #ebf4ff;
            border-color: #75adff !important;
        }
        .step-badge {
            display: inline-block;
            width: 20px;
            height: 20px;
            line-height: 20px;
            border-radius: 10px;
            font-size: 10px;
            font-weight: bold;
            margin-bottom: 4px;
        }
        .content-box {
            border: 1px solid #cbd5e1;
            background: #ffffff;
            padding: 10px 12px;
            border-radius: 4px;
            white-space: pre-wrap;
            font-size: 10px;
        }
        .comment-item {
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 8px 10px;
            margin-bottom: 8px;
            background: #f8fafc;
        }
        .comment-header {
            font-size: 9.5px;
            margin-bottom: 4px;
            color: #334155;
            border-bottom: 1px dashed #cbd5e1;
            padding-bottom: 3px;
        }
        .badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 8.5px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .status-dikirim { background: #f1f5f9; color: #475569; }
        .status-diproses { background: #fef3c7; color: #92400e; }
        .status-ditindaklanjuti { background: #dbeafe; color: #1e40af; }
        .status-selesai { background: #dcfce7; color: #166534; }
        .urgency-critical { background: #fee2e2; color: #991b1b; }
        .urgency-high { background: #ffedd5; color: #9a3412; }
        .urgency-normal { background: #e0f2fe; color: #075985; }
        .attachment-img {
            max-width: 320px;
            max-height: 220px;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            margin-top: 6px;
        }
        .footer {
            margin-top: 22px;
            padding-top: 8px;
            border-top: 1px solid #cbd5e1;
            font-size: 8.5px;
            color: #64748b;
            text-align: right;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $tenant?->name ?? 'SISTEM PELAPORAN PERGURUAN TINGGI (ADUSA)' }}</h1>
        <h2>DOKUMENTASI DETAIL LAPORAN & TINDAK LANJUT (#{{ $report->id }})</h2>
        @if($tenant?->address || $tenant?->email)
            <p>{{ $tenant->address }} {{ $tenant->email ? '• ' . $tenant->email : '' }}</p>
        @endif
    </div>

    <!-- 1. Informasi Umum Laporan -->
    <div class="section">
        <div class="section-title">1. Informasi Laporan</div>
        <table class="info-table">
            <tr>
                <td class="label">Judul Laporan</td>
                <td colspan="3"><strong>{{ $report->title }}</strong></td>
            </tr>
            <tr>
                <td class="label">ID Laporan</td>
                <td>#{{ $report->id }}</td>
                <td class="label">Tanggal Dikirim</td>
                <td>{{ $report->created_at->translatedFormat('d F Y, H:i') }} WIB</td>
            </tr>
            <tr>
                <td class="label">Kategori</td>
                <td>{{ ucfirst($report->getCategory()) }}</td>
                <td class="label">Tingkat Urgensi</td>
                <td>
                    <span class="badge urgency-{{ $report->urgency ?? 'normal' }}">
                        {{ strtoupper($report->urgency ?? 'normal') }}
                    </span>
                </td>
            </tr>
            <tr>
                <td class="label">Pelapor</td>
                <td>
                    @if($report->is_anonymous)
                        Anonim (Identitas Disembunyikan)
                    @else
                        {{ $report->user->name ?? '-' }} ({{ $report->user?->getRoleDisplayName() }})
                    @endif
                </td>
                <td class="label">Status Saat Ini</td>
                <td>
                    <span class="badge status-{{ $report->status }}">
                        {{ strtoupper($report->status) }}
                    </span>
                </td>
            </tr>
            @if($report->assignedTo)
                <tr>
                    <td class="label">Ditangani Oleh</td>
                    <td colspan="3">{{ $report->assignedTo->name }} ({{ $report->assignedTo->getRoleDisplayName() }})</td>
                </tr>
            @endif
        </table>
    </div>

    <!-- 2. Progres & Riwayat Waktu Status -->
    <div class="section">
        <div class="section-title">2. Progres & Waktu Tahapan Status</div>
        @php
            $statusSteps = [
                1 => ['key' => 'dikirim', 'label' => 'Dikirim', 'time' => $statusTimestamps['dikirim'] ?? null],
                2 => ['key' => 'diproses', 'label' => 'Diproses', 'time' => $statusTimestamps['diproses'] ?? null],
                3 => ['key' => 'ditindaklanjuti', 'label' => 'Ditindaklanjuti', 'time' => $statusTimestamps['ditindaklanjuti'] ?? null],
                4 => ['key' => 'selesai', 'label' => 'Selesai', 'time' => $statusTimestamps['selesai'] ?? null],
            ];
            $currentStep = collect($statusSteps)->search(fn ($s) => $s['key'] === $report->status) ?: 1;
        @endphp
        <table class="steps-table">
            <tr>
                @foreach($statusSteps as $num => $step)
                    @php $reached = $num <= $currentStep; @endphp
                    <td class="{{ $reached ? 'step-reached' : '' }}">
                        <div class="step-badge" style="background: {{ $reached ? '#00509d' : '#cbd5e1' }}; color: {{ $reached ? '#ffffff' : '#475569' }};">
                            {{ $num }}
                        </div>
                        <div style="font-weight: bold; color: {{ $reached ? '#003f88' : '#64748b' }}; font-size: 10px;">
                            {{ $step['label'] }}
                        </div>
                        <div style="font-size: 8.5px; color: {{ $reached ? '#334155' : '#94a3b8' }}; margin-top: 3px;">
                            @if($step['time'])
                                {{ $step['time']->translatedFormat('d M Y, H:i') }}
                            @else
                                Belum {{ strtolower($step['label']) }}
                            @endif
                        </div>
                    </td>
                @endforeach
            </tr>
        </table>
    </div>

    <!-- 3. Isi / Kronologi Laporan -->
    <div class="section">
        <div class="section-title">3. Isi & Kronologi Laporan</div>
        <div class="content-box">{{ $report->content }}</div>

        @if($reportAttachmentBase64)
            <div style="margin-top: 8px;">
                <div style="font-size: 9px; font-weight: bold; color: #475569;">Lampiran Bukti Laporan:</div>
                <img src="{{ $reportAttachmentBase64 }}" class="attachment-img" alt="Lampiran Laporan">
            </div>
        @elseif($report->attachment_path)
            <div style="margin-top: 6px; font-size: 9px; color: #475569;">
                <strong>Lampiran Dokumen:</strong> {{ basename($report->attachment_path) }}
            </div>
        @endif
    </div>

    <!-- 4. Analisis Kronologi AI (Khusus Petugas Perguruan Tinggi) -->
    @if($isStaff && ($report->ai_analysis || $report->ai_summary || $report->getClassification()))
        <div class="section">
            <div class="section-title">4. Klasifikasi & Analisis Kronologi (Internal Petugas)</div>
            <table class="info-table" style="margin-bottom: 6px;">
                <tr>
                    <td class="label">Sentimen Laporan</td>
                    <td>{{ ucfirst($report->getClassification() ?? 'netral') }}</td>
                    <td class="label">Kategori Klasifikasi</td>
                    <td>{{ ucfirst($report->getCategory()) }}</td>
                </tr>
            </table>
            @if($report->ai_analysis || $report->ai_summary)
                <div class="content-box">{{ $report->ai_analysis ?? $report->ai_summary }}</div>
            @endif
        </div>
    @endif

    <!-- 5. Riwayat Tindak Lanjut & Aksi/Resolusi -->
    <div class="section">
        <div class="section-title">{{ $isStaff && ($report->ai_analysis || $report->ai_summary || $report->getClassification()) ? '5' : '4' }}. Riwayat Komentar, Tindak Lanjut & Aksi/Resolusi</div>
        @forelse($comments as $comment)
            <div class="comment-item">
                <div class="comment-header">
                    <strong>{{ $comment->user->name ?? 'Petugas' }}</strong>
                    ({{ $comment->user?->getRoleDisplayName() }})
                    • <strong>[{{ $comment->type_label }}]</strong>
                    @if($comment->is_private)
                        <span style="color: #b45309; font-weight: bold;">[Catatan Internal]</span>
                    @endif
                    <span style="float: right; color: #64748b;">{{ $comment->created_at->translatedFormat('d M Y, H:i') }} WIB</span>
                </div>
                <div style="white-space: pre-wrap; font-size: 9.5px; color: #1e293b;">{{ $comment->content }}</div>

                @if(!empty($commentAttachments[$comment->id]))
                    <div style="margin-top: 6px;">
                        <div style="font-size: 8.5px; font-weight: bold; color: #00509d;">Bukti Lampiran {{ $comment->type_label }}:</div>
                        <img src="{{ $commentAttachments[$comment->id] }}" class="attachment-img" alt="Bukti Tindak Lanjut">
                    </div>
                @elseif($comment->attachment_path)
                    <div style="margin-top: 4px; font-size: 8.5px; color: #00509d;">
                        <strong>Dokumen Bukti:</strong> {{ basename($comment->attachment_path) }}
                    </div>
                @endif
            </div>
        @empty
            <div class="content-box" style="color: #64748b; text-align: center;">
                Belum ada catatan tindak lanjut atau aksi penyelesaian pada laporan ini.
            </div>
        @endforelse
    </div>

    <div class="footer">
        Dicetak oleh {{ $user->name }} ({{ $user->getRoleDisplayName() }}) melalui Sistem ADUSA pada {{ now()->format('d/m/Y H:i:s') }}.
    </div>
</body>
</html>
