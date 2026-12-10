<?php
require_once 'auth.php';
require_admin(); // FIX: admin only. Old file had session check but no role check.
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Challan Records — E-Challan System</title>
    <link href="https://fonts.googleapis.com/css2?family=Rajdhani:wght@400;500;600;700&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary:#0f172a; --accent:#f59e0b; --accent-dark:#d97706;
            --surface:#1e293b; --surface2:#334155; --border:#475569;
            --text:#e2e8f0; --text-muted:#94a3b8; --radius:10px;
        }
        * { margin:0; padding:0; box-sizing:border-box; }
        body { background:var(--primary); color:var(--text); font-family:'Inter',sans-serif; min-height:100vh; }

        nav { background:var(--surface); border-bottom:2px solid var(--accent); padding:0 2rem; display:flex; align-items:center; gap:2rem; position:sticky; top:0; z-index:100; box-shadow:0 4px 20px rgba(0,0,0,.4); }
        .nav-brand { font-family:'Rajdhani',sans-serif; font-size:1.6rem; font-weight:700; color:var(--accent); letter-spacing:1px; padding:1rem 0; white-space:nowrap; }
        .nav-brand span { color:var(--text); }
        nav a { color:var(--text-muted); text-decoration:none; font-size:.9rem; font-weight:500; padding:1.4rem .8rem; border-bottom:3px solid transparent; transition:all .2s; }
        nav a:hover, nav a.active { color:var(--accent); border-bottom-color:var(--accent); }

        .hero-strip { background:linear-gradient(135deg,#0f172a 0%,#1e293b 50%,#0f172a 100%); padding:2rem 2rem 1.5rem; border-bottom:1px solid var(--surface2); }
        .hero-strip h1 { font-family:'Rajdhani',sans-serif; font-size:2rem; font-weight:700; }
        .hero-strip h1 span { color:var(--accent); }
        .hero-strip p { color:var(--text-muted); font-size:.9rem; margin-top:.3rem; }

        .container { padding:1.5rem 2rem; max-width:1500px; margin:0 auto; }

        .filter-bar { background:var(--surface); border:1px solid var(--surface2); border-radius:var(--radius); padding:.9rem 1.4rem; margin-bottom:1rem; display:flex; gap:1rem; align-items:center; flex-wrap:wrap; }
        .filter-bar label { font-size:.78rem; color:var(--text-muted); text-transform:uppercase; letter-spacing:.5px; font-weight:600; }
        .filter-bar select { background:var(--primary); border:1.5px solid var(--border); color:var(--text); padding:.45rem .85rem; border-radius:7px; font-size:.87rem; font-family:'Inter',sans-serif; outline:none; cursor:pointer; }
        .filter-bar select:focus { border-color:var(--accent); }

        .btn { display:inline-flex; align-items:center; gap:.4rem; padding:.45rem 1.1rem; border:none; border-radius:7px; font-size:.87rem; font-weight:600; font-family:'Inter',sans-serif; cursor:pointer; transition:all .2s; text-decoration:none; }
        .btn-accent { background:var(--accent); color:#000; }
        .btn-accent:hover { background:var(--accent-dark); }

        .summary-strip { display:flex; gap:.7rem; margin-bottom:1rem; flex-wrap:wrap; align-items:center; }
        .chip { background:var(--surface); border:1px solid var(--surface2); border-radius:999px; padding:.3rem .9rem; font-size:.8rem; color:var(--text-muted); }
        .chip strong { color:var(--accent); }

        .pag-info { font-size:.85rem; color:var(--text-muted); margin-bottom:.7rem; }
        .pag-info strong { color:var(--text); }

        .table-wrapper { overflow-x:auto; border-radius:12px; border:1px solid var(--surface2); box-shadow:0 8px 32px rgba(0,0,0,.3); margin-bottom:1.2rem; }
        table { width:100%; border-collapse:collapse; font-size:.86rem; }
        thead { background:var(--surface2); position:sticky; top:62px; }
        thead th { padding:.8rem 1rem; text-align:left; font-family:'Rajdhani',sans-serif; font-size:.93rem; font-weight:700; color:var(--accent); letter-spacing:.4px; white-space:nowrap; border-bottom:2px solid var(--border); }
        tbody tr { border-bottom:1px solid rgba(71,85,105,.25); transition:background .12s; }
        tbody tr:hover { background:rgba(255,255,255,.03); }
        tbody tr:last-child { border-bottom:none; }
        td { padding:.7rem 1rem; vertical-align:middle; white-space:nowrap; background:var(--surface); }

        .badge { display:inline-block; padding:.22rem .7rem; border-radius:999px; font-size:.76rem; font-weight:600; }
        .badge-paid    { background:rgba(34,197,94,.15);  color:#4ade80; border:1px solid rgba(34,197,94,.3); }
        .badge-pending { background:rgba(239,68,68,.15);  color:#f87171; border:1px solid rgba(239,68,68,.3); }
        .badge-warning { background:rgba(245,158,11,.15); color:#fcd34d; border:1px solid rgba(245,158,11,.3); }

        .veh-badge { display:inline-block; padding:.18rem .6rem; border-radius:6px; font-size:.76rem; font-weight:600; }
        .veh-2w { background:rgba(59,130,246,.15); color:#93c5fd; }
        .veh-4w { background:rgba(168,85,247,.15); color:#c4b5fd; }
        .veh-hv { background:rgba(245,158,11,.15); color:#fcd34d; }

        .challan-id { font-family:'Rajdhani',sans-serif; font-weight:700; color:var(--accent); font-size:.97rem; }
        .amount { font-weight:600; color:#4ade80; }

        .pagination { display:flex; gap:.4rem; align-items:center; flex-wrap:wrap; }
        .pag-btn { display:inline-flex; align-items:center; justify-content:center; min-width:36px; height:34px; padding:0 .7rem; background:var(--surface); border:1px solid var(--surface2); border-radius:7px; color:var(--text-muted); font-size:.85rem; font-family:'Inter',sans-serif; font-weight:500; text-decoration:none; transition:all .15s; white-space:nowrap; }
        .pag-btn:hover { background:var(--surface2); color:var(--text); }
        .pag-btn.active { background:var(--accent); color:#000; border-color:var(--accent); font-weight:700; }
        .pag-btn.disabled { opacity:.35; pointer-events:none; }
        .pag-dots { color:var(--text-muted); padding:0 .3rem; }

        .empty-state { text-align:center; padding:4rem 2rem; background:var(--surface); }
        .empty-state .icon { font-size:3rem; margin-bottom:1rem; }
        .empty-state h3 { font-family:'Rajdhani',sans-serif; font-size:1.4rem; margin-bottom:.5rem; }

        @media(max-width:600px){ .container{padding:1rem;} nav a{font-size:.8rem;padding:1.4rem .5rem;} }
    </style>
</head>
<body>

<nav>
    <div class="nav-brand">E-<span>Challan</span></div>
    <a href="index.php">Add Challan</a>
    <a href="display.php" class="active">View Records</a>
    <a href="vehicle_report.php">Vehicle Report</a>
    <span style="margin-left:auto;color:var(--text-muted);font-size:.85rem;">👤 Admin &nbsp;|&nbsp; <a href="logout.php">🚪 Logout</a></span>
</nav>

<div class="hero-strip">
    <h1>Challan <span>Records</span></h1>
    <p>All challan records — fetched using JOIN queries (cities + violations + vehicles)</p>
</div>

<div class="container">
<?php

// ── FILTERS ───────────────────────────────────────────────────────
// FIX: whitelist validation (not just escaping) + NEW vehicle-number search
$allowed_status   = ['', 'Paid', 'Pending', 'Warning'];
$allowed_category = ['', '2 Wheeler', '4 Wheeler', 'Heavy Vehicle'];
$filter_status   = in_array($_GET['status'] ?? '', $allowed_status, true) ? ($_GET['status'] ?? '') : '';
$filter_category = in_array($_GET['category'] ?? '', $allowed_category, true) ? ($_GET['category'] ?? '') : '';
$filter_vehicle  = strtoupper(trim($_GET['vehicle'] ?? ''));
if ($filter_vehicle !== '' && !preg_match('/^[A-Z0-9\-]{3,20}$/', $filter_vehicle)) $filter_vehicle = '';

// ── ROWS PER PAGE ─────────────────────────────────────────────────
$per_page_options = [50, 100, 200, 500, 1000];
$per_page = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 100;
if (!in_array($per_page, $per_page_options)) $per_page = 100;

// ── CURRENT PAGE ──────────────────────────────────────────────────
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;

// ── WHERE CLAUSE ──────────────────────────────────────────────────
$where_parts = [];
if (!empty($filter_status))   $where_parts[] = "challans.payment_status = '" . mysqli_real_escape_string($conn, $filter_status) . "'";
if (!empty($filter_category)) $where_parts[] = "vehicles.vehicle_category = '" . mysqli_real_escape_string($conn, $filter_category) . "'";
if (!empty($filter_vehicle))  $where_parts[] = "vehicles.vehicle_number LIKE '%" . mysqli_real_escape_string($conn, $filter_vehicle) . "%'";
$where_sql = $where_parts ? "WHERE " . implode(" AND ", $where_parts) : "";

// ── COUNT TOTAL ROWS ──────────────────────────────────────────────
$count_res = mysqli_query($conn, "
    SELECT COUNT(*) AS total FROM challans
    JOIN cities     ON challans.city_id      = cities.city_id
    JOIN violations ON challans.violation_id = violations.violation_id
    JOIN vehicles   ON challans.vehicle_id   = vehicles.vehicle_id
    $where_sql
");
$total_rows  = (int) mysqli_fetch_assoc($count_res)['total'];
$total_pages = max(1, (int) ceil($total_rows / $per_page));
if ($page > $total_pages) $page = $total_pages;
$offset = ($page - 1) * $per_page;

// ── TOTAL AMOUNT ──────────────────────────────────────────────────
$amt_res   = mysqli_query($conn, "
    SELECT SUM(challans.amount_collected) AS s FROM challans
    JOIN vehicles ON challans.vehicle_id = vehicles.vehicle_id
    $where_sql
");
$total_amt = mysqli_fetch_assoc($amt_res)['s'] ?? 0;

// ── MAIN JOIN QUERY WITH LIMIT/OFFSET ────────────────────────────
$result = mysqli_query($conn, "
    SELECT
        challans.challan_id,
        challans.challan_date,
        cities.city_name,
        cities.province,
        violations.violation_name,
        violations.fine_amount,
        vehicles.vehicle_category,
        vehicles.vehicle_number,
        challans.enforcement_method,
        challans.payment_status,
        challans.amount_collected
    FROM challans
    JOIN cities     ON challans.city_id      = cities.city_id
    JOIN violations ON challans.violation_id = violations.violation_id
    JOIN vehicles   ON challans.vehicle_id   = vehicles.vehicle_id
    $where_sql
    ORDER BY challans.challan_id DESC  -- FIX: newest first (was ASC)
    LIMIT $per_page OFFSET $offset
");

// ── URL BUILDER ───────────────────────────────────────────────────
function build_url($pg, $pp, $st, $cat, $veh = '') {
    $p = ['page' => $pg, 'per_page' => $pp];
    if ($st)  $p['status']   = $st;
    if ($cat) $p['category'] = $cat;
    if ($veh) $p['vehicle']  = $veh;
    return 'display.php?' . http_build_query($p);
}
?>

    <!-- Filter Bar -->
    <form method="GET" action="display.php" class="filter-bar">
        <label>Payment:</label>
        <select name="status" onchange="this.form.submit()">
            <option value="">All Statuses</option>
            <option value="Paid"    <?= $filter_status==='Paid'    ?'selected':'' ?>>Paid</option>
            <option value="Pending" <?= $filter_status==='Pending' ?'selected':'' ?>>Pending</option>
            <option value="Warning" <?= $filter_status==='Warning' ?'selected':'' ?>>Warning</option>
        </select>

        <label>Vehicle:</label>
        <select name="category" onchange="this.form.submit()">
            <option value="">All Categories</option>
            <option value="2 Wheeler"     <?= $filter_category==='2 Wheeler'    ?'selected':'' ?>>2 Wheeler</option>
            <option value="4 Wheeler"     <?= $filter_category==='4 Wheeler'    ?'selected':'' ?>>4 Wheeler</option>
            <option value="Heavy Vehicle" <?= $filter_category==='Heavy Vehicle'?'selected':'' ?>>Heavy Vehicle</option>
        </select>

        <label>Vehicle No.:</label>
        <input type="text" name="vehicle" value="<?= htmlspecialchars($filter_vehicle) ?>" placeholder="e.g. LEB-1234" style="background:var(--primary);border:1.5px solid var(--border);color:var(--text);padding:.45rem .85rem;border-radius:7px;font-size:.87rem;width:130px;text-transform:uppercase;">
        <button type="submit" class="btn btn-accent">🔍 Search</button>

        <label>Rows per page:</label>
        <select name="per_page" onchange="this.form.submit()">
            <?php foreach ($per_page_options as $opt): ?>
                <option value="<?= $opt ?>" <?= $per_page==$opt?'selected':'' ?>><?= $opt ?> per page</option>
            <?php endforeach; ?>
        </select>

        <input type="hidden" name="page" value="1">
        <a href="display.php" class="btn btn-accent">Clear</a>
    </form>

    <!-- Summary Chips -->
    <div class="summary-strip">
        <div class="chip">Total Records: <strong><?= number_format($total_rows) ?></strong></div>
        <div class="chip">Amount Collected: <strong>Rs <?= number_format($total_amt, 2) ?></strong></div>
        <div class="chip">Page: <strong><?= $page ?> / <?= $total_pages ?></strong></div>
        <?php if ($filter_status)   echo "<div class='chip'>Status: <strong>$filter_status</strong></div>"; ?>
        <?php if ($filter_category) echo "<div class='chip'>Category: <strong>$filter_category</strong></div>"; ?>
    </div>

    <!-- Page Info -->
    <?php $from = $total_rows > 0 ? $offset+1 : 0; $to = min($offset+$per_page, $total_rows); // FIX: was 1-0 of 0 when empty ?>
    <p class="pag-info">
        Showing <strong><?= number_format($from) ?> – <?= number_format($to) ?></strong>
        of <strong><?= number_format($total_rows) ?></strong> total records
    </p>

    <!-- Data Table -->
    <div class="table-wrapper">
        <?php if ($total_rows > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Challan ID</th>
                    <th>Date</th>
                    <th>City</th>
                    <th>Province</th>
                    <th>Violation</th>
                    <th>Fine (Rs)</th>
                    <th>Vehicle No.</th>
                    <th>Category</th>
                    <th>Enforcement</th>
                    <th>Payment</th>
                    <th>Collected (Rs)</th>
                    <th>Print</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $row_num = $offset;
            while ($row = mysqli_fetch_assoc($result)):
                $row_num++;
                $pay_class = match($row['payment_status']) {
                    'Paid'    => 'badge-paid',
                    'Pending' => 'badge-pending',
                    default   => 'badge-warning',
                };
                $veh_class = match($row['vehicle_category']) {
                    '2 Wheeler'     => 'veh-2w',
                    '4 Wheeler'     => 'veh-4w',
                    'Heavy Vehicle' => 'veh-hv',
                    default         => '',
                };
            ?>
                <tr>
                    <td style="color:var(--text-muted);font-size:.78rem;"><?= $row_num ?></td>
                    <td><span class="challan-id">CHN-<?= str_pad($row['challan_id'],4,'0',STR_PAD_LEFT) ?></span></td>
                    <td><?= date('d M Y', strtotime($row['challan_date'])) ?></td>
                    <td><?= htmlspecialchars($row['city_name']) ?></td>
                    <td style="color:var(--text-muted)"><?= htmlspecialchars($row['province']) ?></td>
                    <td><?= htmlspecialchars($row['violation_name']) ?></td>
                    <td style="color:var(--text-muted)"><?= number_format($row['fine_amount'],2) ?></td>
                    <td style="font-weight:600"><?= htmlspecialchars($row['vehicle_number']) ?></td>
                    <td><span class="veh-badge <?= $veh_class ?>"><?= htmlspecialchars($row['vehicle_category']) ?></span></td>
                    <td style="color:var(--text-muted)"><?= htmlspecialchars($row['enforcement_method']) ?></td>
                    <td><span class="badge <?= $pay_class ?>"><?= htmlspecialchars($row['payment_status']) ?></span></td>
                    <td class="amount"><?= number_format($row['amount_collected'],2) ?></td>
                    <td><a href="print_challan.php?id=<?= (int) $row['challan_id'] ?>" target="_blank" style="color:var(--accent);text-decoration:none;font-weight:600;">🖨️ Print</a></td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
        <?php else: ?>
        <div class="empty-state">
            <div class="icon"></div>
            <h3>No Records Found</h3>
            <p><a href="display.php" style="color:var(--accent)">Clear filters</a> or <a href="index.php" style="color:var(--accent)">add a challan</a>.</p>
        </div>
        <?php endif; ?>
    </div>

    <!-- Pagination Controls -->
    <?php if ($total_pages > 1): ?>
    <div class="pagination">
        <a href="<?= build_url(1, $per_page, $filter_status, $filter_category, $filter_vehicle) ?>"
           class="pag-btn <?= $page<=1?'disabled':'' ?>">« First</a>

        <a href="<?= build_url($page-1, $per_page, $filter_status, $filter_category, $filter_vehicle) ?>"
           class="pag-btn <?= $page<=1?'disabled':'' ?>">‹ Prev</a>

        <?php
        $prev = null;
        $window = 2;
        for ($i = 1; $i <= $total_pages; $i++):
            $show = ($i==1 || $i==$total_pages || ($i>=$page-$window && $i<=$page+$window));
            if (!$show) continue;
            if ($prev !== null && $i - $prev > 1) echo "<span class='pag-dots'>…</span>";
        ?>
            <a href="<?= build_url($i, $per_page, $filter_status, $filter_category, $filter_vehicle) ?>"
               class="pag-btn <?= $i==$page?'active':'' ?>"><?= $i ?></a>
        <?php $prev=$i; endfor; ?>

        <a href="<?= build_url($page+1, $per_page, $filter_status, $filter_category, $filter_vehicle) ?>"
           class="pag-btn <?= $page>=$total_pages?'disabled':'' ?>">Next ›</a>

        <a href="<?= build_url($total_pages, $per_page, $filter_status, $filter_category, $filter_vehicle) ?>"
           class="pag-btn <?= $page>=$total_pages?'disabled':'' ?>">Last »</a>

        <!-- Jump to page -->
        <form method="GET" action="display.php" style="display:flex;gap:.4rem;align-items:center;margin-left:.5rem;">
            <?php if($filter_status)   echo "<input type='hidden' name='status' value='$filter_status'>"; ?>
            <?php if($filter_category) echo "<input type='hidden' name='category' value='$filter_category'>"; ?>
            <?php if($filter_vehicle) echo "<input type='hidden' name='vehicle' value='$filter_vehicle'>"; ?>
            <input type="hidden" name="per_page" value="<?= $per_page ?>">
            <input type="number" name="page" min="1" max="<?= $total_pages ?>"
                   placeholder="Page #"
                   style="width:72px;background:var(--primary);border:1.5px solid var(--border);color:var(--text);
                          padding:.3rem .5rem;border-radius:7px;font-size:.85rem;font-family:inherit;outline:none;">
            <button type="submit" class="pag-btn">Go</button>
        </form>
    </div>
    <?php endif; ?>

</div>
</body>
</html>