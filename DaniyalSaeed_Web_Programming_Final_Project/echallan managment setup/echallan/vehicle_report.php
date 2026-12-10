<?php
require_once 'auth.php';
require_admin(); // FIX: duplicate session_start block removed; admin only.
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vehicle Report — E-Challan System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Rajdhani:wght@400;500;600;700&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary:     #0f172a;
            --accent:      #f59e0b;
            --accent-dark: #d97706;
            --surface:     #1e293b;
            --surface2:    #334155;
            --border:      #475569;
            --text:        #e2e8f0;
            --text-muted:  #94a3b8;
            --c-2w:  #3b82f6;
            --c-4w:  #a855f7;
            --c-hv:  #f59e0b;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            background: var(--primary);
            color: var(--text);
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
        }

        nav {
            background: var(--surface);
            border-bottom: 2px solid var(--accent);
            padding: 0 2rem;
            display: flex;
            align-items: center;
            gap: 2rem;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 4px 20px rgba(0,0,0,.4);
        }

        .nav-brand {
            font-family: 'Rajdhani', sans-serif;
            font-size: 1.6rem;
            font-weight: 700;
            color: var(--accent);
            letter-spacing: 1px;
            padding: 1rem 0;
            white-space: nowrap;
        }

        .nav-brand span { color: var(--text); }

        nav a {
            color: var(--text-muted);
            text-decoration: none;
            font-size: .9rem;
            font-weight: 500;
            padding: 1.4rem .8rem;
            border-bottom: 3px solid transparent;
            transition: all .2s;
        }

        nav a:hover, nav a.active {
            color: var(--accent);
            border-bottom-color: var(--accent);
        }

        .hero-strip {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #0f172a 100%);
            padding: 2rem 2rem 1.5rem;
            border-bottom: 1px solid var(--surface2);
        }

        .hero-strip h1 {
            font-family: 'Rajdhani', sans-serif;
            font-size: 2rem;
            font-weight: 700;
        }

        .hero-strip h1 span { color: var(--accent); }
        .hero-strip p { color: var(--text-muted); font-size: .9rem; margin-top: .3rem; }

        .container {
            max-width: 1000px;
            margin: 2.5rem auto;
            padding: 0 1.5rem 3rem;
        }

        /* ── REPORT CARDS ── */
        .report-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 1.5rem;
            margin-bottom: 3rem;
        }

        .report-card {
            background: var(--surface);
            border: 1px solid var(--surface2);
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 8px 32px rgba(0,0,0,.3);
            transition: transform .2s;
        }

        .report-card:hover { transform: translateY(-3px); }

        .report-card .card-top {
            padding: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .report-card .vehicle-icon {
            font-size: 2.5rem;
            width: 64px;
            height: 64px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 14px;
        }

        .report-card .card-info { flex: 1; }

        .report-card .category-name {
            font-family: 'Rajdhani', sans-serif;
            font-size: 1.15rem;
            font-weight: 700;
            color: var(--text-muted);
            letter-spacing: .3px;
        }

        .report-card .total-number {
            font-family: 'Rajdhani', sans-serif;
            font-size: 3rem;
            font-weight: 700;
            line-height: 1;
        }

        .report-card .card-label {
            font-size: .75rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: .8px;
            margin-top: .2rem;
        }

        /* Progress bar */
        .progress-bar-wrap {
            background: var(--primary);
            padding: .8rem 1.5rem 1.2rem;
        }

        .progress-track {
            background: var(--surface2);
            border-radius: 999px;
            height: 8px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            border-radius: 999px;
            transition: width .8s ease;
        }

        .progress-label {
            display: flex;
            justify-content: space-between;
            font-size: .78rem;
            color: var(--text-muted);
            margin-top: .5rem;
        }

        /* Category colors */
        .card-2w .vehicle-icon { background: rgba(59,130,246,.15); }
        .card-2w .total-number { color: var(--c-2w); }
        .card-2w .progress-fill { background: var(--c-2w); }

        .card-4w .vehicle-icon { background: rgba(168,85,247,.15); }
        .card-4w .total-number { color: var(--c-4w); }
        .card-4w .progress-fill { background: var(--c-4w); }

        .card-hv .vehicle-icon { background: rgba(245,158,11,.15); }
        .card-hv .total-number { color: var(--c-hv); }
        .card-hv .progress-fill { background: var(--c-hv); }

        /* ── DETAIL TABLE ── */
        .section-title {
            font-family: 'Rajdhani', sans-serif;
            font-size: 1.4rem;
            font-weight: 700;
            margin-bottom: 1.2rem;
            letter-spacing: .5px;
        }

        .section-title::after {
            content: '';
            display: block;
            width: 40px;
            height: 3px;
            background: var(--accent);
            margin-top: 4px;
            border-radius: 2px;
        }

        .table-wrapper {
            border-radius: 12px;
            border: 1px solid var(--surface2);
            overflow: hidden;
            box-shadow: 0 8px 32px rgba(0,0,0,.3);
            margin-bottom: 3rem;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: .9rem;
        }

        thead { background: var(--surface2); }

        thead th {
            padding: .9rem 1.2rem;
            text-align: left;
            font-family: 'Rajdhani', sans-serif;
            font-size: 1rem;
            font-weight: 700;
            color: var(--accent);
            letter-spacing: .5px;
            border-bottom: 2px solid var(--border);
        }

        tbody tr {
            border-bottom: 1px solid rgba(71,85,105,.3);
            background: var(--surface);
            transition: background .15s;
        }

        tbody tr:hover { background: rgba(255,255,255,.03); }
        tbody tr:last-child { border-bottom: none; }

        td { padding: .9rem 1.2rem; vertical-align: middle; }

        .veh-label {
            display: inline-flex;
            align-items: center;
            gap: .6rem;
            font-weight: 600;
            font-size: .95rem;
        }

        .big-number {
            font-family: 'Rajdhani', sans-serif;
            font-size: 1.5rem;
            font-weight: 700;
        }

        /* ── VIOLATION BREAKDOWN ── */
        .breakdown-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.2rem;
        }

        .breakdown-card {
            background: var(--surface);
            border: 1px solid var(--surface2);
            border-radius: 12px;
            overflow: hidden;
        }

        .breakdown-card .bc-header {
            background: var(--surface2);
            padding: .8rem 1.2rem;
            font-family: 'Rajdhani', sans-serif;
            font-size: 1rem;
            font-weight: 700;
            letter-spacing: .3px;
            color: var(--accent);
            border-bottom: 1px solid var(--border);
        }

        .breakdown-card table { font-size: .85rem; }

        .breakdown-card td { padding: .65rem 1rem; }

        .amount-cell { color: #4ade80; font-weight: 600; }

        @media (max-width: 600px) {
            nav a { font-size: .8rem; padding: 1.4rem .5rem; }
            .container { padding: 0 1rem 3rem; }
        }
    </style>
</head>
<body>

<!-- Navigation -->
<nav>
    <div class="nav-brand">E-<span>Challan</span></div>
    <a href="index.php">➕ Add Challan</a>
    <a href="display.php">📋 View Records</a>
    <a href="vehicle_report.php" class="active">📊 Vehicle Report</a>
    <span style="margin-left:auto;color:var(--text-muted);font-size:.85rem;">👤 Admin &nbsp;|&nbsp; <a href="logout.php" style="color:var(--text-muted);">🚪 Logout</a></span>
</nav>

<!-- Hero -->
<div class="hero-strip">
    <h1>Vehicle <span>Report</span></h1>
    <p>Challan statistics grouped by vehicle category — using GROUP BY queries</p>
</div>

<div class="container">

    <?php
    // ── MAIN VEHICLE REPORT QUERY (GROUP BY) ──────────────────
    $sql = "
        SELECT
            vehicles.vehicle_category,
            COUNT(challans.challan_id)           AS total_challans,
            SUM(challans.amount_collected)        AS total_amount,
            SUM(CASE WHEN challans.payment_status = 'Paid'    THEN 1 ELSE 0 END) AS paid_count,
            SUM(CASE WHEN challans.payment_status = 'Pending' THEN 1 ELSE 0 END) AS pending_count,
            SUM(CASE WHEN challans.payment_status = 'Warning' THEN 1 ELSE 0 END) AS warning_count
        FROM challans
        JOIN vehicles ON challans.vehicle_id = vehicles.vehicle_id
        GROUP BY vehicles.vehicle_category
        ORDER BY total_challans DESC
    ";

    $result = mysqli_query($conn, $sql);
    $rows = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }

    $grand_total = (int) array_sum(array_column($rows, 'total_challans'));
    // FIX: old code forced grand_total to 1 when empty, so TOTAL row showed 1.
    // Keep the real total (0) for display; use a separate divisor for percentages.
    $grand_total_for_pct = max($grand_total, 1);

    // Map category to display info
    $cat_info = [
        '2 Wheeler'    => ['icon' => '🏍️', 'class' => 'card-2w', 'color' => '#3b82f6'],
        '4 Wheeler'    => ['icon' => '🚗', 'class' => 'card-4w', 'color' => '#a855f7'],
        'Heavy Vehicle' => ['icon' => '🚛', 'class' => 'card-hv', 'color' => '#f59e0b'],
    ];
    ?>

    <!-- ── REPORT CARDS ── -->
    <div class="report-grid">
        <?php foreach ($rows as $row):
            $cat = $row['vehicle_category'];
            $info = $cat_info[$cat] ?? ['icon' => '🚘', 'class' => '', 'color' => '#94a3b8'];
            $pct = round(($row['total_challans'] / $grand_total_for_pct) * 100, 1);
        ?>
        <div class="report-card <?= $info['class'] ?>">
            <div class="card-top">
                <div class="vehicle-icon"><?= $info['icon'] ?></div>
                <div class="card-info">
                    <div class="category-name"><?= htmlspecialchars($cat) ?></div>
                    <div class="total-number"><?= $row['total_challans'] ?></div>
                    <div class="card-label">Total Challans</div>
                </div>
            </div>
            <div class="progress-bar-wrap">
                <div class="progress-track">
                    <div class="progress-fill" style="width: <?= $pct ?>%"></div>
                </div>
                <div class="progress-label">
                    <span><?= $pct ?>% of total</span>
                    <span>Rs <?= number_format($row['total_amount'] ?? 0, 2) ?> collected</span>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- ── SUMMARY TABLE ── -->
    <p class="section-title">Detailed Breakdown</p>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>Vehicle Category</th>
                    <th>Total Challans</th>
                    <th>Paid</th>
                    <th>Pending</th>
                    <th>Warning</th>
                    <th>Total Collected (Rs)</th>
                    <th>Share (%)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row):
                    $cat   = $row['vehicle_category'];
                    $info  = $cat_info[$cat] ?? ['icon' => '🚘', 'color' => '#94a3b8'];
                    $pct   = round(($row['total_challans'] / $grand_total_for_pct) * 100, 1);
                ?>
                <tr>
                    <td>
                        <span class="veh-label">
                            <span><?= $info['icon'] ?></span>
                            <span style="color:<?= $info['color'] ?>"><?= htmlspecialchars($cat) ?></span>
                        </span>
                    </td>
                    <td><span class="big-number" style="color:<?= $info['color'] ?>"><?= $row['total_challans'] ?></span></td>
                    <td style="color:#4ade80; font-weight:600"><?= $row['paid_count'] ?></td>
                    <td style="color:#f87171; font-weight:600"><?= $row['pending_count'] ?></td>
                    <td style="color:#fcd34d; font-weight:600"><?= $row['warning_count'] ?></td>
                    <td class="amount-cell"><?= number_format($row['total_amount'] ?? 0, 2) ?></td>
                    <td>
                        <div style="display:flex; align-items:center; gap:.7rem;">
                            <div style="flex:1; background:var(--surface2); border-radius:999px; height:6px; overflow:hidden;">
                                <div style="width:<?= $pct ?>%; height:100%; background:<?= $info['color'] ?>; border-radius:999px;"></div>
                            </div>
                            <span style="font-size:.85rem; color:var(--text-muted); min-width:36px"><?= $pct ?>%</span>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>

                <!-- Totals Row -->
                <?php
                $total_paid    = array_sum(array_column($rows, 'paid_count'));
                $total_pending = array_sum(array_column($rows, 'pending_count'));
                $total_warning = array_sum(array_column($rows, 'warning_count'));
                $total_amt     = array_sum(array_column($rows, 'total_amount'));
                ?>
                <tr style="border-top: 2px solid var(--accent); background:rgba(245,158,11,.05);">
                    <td style="font-weight:700; color:var(--accent);">TOTAL</td>
                    <td><span class="big-number" style="color:var(--accent)"><?= $grand_total ?></span></td>
                    <td style="color:#4ade80; font-weight:700"><?= $total_paid ?></td>
                    <td style="color:#f87171; font-weight:700"><?= $total_pending ?></td>
                    <td style="color:#fcd34d; font-weight:700"><?= $total_warning ?></td>
                    <td style="color:#4ade80; font-weight:700">Rs <?= number_format($total_amt, 2) ?></td>
                    <td style="color:var(--accent); font-weight:700">100%</td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- ── VIOLATION BREAKDOWN PER CATEGORY ── -->
    <p class="section-title">Violations by Category</p>
    <div class="breakdown-grid">
        <?php
        foreach ($cat_info as $cat => $info):
            $vio_sql = "
                SELECT
                    violations.violation_name,
                    COUNT(challans.challan_id) AS cnt,
                    SUM(challans.amount_collected) AS total_amt
                FROM challans
                JOIN vehicles   ON challans.vehicle_id   = vehicles.vehicle_id
                JOIN violations ON challans.violation_id = violations.violation_id
                WHERE vehicles.vehicle_category = '" . mysqli_real_escape_string($conn, $cat) . "'
                GROUP BY violations.violation_name
                ORDER BY cnt DESC
                LIMIT 10
            ";
            $vio_result = mysqli_query($conn, $vio_sql);
        ?>
        <div class="breakdown-card">
            <div class="bc-header"><?= $info['icon'] ?> &nbsp;<?= htmlspecialchars($cat) ?></div>
            <table>
                <thead>
                    <tr>
                        <th style="font-size:.82rem; padding:.6rem 1rem; background:var(--surface2); color:var(--accent);">Violation</th>
                        <th style="font-size:.82rem; padding:.6rem 1rem; background:var(--surface2); color:var(--accent);">Count</th>
                        <th style="font-size:.82rem; padding:.6rem 1rem; background:var(--surface2); color:var(--accent);">Rs Collected</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $found = false;
                while ($vrow = mysqli_fetch_assoc($vio_result)):
                    $found = true;
                ?>
                    <tr style="background:var(--surface); border-bottom:1px solid rgba(71,85,105,.2);">
                        <td style="color:var(--text)"><?= htmlspecialchars($vrow['violation_name']) ?></td>
                        <td style="color:<?= $info['color'] ?>; font-weight:700"><?= $vrow['cnt'] ?></td>
                        <td class="amount-cell"><?= number_format($vrow['total_amt'] ?? 0, 0) ?></td>
                    </tr>
                <?php endwhile; ?>
                <?php if (!$found): ?>
                    <tr style="background:var(--surface);">
                        <td colspan="3" style="color:var(--text-muted); text-align:center; padding:1rem;">No data yet</td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php endforeach; ?>
    </div>

</div><!-- /container -->

</body>
</html>
