<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Dashboard Analitik</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 11px;
            line-height: 1.4;
            color: #333;
        }
        .header {
            text-align: center;
            border-bottom: 3px double #333;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        .header h1 {
            font-size: 18px;
            text-transform: uppercase;
            margin-bottom: 5px;
        }
        .header h2 {
            font-size: 14px;
            font-weight: normal;
            color: #555;
        }
        .meeting-info {
            background: linear-gradient(90deg, #3b82f6, #8b5cf6);
            color: white;
            text-align: center;
            padding: 12px;
            margin-bottom: 20px;
            font-size: 12px;
        }
        .section {
            margin-bottom: 20px;
        }
        .section-title {
            font-size: 12px;
            font-weight: bold;
            background: #f0f0f0;
            padding: 8px 10px;
            margin-bottom: 10px;
            border-left: 4px solid #3b82f6;
        }
        .stats-row {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .stats-row td {
            width: 20%;
            text-align: center;
            padding: 15px 10px;
            border: 1px solid #ddd;
            background: #fff;
        }
        .stats-number {
            font-size: 24px;
            font-weight: bold;
            color: #3b82f6;
        }
        .stats-number.green { color: #16a34a; }
        .stats-number.yellow { color: #ca8a04; }
        .stats-number.purple { color: #9333ea; }
        .stats-label {
            font-size: 9px;
            color: #666;
            margin-top: 5px;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10px;
        }
        table.data-table th {
            background: #374151;
            color: white;
            padding: 8px;
            text-align: left;
        }
        table.data-table td {
            padding: 8px;
            border-bottom: 1px solid #ddd;
        }
        table.data-table tr:nth-child(even) {
            background: #f9f9f9;
        }
        .two-column {
            width: 100%;
        }
        .two-column > tbody > tr > td {
            width: 50%;
            vertical-align: top;
            padding-right: 10px;
        }
        .trend-table td {
            text-align: center;
            padding: 10px 5px;
            border: 1px solid #ddd;
        }
        .trend-month {
            font-size: 9px;
            color: #666;
        }
        .trend-count {
            font-size: 16px;
            font-weight: bold;
            color: #3b82f6;
        }
        .classification-grid {
            width: 100%;
            border-collapse: collapse;
        }
        .classification-grid td {
            width: 33.33%;
            text-align: center;
            padding: 15px;
        }
        .class-positif { background: #dcfce7; }
        .class-netral { background: #f3f4f6; }
        .class-negatif { background: #fef2f2; }
        .footer {
            margin-top: 30px;
            padding-top: 15px;
            border-top: 1px solid #ddd;
            font-size: 10px;
            color: #666;
        }
        .signature-row {
            width: 100%;
            margin-top: 40px;
        }
        .signature-row td {
            width: 33.33%;
            text-align: center;
            vertical-align: top;
            padding: 10px;
        }
        .signature-line {
            border-bottom: 1px solid #333;
            margin: 40px 20px 5px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1><?php echo e($school->name); ?></h1>
        <h2>Dashboard Analitik ADUSA</h2>
    </div>

    <div class="meeting-info">
        📊 Laporan untuk Rapat Koordinasi<br>
        <span style="font-size: 10px;">Dicetak pada: <?php echo e(now()->translatedFormat('l, d F Y')); ?></span>
    </div>

    <div class="section">
        <div class="section-title">Statistik Utama</div>
        <table class="stats-row">
            <tr>
                <td>
                    <div class="stats-number"><?php echo e($stats['totalReports']); ?></div>
                    <div class="stats-label">Total Laporan</div>
                </td>
                <td>
                    <div class="stats-number purple"><?php echo e($stats['thisMonthReports']); ?></div>
                    <div class="stats-label">Bulan Ini</div>
                </td>
                <td>
                    <div class="stats-number green"><?php echo e($stats['completedReports']); ?></div>
                    <div class="stats-label">Selesai</div>
                </td>
                <td>
                    <div class="stats-number yellow"><?php echo e($stats['pendingReports']); ?></div>
                    <div class="stats-label">Pending</div>
                </td>
                <td>
                    <div class="stats-number"><?php echo e($stats['totalUsers']); ?></div>
                    <div class="stats-label">Total Pengguna</div>
                </td>
            </tr>
        </table>
    </div>

    <div class="section">
        <div class="section-title">Tren 6 Bulan Terakhir</div>
        <table class="data-table trend-table">
            <tr>
                <?php $__currentLoopData = $monthlyTrend; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $trend): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <td>
                    <div class="trend-count"><?php echo e($trend['count']); ?></div>
                    <div class="trend-month"><?php echo e($trend['month']); ?></div>
                </td>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tr>
        </table>
    </div>

    <table class="two-column">
        <tr>
            <td>
                <div class="section">
                    <div class="section-title">Laporan per Kategori</div>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Kategori</th>
                                <th width="80">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $__empty_1 = true; $__currentLoopData = $reportsByCategory; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category => $count): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <tr>
                                <td><?php echo e(ucfirst($category)); ?></td>
                                <td><?php echo e($count); ?></td>
                            </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <tr>
                                <td colspan="2" style="text-align: center;">Tidak ada data</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </td>
            <td>
                <div class="section">
                    <div class="section-title">Laporan per Status</div>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Status</th>
                                <th width="80">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $__empty_1 = true; $__currentLoopData = $reportsByStatus; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $status => $count): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <tr>
                                <td><?php echo e(ucfirst($status)); ?></td>
                                <td><?php echo e($count); ?></td>
                            </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <tr>
                                <td colspan="2" style="text-align: center;">Tidak ada data</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </td>
        </tr>
    </table>

    <div class="section">
        <div class="section-title">Klasifikasi Laporan</div>
        <table class="classification-grid">
            <tr>
                <td class="class-positif">
                    <div class="stats-number green"><?php echo e($classificationStats['positif'] ?? 0); ?></div>
                    <div class="stats-label">Positif</div>
                </td>
                <td class="class-netral">
                    <div class="stats-number"><?php echo e($classificationStats['netral'] ?? 0); ?></div>
                    <div class="stats-label">Netral</div>
                </td>
                <td class="class-negatif">
                    <div class="stats-number" style="color: #dc2626;"><?php echo e($classificationStats['negatif'] ?? 0); ?></div>
                    <div class="stats-label">Negatif</div>
                </td>
            </tr>
        </table>
    </div>

    <div class="section">
        <div class="section-title">Top 5 Pelapor</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th width="10%">No</th>
                    <th>Nama</th>
                    <th width="25%">Peran</th>
                    <th width="15%">Jumlah</th>
                </tr>
            </thead>
            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $topReporters; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $reporter): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                    <td><?php echo e($index + 1); ?></td>
                    <td><?php echo e($reporter->name); ?></td>
                    <td><?php echo e(ucfirst(str_replace('_', ' ', $reporter->role))); ?></td>
                    <td><?php echo e($reporter->total); ?> laporan</td>
                </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr>
                    <td colspan="4" style="text-align: center;">Tidak ada data</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="footer">
        <p>Dokumen ini digenerate secara otomatis oleh sistem ADUSA untuk keperluan rapat.</p>
        
        <table class="signature-row">
            <tr>
                <td>
                    <p>Mengetahui,</p>
                    <p>Kepala Perguruan Tinggi</p>
                    <div class="signature-line"></div>
                    <p>(_______________________)</p>
                </td>
                <td>
                    <p>Koordinator BK</p>
                    <p>&nbsp;</p>
                    <div class="signature-line"></div>
                    <p>(_______________________)</p>
                </td>
                <td>
                    <p>Admin Perguruan Tinggi</p>
                    <p>&nbsp;</p>
                    <div class="signature-line"></div>
                    <p>(_______________________)</p>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
<?php /**PATH D:\laragon\www\ADUSA\resources\views/pdf/analytics-dashboard.blade.php ENDPATH**/ ?>