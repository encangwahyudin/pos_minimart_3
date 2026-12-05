<?php
require_once 'config/config.php';
requireRole(['admin', 'kasir']);

require_once 'models/Penjualan.php';

$database = new Database();
$db = $database->getConnection();

$penjualan = new Penjualan($db);

// Get filter parameters
$start_date = $_GET['start_date'] ?? date('Y-m-01'); // First day of current month
$end_date = $_GET['end_date'] ?? date('Y-m-d'); // Today

// Get laporan data
$stmt = $penjualan->getLaporanPenjualan($start_date, $end_date);

// Calculate summary
$total_penjualan = 0;
$total_diskon = 0;
$total_transaksi = 0;
$laporan_data = [];

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $total_penjualan += $row['total_harga'];
    $total_diskon += $row['diskon'] ?? 0;
    $total_transaksi++;
    $laporan_data[] = $row;
}

// Prepare chart data (daily or monthly trend depending on range)
$trend_labels = [];
$trend_omzet = [];
$trend_transaksi = [];
$trend_full_labels = [];
$trend_mode = 'Harian';

$start_ts = strtotime($start_date);
$end_ts = strtotime($end_date);
if ($start_ts !== false && $end_ts !== false && $start_ts <= $end_ts) {
    $diff_days = (int) floor(($end_ts - $start_ts) / 86400) + 1;

    if ($diff_days <= 62) {
        $daily_map = [];
        foreach ($laporan_data as $row) {
            $day_key = date('Y-m-d', strtotime($row['tanggal_penjualan']));
            if (!isset($daily_map[$day_key])) {
                $daily_map[$day_key] = ['omzet' => 0, 'transaksi' => 0];
            }
            $daily_map[$day_key]['omzet'] += (float) $row['total_harga'];
            $daily_map[$day_key]['transaksi'] += 1;
        }

        $cursor = new DateTime(date('Y-m-d', $start_ts));
        $end_dt = new DateTime(date('Y-m-d', $end_ts));
        while ($cursor <= $end_dt) {
            $key = $cursor->format('Y-m-d');
            $trend_labels[] = $cursor->format('d/m');
            $trend_full_labels[] = $cursor->format('d/m/Y');
            $trend_omzet[] = isset($daily_map[$key]) ? $daily_map[$key]['omzet'] : 0;
            $trend_transaksi[] = isset($daily_map[$key]) ? $daily_map[$key]['transaksi'] : 0;
            $cursor->modify('+1 day');
        }
    } else {
        $trend_mode = 'Bulanan';
        $monthly_map = [];
        foreach ($laporan_data as $row) {
            $month_key = date('Y-m', strtotime($row['tanggal_penjualan']));
            if (!isset($monthly_map[$month_key])) {
                $monthly_map[$month_key] = ['omzet' => 0, 'transaksi' => 0];
            }
            $monthly_map[$month_key]['omzet'] += (float) $row['total_harga'];
            $monthly_map[$month_key]['transaksi'] += 1;
        }

        $cursor = new DateTime(date('Y-m-01', $start_ts));
        $end_dt = new DateTime(date('Y-m-01', $end_ts));
        while ($cursor <= $end_dt) {
            $key = $cursor->format('Y-m');
            $trend_labels[] = $cursor->format('M Y');
            $trend_full_labels[] = $cursor->format('F Y');
            $trend_omzet[] = isset($monthly_map[$key]) ? $monthly_map[$key]['omzet'] : 0;
            $trend_transaksi[] = isset($monthly_map[$key]) ? $monthly_map[$key]['transaksi'] : 0;
            $cursor->modify('+1 month');
        }
    }
}

