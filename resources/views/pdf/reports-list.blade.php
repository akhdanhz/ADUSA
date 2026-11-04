<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Dokumentasi Daftar Laporan</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 10px;
            line-height: 1.45;
            color: #1e293b;
            padding: 24px;
        }
        .header {
            text-align: center;
            border-bottom: 3px double #00509d;
            padding-bottom: 12px;
            margin-bottom: 16px;
        }
        .header h1 {
            font-size: 16px;
            color: #00509d;
            text-transform: uppercase;
            margin-bottom: 4px;
        }
        .header h2 {
            font-size: 12px;
            font-weight: bold;
            color: #334155;
            margin-bottom: 2px;
        }
        .header p {
            font-size: 9px;
            color: #64748b;
        }
        .meta-bar {
            width: 100%;
            background: #ebf4ff;
            border: 1px solid #a3c9ff;
            border-radius: 4px;
            padding: 8px 12px;
            margin-bottom: 14px;
        }
        .meta-bar table {
            width: 100%;
            border-collapse: collapse;
        }
        .meta-bar td {
            font-size: 9.5px;
            color: #1e3a8a;
            padding: 2px 4px;
        }
        .stats-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }
        .stats-table td {
            width: 20%;
            text-align: center;
            padding: 8px 6px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
        }
        .stats-num {
            font-size: 16px;
            font-weight: bold;
            color: #00509d;
        }
        .stats-lbl {
            font-size: 8.5px;
            color: #475569;
            margin-top: 2px;
            text-transform: uppercase;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9px;
        }
        table.data-table th {
            background: #00509d;
            color: #ffffff;
            padding: 7px 6px;
            text-align: left;
            border: 1px solid #003f88;
        }
        table.data-table td {
            padding: 6px;
            border: 1px solid #cbd5e1;
            vertical-align: top;
        }
        table.data-table tr:nth-child(even) {
            background: #f8fafc;
        }
        .badge {
            display: inline-block;
            padding: 2px 5px;
            border-radius: 3px;
            font-size: 8px;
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
        .footer {
            margin-top: 20px;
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
        <h2>
            @if($isStaff)
                DOKUMENTASI REKAPITULASI LAPORAN PERGURUAN TINGGI
            @else
                DOKUMENTASI RIWAYAT LAPORAN SAYA ({{ strtoupper($user->getRoleDisplayName()) }})
            @endif
        </h2>
        @if($tenant?->address || $tenant?->email)
            <p>{{ $tenant->address }} {{ $tenant->email ? '• ' . $tenant->email : '' }}</p>
        @endif
    </div>

    <div class="meta-bar">
        <table>
            <tr>
                <td><strong>Dicetak Oleh:</strong> {{ $user->name }} ({{ $user->getRoleDisplayName() }})</td>
                <td><strong>Tanggal Cetak:</strong> {{ now()->translatedFormat('d F Y, H:i') }} WIB</td>
            </tr>
            @if(!empty($activeFilters))
                <tr>
                    <td colspan="2"><strong>Filter Aktif:</strong> {{ implode(' | ', $activeFilters) }}</td>
                </tr>
            @endif
        </table>
    </div>

    <table class="stats-table">
        <tr>
            <td>
                <div class="stats-num">{{ $stats['total'] }}</div>
                <div class="stats-lbl">Total Laporan</div>
            </td>
            <td>
                <div class="stats-num" style="color: #475569;">{{ $stats['dikirim'] }}</div>
                <div class="stats-lbl">Dikirim</div>
            </td>
            <td>
                <div class="stats-num" style="color: #ca8a04;">{{ $stats['diproses'] }}</div>
                <div class="stats-lbl">Diproses</div>
            </td>
            <td>
                <div class="stats-num" style="color: #2563eb;">{{ $stats['ditindaklanjuti'] }}</div>
                <div class="stats-lbl">Ditindaklanjuti</div>
            </td>
            <td>
                <div class="stats-num" style="color: #16a34a;">{{ $stats['selesai'] }}</div>
                <div class="stats-lbl">Selesai</div>
            </td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 4%;">No</th>
                <th style="width: 11%;">Tanggal</th>
                @if($isStaff)
                    <th style="width: 14%;">Pelapor</th>
                @endif
                <th style="width: {{ $isStaff ? '24%' : '30%' }};">Judul & Isi Ringkas</th>
                <th style="width: 10%;">Kategori</th>
                <th style="width: 9%;">Urgensi</th>
                <th style="width: 11%;">Status</th>
                <th style="width: {{ $isStaff ? '17%' : '25%' }};">Tindak Lanjut / Resolusi Terakhir</th>
            </tr>
        </thead>
        <tbody>
            @forelse($reports as $idx => $report)
                @php
                    $latestPublicComment = $report->comments
                        ->where('is_private', false)
                        ->sortByDesc('created_at')
                        ->first();
                @endphp
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td>{{ $report->created_at->format('d/m/Y H:i') }}</td>
                    @if($isStaff)
                        <td>
                            @if($report->is_anonymous)
                                <em>Anonim</em>
                            @else
                                <strong>{{ $report->user->name ?? '-' }}</strong><br>
                                <span style="color: #64748b; font-size: 8px;">{{ $report->user?->getRoleDisplayName() }}</span>
                            @endif
                        </td>
                    @endif
                    <td>
                        <strong>{{ $report->title }}</strong><br>
                        <span style="color: #475569;">{{ \Illuminate\Support\Str::limit($report->content, 110) }}</span>
                    </td>
                    <td>{{ ucfirst($report->getCategory()) }}</td>
                    <td>
                        <span class="badge urgency-{{ $report->urgency ?? 'normal' }}">
                            {{ strtoupper($report->urgency ?? 'normal') }}
                        </span>
                    </td>
                    <td>
                        <span class="badge status-{{ $report->status }}">
                            {{ ucfirst($report->status) }}
                        </span>
                    </td>
                    <td>
                        @if($latestPublicComment)
                            <strong>[{{ $latestPublicComment->type_label }}]</strong>
                            {{ \Illuminate\Support\Str::limit($latestPublicComment->content, 85) }}
                            <br><span style="color: #64748b; font-size: 8px;">({{ $latestPublicComment->created_at->format('d/m/Y H:i') }})</span>
                        @else
                            <span style="color: #94a3b8;">Belum ada catatan tindak lanjut</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $isStaff ? 8 : 7 }}" style="text-align: center; padding: 18px; color: #64748b;">
                        Tidak ada data laporan yang ditemukan.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Dokumen ini dihasilkan secara otomatis oleh Sistem Pelaporan Perguruan Tinggi ADUSA pada {{ now()->format('d/m/Y H:i:s') }}.
    </div>
</body>
</html>
