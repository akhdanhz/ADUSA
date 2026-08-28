<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Ringkasan <?php echo e(ucfirst($type)); ?></title>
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

        .period-box {
            background: #3b82f6;
            color: white;
            text-align: center;
            padding: 10px;
            margin-bottom: 20px;
            font-size: 14px;
            font-weight: bold;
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

        .stats-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        .stats-grid td {
            width: 33.33%;
            text-align: center;
            padding: 15px;
            border: 1px solid #ddd;
        }

        .stats-number {
            font-size: 28px;
            font-weight: bold;
            color: #3b82f6;
        }

        .stats-number.green {
            color: #16a34a;
        }

        .stats-number.yellow {
            color: #ca8a04;
        }

        .stats-number.red {
            color: #dc2626;
        }

        .stats-label {
            font-size: 10px;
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

        .two-column td {
            width: 50%;
            vertical-align: top;
            padding-right: 10px;
        }

        .bar {
            height: 20px;
            background: #e5e7eb;
            border-radius: 3px;
            overflow: hidden;
        }

        .bar-fill {
            height: 100%;
            background: #3b82f6;
        }

        .footer {
            margin-top: 30px;
            padding-top: 15px;
            border-top: 1px solid #ddd;
            font-size: 10px;
            color: #666;
            text-align: center;
        }
    </style>
</head>

<body>
    <div class="header">
        <p style="font-size: 10px; color: #3b82f6; font-weight: bold; margin-bottom: 5px;">📄 ADUSA - Sistem
            Pelaporan Digital</p>
        <h1><?php echo e($school->name); ?></h1>
        <h2>Ringkasan Laporan <?php echo e($type === 'semester' ? 'Semester' : 'Bulanan'); ?></h2>
    </div>

    <div class="period-box">
        Periode: <?php echo e($periodLabel); ?><br>
        <span style="font-size: 10px; font-weight: normal;">
            <?php echo e($startDate->format('d/m/Y')); ?> - <?php echo e($endDate->format('d/m/Y')); ?>

        </span>
    </div>

    <div class="section">
        <div class="section-title">Statistik Utama</div>
        <table class="stats-grid">
            <tr>
                <td>
                    <div class="stats-number"><?php echo e($stats['total']); ?></div>
                    <div class="stats-label">Total Laporan</div>
                </td>
                <td>
                    <div class="stats-number green"><?php echo e($stats['completed']); ?></div>
                    <div class="stats-label">Selesai</div>
                </td>
                <td>
                    <div class="stats-number yellow"><?php echo e($stats['pending']); ?></div>
                    <div class="stats-label">Pending</div>
                </td>
            </tr>
        </table>
    </div>

    <table class="two-column">
        <tr>
            <td>
                <div class="section">
                    <div class="section-title">Berdasarkan Kategori</div>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Kategori</th>
                                <th width="60">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $__empty_1 = true; $__currentLoopData = $stats['by_category']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category => $count): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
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
                    <div class="section-title">Berdasarkan Status</div>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Status</th>
                                <th width="60">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $__empty_1 = true; $__currentLoopData = $stats['by_status']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $status => $count): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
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
        <table class="stats-grid">
            <tr>
                <td style="background: #dcfce7;">
                    <div class="stats-number green"><?php echo e($stats['by_classification']['positif'] ?? 0); ?></div>
                    <div class="stats-label">Positif</div>
                </td>
                <td>
                    <div class="stats-number"><?php echo e($stats['by_classification']['netral'] ?? 0); ?></div>
                    <div class="stats-label">Netral</div>
                </td>
                <td style="background: #fef2f2;">
                    <div class="stats-number red"><?php echo e($stats['by_classification']['negatif'] ?? 0); ?></div>
                    <div class="stats-label">Negatif</div>
                </td>
            </tr>
        </table>
    </div>

    <?php if($reports->count() > 0): ?>
        <div class="section">
            <div class="section-title">Daftar Laporan Terbaru</div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th width="12%">Tanggal</th>
                        <th width="20%">Pengirim</th>
                        <th width="15%">Kategori</th>
                        <th width="38%">Judul</th>
                        <th width="15%">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__currentLoopData = $reports->take(20); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $report): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <tr>
                            <td><?php echo e($report->created_at->format('d/m/Y')); ?></td>
                            <td><?php echo e(Str::limit($report->user->name ?? '-', 20)); ?></td>
                            <td><?php echo e(ucfirst($report->category)); ?></td>
                            <td><?php echo e(Str::limit($report->title, 35)); ?></td>
                            <td><?php echo e(ucfirst($report->status)); ?></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </tbody>
            </table>
            <?php if($reports->count() > 20): ?>
                <p style="margin-top: 10px; font-size: 10px; color: #666;">
                    * Menampilkan 20 dari <?php echo e($reports->count()); ?> laporan
                </p>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="footer">
        <p>Dokumen ini digenerate secara otomatis oleh sistem ADUSA</p>
        <p><?php echo e(now()->translatedFormat('d F Y H:i')); ?></p>
    </div>
</body>

</html><?php /**PATH D:\laragon\www\ADUSA\resources\views/pdf/monthly-summary.blade.php ENDPATH**/ ?>