// Get top 5 selling products
$top_barang_stmt = $penjualan->getTopBarangTerjual($start_date, $end_date, 5);
$top_barang_data = [];
while ($row = $top_barang_stmt->fetch(PDO::FETCH_ASSOC)) {
    $top_barang_data[] = [
        'nama_barang' => $row['nama_barang'],
        'kode_barang' => $row['kode_barang'],
        'total_qty' => (int) $row['total_qty'],
        'total_omzet' => (float) $row['total_omzet'],
    ];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Penjualan - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/dynamic.php">
</head>
<body>
    <div class="main-container">
        <!-- Sidebar -->
        <?php 
        $role = $_SESSION['user_role'];
        require_once 'sidebar.php'; ?>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Top Navigation -->
            <header class="top-nav">
                <h1>Laporan Penjualan</h1>
                <div class="user-info">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($_SESSION['nama_lengkap'], 0, 1)); ?>
                    </div>
                    <div class="user-details">
                        <div class="user-name"><?php echo $_SESSION['nama_lengkap']; ?></div>
                        <div class="user-role"><?php echo ucfirst($_SESSION['user_role']); ?></div>
                    </div>
                </div>
            </header>

            <!-- Content -->
            <div class="content">
                <!-- Filter Section -->
                <div class="form-container">
                    <h3>Filter Laporan</h3>
                    <form method="GET" style="display: flex; gap: 15px; align-items: end;">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label for="start_date">Tanggal Mulai:</label>
                            <input type="date" id="start_date" name="start_date" value="<?php echo $start_date; ?>">
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label for="end_date">Tanggal Selesai:</label>
                            <input type="date" id="end_date" name="end_date" value="<?php echo $end_date; ?>">
                        </div>
                        <button type="submit" class="btn btn-primary">Filter</button>
                        <button type="button" onclick="window.print()" class="btn btn-secondary">Cetak</button>
                    </form>
                </div>

                <!-- Summary Cards -->
                <div class="dashboard-grid">
                    <div class="dashboard-card">
                        <div class="card-header">
                            <div class="card-icon primary">
                                <i>💰</i>
                            </div>
                            <div class="card-title">Total Penjualan</div>
                        </div>
                        <div class="card-value"><?php echo formatCurrency($total_penjualan); ?></div>
                        <div class="card-subtitle">Periode: <?php echo date('d/m/Y', strtotime($start_date)) . ' - ' . date('d/m/Y', strtotime($end_date)); ?></div>
                    </div>

                    <div class="dashboard-card">
                        <div class="card-header">
                            <div class="card-icon success">
                                <i>📊</i>
                            </div>
                            <div class="card-title">Total Transaksi</div>
                        </div>
                        <div class="card-value"><?php echo $total_transaksi; ?></div>
                        <div class="card-subtitle">Jumlah transaksi dalam periode</div>
                    </div>

                    <div class="dashboard-card">
                        <div class="card-header">
                            <div class="card-icon warning">
                                <i>📈</i>
                            </div>
                            <div class="card-title">Rata-rata per Transaksi</div>
                        </div>
                        <div class="card-value"><?php echo $total_transaksi > 0 ? formatCurrency($total_penjualan / $total_transaksi) : 'Rp 0'; ?></div>
                        <div class="card-subtitle">Nilai rata-rata per transaksi</div>
                    </div>

                    <div class="dashboard-card">
                        <div class="card-header">
                            <div class="card-icon danger">
                                <i>🎁</i>
                            </div>
                            <div class="card-title">Total Diskon</div>
                        </div>
                        <div class="card-value"><?php echo formatCurrency($total_diskon); ?></div>
                        <div class="card-subtitle">Total diskon diberikan</div>
                    </div>
                </div>

                <!-- Statistik Grafik -->
                <div class="charts-grid">
                    <div class="chart-card">
                        <div class="chart-card-header">
                            <div>
                                <h3 class="table-title">Grafik Tren Penjualan (<?php echo $trend_mode; ?>)</h3>
                                <small class="chart-subtitle">Periode <?php echo date('d/m/Y', strtotime($start_date)) . ' - ' . date('d/m/Y', strtotime($end_date)); ?></small>
                            </div>
                            <div class="chart-controls">
                                <div class="chart-toggle-group">
                                    <button type="button" class="chart-btn active" data-trend-metric="omzet" onclick="setTrendMetric('omzet', this)">Omzet (Rp)</button>
                                    <button type="button" class="chart-btn" data-trend-metric="transaksi" onclick="setTrendMetric('transaksi', this)">Transaksi</button>
                                </div>
                                <div class="chart-toggle-group">
                                    <button type="button" class="chart-btn active" data-trend-type="bar" onclick="setTrendType('bar', this)">Batang</button>
                                    <button type="button" class="chart-btn" data-trend-type="line" onclick="setTrendType('line', this)">Garis</button>
                                </div>
                            </div>
                        </div>
                        <div class="chart-canvas-wrap">
                            <?php if (empty($trend_labels)): ?>
                                <div class="chart-empty">Rentang tanggal tidak valid untuk menampilkan grafik.</div>
                            <?php else: ?>
                                <canvas id="salesTrendChart"></canvas>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="chart-card">
                        <div class="chart-card-header">
                            <div>
                                <h3 class="table-title">Top 5 Barang Terlaris</h3>
                                <small class="chart-subtitle">Berdasarkan penjualan periode ini</small>
                            </div>
                            <div class="chart-controls">
                                <div class="chart-toggle-group">
                                    <button type="button" class="chart-btn active" data-top-metric="qty" onclick="setTopMetric('qty', this)">Qty</button>
                                    <button type="button" class="chart-btn" data-top-metric="omzet" onclick="setTopMetric('omzet', this)">Omzet</button>
                                </div>
                            </div>
                        </div>
                        <div class="chart-canvas-wrap">
                            <?php if (empty($top_barang_data)): ?>
                                <div class="chart-empty">Belum ada data barang terjual pada periode ini.</div>
                            <?php else: ?>
                                <canvas id="topProductsChart"></canvas>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div id="chartTooltip" class="chart-tooltip" style="display: none;"></div>

                <!-- Laporan Table -->
                <div class="table-container">
                    <div class="table-header">
                        <h3 class="table-title">Detail Laporan Penjualan</h3>
                    </div>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>No. Transaksi</th>
                                <th>Kasir</th>
                                <th>Diskon</th>
                                <th>Total Harga</th>
                                <th>Total Bayar</th>
                                <th>Kembalian</th>
                                <th>Tanggal</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($laporan_data)): ?>
                                <tr>
                                    <td colspan="8" style="text-align: center; padding: 20px; color: #666;">
                                        Tidak ada data penjualan untuk periode yang dipilih
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($laporan_data as $row): ?>
                                <tr>
                                    <td><?php echo $row['no_transaksi']; ?></td>
                                    <td><?php echo $row['kasir']; ?></td>
                                    <td><?php echo formatCurrency($row['diskon'] ?? 0); ?></td>
                                    <td><?php echo formatCurrency($row['total_harga']); ?></td>
                                    <td><?php echo formatCurrency($row['total_bayar']); ?></td>
                                    <td><?php echo formatCurrency($row['kembalian']); ?></td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($row['tanggal_penjualan'])); ?></td>
                                    <td>
                                        <a href="struk.php?id=<?php echo $row['id']; ?>" 
                                           class="btn btn-info btn-sm" target="_blank">Struk</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <style>
        .charts-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
        }

        .chart-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 20px 25px;
            display: flex;
            flex-direction: column;
        }

        .chart-card-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 16px;
        }

        .chart-subtitle {
            color: #7f8c8d;
            font-size: 12px;
        }

        .chart-controls {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .chart-toggle-group {
            display: inline-flex;
            background: #f1f3f5;
            border-radius: 6px;
            padding: 3px;
            gap: 2px;
        }

        .chart-btn {
            border: none;
            background: transparent;
            padding: 5px 10px;
            font-size: 12px;
            font-weight: 500;
            color: #555;
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .chart-btn.active {
            background: var(--color-primary, #667eea);
            color: #fff;
        }

        .chart-canvas-wrap {
            position: relative;
            width: 100%;
            height: 300px;
        }

        .chart-canvas-wrap canvas {
            width: 100%;
            height: 100%;
            display: block;
        }

        .chart-empty {
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #7f8c8d;
            font-size: 14px;
            text-align: center;
            border: 1px dashed #dfe4ea;
            border-radius: 8px;
            padding: 20px;
        }

        .chart-tooltip {
            position: fixed;
            z-index: 2000;
            background: rgba(33, 37, 41, 0.92);
            color: #fff;
            padding: 8px 12px;
            border-radius: 6px;
            font-size: 12px;
            line-height: 1.5;
            pointer-events: none;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
            white-space: nowrap;
        }

        @media (max-width: 992px) {
            .charts-grid {
                grid-template-columns: 1fr;
            }
        }

        @media print {
            .sidebar, .top-nav, .form-container, .btn, .chart-controls {
                display: none !important;
            }
            
            .main-content {
                margin-left: 0 !important;
            }
            
            .content {
                padding: 0 !important;
            }
            
            .table-container, .chart-card {
                box-shadow: none !important;
                border: 1px solid #000 !important;
            }
            
            .dashboard-grid {
                display: none !important;
            }
        }
    </style>

    <script>
        const trendData = {
            labels: <?php echo json_encode($trend_labels); ?>,
            fullLabels: <?php echo json_encode($trend_full_labels); ?>,
            omzet: <?php echo json_encode($trend_omzet); ?>,
            transaksi: <?php echo json_encode($trend_transaksi); ?>
        };

        const topProductsData = <?php echo json_encode($top_barang_data); ?>;

        let currentTrendMetric = 'omzet';
        let currentTrendType = 'bar';
        let currentTopMetric = 'qty';

        let trendHitTargets = [];
        let topHitTargets = [];

        function getThemeColor(varName, fallback) {
            const val = getComputedStyle(document.documentElement).getPropertyValue(varName).trim();
            return val || fallback;
        }

        function formatRupiah(num) {
            return 'Rp ' + Math.round(num).toLocaleString('id-ID');
        }

        function escapeHtml(str) {
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function formatShortNumber(num, isCurrency) {
            if (isCurrency) {
                if (num >= 1000000000) return (num / 1000000000).toFixed(1).replace('.0', '') + ' M';
                if (num >= 1000000) return (num / 1000000).toFixed(1).replace('.0', '') + ' jt';
                if (num >= 1000) return (num / 1000).toFixed(0) + ' rb';
                return Math.round(num).toString();
            }
            return Math.round(num).toLocaleString('id-ID');
        }

        function setupCanvas(canvas) {
            const rect = canvas.getBoundingClientRect();
            if (!rect.width || !rect.height) return null;
            const dpr = window.devicePixelRatio || 1;
            canvas.width = Math.round(rect.width * dpr);
            canvas.height = Math.round(rect.height * dpr);
            const ctx = canvas.getContext('2d');
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
            return { ctx, width: rect.width, height: rect.height };
        }

        function showTooltip(e, html) {
            const tooltip = document.getElementById('chartTooltip');
            tooltip.innerHTML = html;
            tooltip.style.display = 'block';
            const pad = 12;
            const ttRect = tooltip.getBoundingClientRect();
            let left = e.clientX + pad;
            let top = e.clientY - ttRect.height - pad;
            if (left + ttRect.width > window.innerWidth - 8) {
                left = e.clientX - ttRect.width - pad;
            }
            if (top < 8) {
                top = e.clientY + pad;
            }
            tooltip.style.left = left + 'px';
            tooltip.style.top = top + 'px';
        }

        function hideTooltip() {
            document.getElementById('chartTooltip').style.display = 'none';
        }

        function setTrendMetric(metric, btn) {
            currentTrendMetric = metric;
            btn.parentElement.querySelectorAll('.chart-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            drawTrendChart();
        }

        function setTrendType(type, btn) {
            currentTrendType = type;
            btn.parentElement.querySelectorAll('.chart-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            drawTrendChart();
        }

        function setTopMetric(metric, btn) {
            currentTopMetric = metric;
            btn.parentElement.querySelectorAll('.chart-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            drawTopProductsChart();
        }

        function drawTrendChart(hoverIndex = -1) {
            const canvas = document.getElementById('salesTrendChart');
            if (!canvas || !trendData.labels.length) return;
            const setup = setupCanvas(canvas);
            if (!setup) return;

            const { ctx, width, height } = setup;
            const primary = getThemeColor('--color-primary', '#667eea');
            const secondary = getThemeColor('--color-secondary', '#764ba2');
            const isCurrency = currentTrendMetric === 'omzet';
            const values = isCurrency ? trendData.omzet : trendData.transaksi;

            const margin = { top: 18, right: 16, bottom: 38, left: 58 };
            const plotW = width - margin.left - margin.right;
            const plotH = height - margin.top - margin.bottom;

            const rawMax = Math.max(...values, 0);
            const maxVal = rawMax > 0 ? rawMax * 1.15 : (isCurrency ? 100000 : 5);
            const gridLines = 4;

            ctx.clearRect(0, 0, width, height);

            // Gridlines & Y-axis labels
            ctx.font = '11px "Segoe UI", Tahoma, sans-serif';
            ctx.textAlign = 'right';
            ctx.textBaseline = 'middle';

            for (let i = 0; i <= gridLines; i++) {
                const ratio = i / gridLines;
                const y = margin.top + plotH - ratio * plotH;
                const val = maxVal * ratio;

                ctx.strokeStyle = i === 0 ? '#cbd5e1' : '#eef2f7';
                ctx.lineWidth = 1;
                ctx.beginPath();
                ctx.moveTo(margin.left, y);
                ctx.lineTo(margin.left + plotW, y);
                ctx.stroke();

                ctx.fillStyle = '#64748b';
                ctx.fillText(formatShortNumber(val, isCurrency), margin.left - 8, y);
            }

            const count = values.length;
            const step = plotW / count;
            const maxLabels = Math.max(2, Math.floor(plotW / 55));
            const labelInterval = Math.max(1, Math.ceil(count / maxLabels));
            trendHitTargets = [];

            if (currentTrendType === 'bar') {
                const barWidth = Math.max(4, Math.min(36, step * 0.62));
                const grad = ctx.createLinearGradient(0, margin.top, 0, margin.top + plotH);
                grad.addColorStop(0, primary);
                grad.addColorStop(1, secondary);

                values.forEach((val, idx) => {
                    const xCenter = margin.left + step * idx + step / 2;
                    const barH = (val / maxVal) * plotH;
                    const x = xCenter - barWidth / 2;
                    const y = margin.top + plotH - barH;

                    ctx.save();
                    ctx.fillStyle = idx === hoverIndex ? secondary : grad;
                    ctx.globalAlpha = idx === hoverIndex ? 1 : 0.88;
                    const radius = Math.min(4, barWidth / 2, barH);
                    if (barH > 0) {
                        ctx.beginPath();
                        ctx.moveTo(x, margin.top + plotH);
                        ctx.lineTo(x, y + radius);
                        ctx.quadraticCurveTo(x, y, x + radius, y);
                        ctx.lineTo(x + barWidth - radius, y);
                        ctx.quadraticCurveTo(x + barWidth, y, x + barWidth, y + radius);
                        ctx.lineTo(x + barWidth, margin.top + plotH);
                        ctx.closePath();
                        ctx.fill();
                    }
                    ctx.restore();

                    trendHitTargets.push({
                        idx,
                        x: margin.left + step * idx,
                        y: margin.top,
                        w: step,
                        h: plotH
                    });
                });
            } else {
                const points = values.map((val, idx) => {
                    const x = count === 1
                        ? margin.left + plotW / 2
                        : margin.left + (idx / (count - 1)) * plotW;
                    const y = margin.top + plotH - (val / maxVal) * plotH;
                    return { x, y, idx };
                });

                // Area fill
                const areaGrad = ctx.createLinearGradient(0, margin.top, 0, margin.top + plotH);
                areaGrad.addColorStop(0, primary + '44');
                areaGrad.addColorStop(1, primary + '05');

                ctx.beginPath();
                ctx.moveTo(points[0].x, margin.top + plotH);
                points.forEach(p => ctx.lineTo(p.x, p.y));
                ctx.lineTo(points[points.length - 1].x, margin.top + plotH);
                ctx.closePath();
                ctx.fillStyle = areaGrad;
                ctx.fill();

                // Line stroke
                ctx.beginPath();
                points.forEach((p, i) => i === 0 ? ctx.moveTo(p.x, p.y) : ctx.lineTo(p.x, p.y));
                ctx.strokeStyle = primary;
                ctx.lineWidth = 2.5;
                ctx.stroke();

                // Points & hit boxes
                const hitW = count === 1 ? plotW : plotW / count;
                points.forEach((p, idx) => {
                    if (idx === hoverIndex) {
                        ctx.strokeStyle = '#cbd5e1';
                        ctx.lineWidth = 1;
                        ctx.beginPath();
                        ctx.moveTo(p.x, margin.top);
                        ctx.lineTo(p.x, margin.top + plotH);
                        ctx.stroke();
                    }

                    ctx.beginPath();
                    ctx.arc(p.x, p.y, idx === hoverIndex ? 5.5 : 3.5, 0, Math.PI * 2);
                    ctx.fillStyle = idx === hoverIndex ? secondary : '#fff';
                    ctx.fill();
                    ctx.lineWidth = 2;
                    ctx.strokeStyle = primary;
                    ctx.stroke();

                    trendHitTargets.push({
                        idx,
                        x: p.x - hitW / 2,
                        y: margin.top,
                        w: hitW,
                        h: plotH
                    });
                });
            }

            // X-axis labels
            ctx.fillStyle = '#64748b';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'top';
            trendData.labels.forEach((label, idx) => {
                if (idx % labelInterval === 0 || idx === count - 1) {
                    const x = currentTrendType === 'line' && count > 1
                        ? margin.left + (idx / (count - 1)) * plotW
                        : margin.left + step * idx + step / 2;
                    ctx.fillText(label, x, margin.top + plotH + 10);
                }
            });
        }

        function drawTopProductsChart(hoverIndex = -1) {
            const canvas = document.getElementById('topProductsChart');
            if (!canvas || !topProductsData.length) return;
            const setup = setupCanvas(canvas);
            if (!setup) return;

            const { ctx, width, height } = setup;
            const palette = [
                getThemeColor('--color-primary', '#667eea'),
                getThemeColor('--color-info', '#3498db'),
                getThemeColor('--color-success', '#27ae60'),
                getThemeColor('--color-warning', '#f39c12'),
                getThemeColor('--color-secondary', '#764ba2')
            ];

            const isOmzet = currentTopMetric === 'omzet';
            const values = topProductsData.map(item => isOmzet ? item.total_omzet : item.total_qty);
            const maxVal = Math.max(...values, 1);

            const margin = { top: 10, right: 64, bottom: 16, left: 10 };
            const plotW = width - margin.left - margin.right;
            const plotH = height - margin.top - margin.bottom;
            const rowH = plotH / topProductsData.length;
            const barH = Math.min(22, rowH * 0.45);

            ctx.clearRect(0, 0, width, height);
            topHitTargets = [];

            topProductsData.forEach((item, idx) => {
                const rowY = margin.top + idx * rowH;
                const val = values[idx];
                const barW = Math.max(4, (val / maxVal) * plotW);
                const labelY = rowY + 6;
                const barY = rowY + 24;

                // Product name
                ctx.font = '12px "Segoe UI", Tahoma, sans-serif';
                ctx.fillStyle = '#2c3e50';
                ctx.textAlign = 'left';
                ctx.textBaseline = 'top';
                let name = item.nama_barang;
                while (ctx.measureText(name).width > plotW && name.length > 3) {
                    name = name.slice(0, -4) + '...';
                }
                ctx.fillText(name, margin.left, labelY);

                // Background track
                ctx.fillStyle = '#f1f5f9';
                ctx.fillRect(margin.left, barY, plotW, barH);

                // Value bar
                ctx.save();
                ctx.fillStyle = palette[idx % palette.length];
                ctx.globalAlpha = idx === hoverIndex ? 1 : 0.88;
                ctx.fillRect(margin.left, barY, barW, barH);
                ctx.restore();

                // Value label on the right
                ctx.font = '11px "Segoe UI", Tahoma, sans-serif';
                ctx.fillStyle = '#475569';
                ctx.textAlign = 'left';
                ctx.textBaseline = 'middle';
                const valText = isOmzet ? formatShortNumber(val, true) : val.toLocaleString('id-ID') + ' pcs';
                ctx.fillText(valText, margin.left + plotW + 8, barY + barH / 2);

                topHitTargets.push({
                    idx,
                    x: margin.left,
                    y: rowY,
                    w: plotW + margin.right,
                    h: rowH
                });
            });
        }

        function attachChartHover(canvasId, getTargets, drawFn, buildTooltipHtml) {
            const canvas = document.getElementById(canvasId);
            if (!canvas) return;

            canvas.addEventListener('mousemove', function(e) {
                const rect = canvas.getBoundingClientRect();
                const mx = e.clientX - rect.left;
                const my = e.clientY - rect.top;
                const targets = getTargets();
                const hit = targets.find(t => mx >= t.x && mx <= t.x + t.w && my >= t.y && my <= t.y + t.h);
                if (hit) {
                    drawFn(hit.idx);
                    showTooltip(e, buildTooltipHtml(hit.idx));
                } else {
                    drawFn(-1);
                    hideTooltip();
                }
            });

            canvas.addEventListener('mouseleave', function() {
                drawFn(-1);
                hideTooltip();
            });
        }

        function initCharts() {
            drawTrendChart();
            drawTopProductsChart();

            attachChartHover(
                'salesTrendChart',
                () => trendHitTargets,
                drawTrendChart,
                (idx) => {
                    const tgl = trendData.fullLabels[idx] || trendData.labels[idx];
                    const omzet = formatRupiah(trendData.omzet[idx] || 0);
                    const trx = trendData.transaksi[idx] || 0;
                    return `<strong>${tgl}</strong><br>Omzet: ${omzet}<br>Transaksi: ${trx}`;
                }
            );

            attachChartHover(
                'topProductsChart',
                () => topHitTargets,
                drawTopProductsChart,
                (idx) => {
                    const item = topProductsData[idx];
                    return `<strong>${escapeHtml(item.nama_barang)}</strong> (${escapeHtml(item.kode_barang)})<br>Terjual: ${item.total_qty} pcs<br>Omzet: ${formatRupiah(item.total_omzet)}`;
                }
            );
        }

        let resizeTimer;
        window.addEventListener('resize', function() {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(() => {
                drawTrendChart();
                drawTopProductsChart();
            }, 100);
        });

        document.addEventListener('DOMContentLoaded', initCharts);
    </script>
</body>
</html>
