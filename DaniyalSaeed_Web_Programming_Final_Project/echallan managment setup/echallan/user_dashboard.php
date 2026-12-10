<?php
require_once 'auth.php';
require_user(); // only normal users — admin is sent to index.php

$my_vehicle = current_vehicle_number();
$search_no  = strtoupper(trim($_GET['vehicle_number'] ?? $my_vehicle ?? ''));
$searched   = isset($_GET['vehicle_number']);
$rows       = [];
$search_error = '';

// A user may ONLY check his own vehicle number.
if ($searched && $search_no !== strtoupper((string) $my_vehicle)) {
    $search_error = 'You can only check challans for your own registered vehicle (' . e($my_vehicle ?? '') . ').';
    $search_no = $my_vehicle ?? '';
} elseif ($search_no !== '') {
    $stmt = mysqli_prepare($conn,
        "SELECT challans.challan_id, challans.challan_date,
                cities.city_name, cities.province,
                violations.violation_name, violations.fine_amount,
                vehicles.vehicle_category, vehicles.vehicle_number,
                challans.enforcement_method, challans.payment_status,
                challans.amount_collected
         FROM challans
         JOIN cities     ON challans.city_id      = cities.city_id
         JOIN violations ON challans.violation_id = violations.violation_id
         JOIN vehicles   ON challans.vehicle_id   = vehicles.vehicle_id
         WHERE vehicles.vehicle_number = ?
         ORDER BY challans.challan_id DESC");
    mysqli_stmt_bind_param($stmt, "s", $search_no);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($res && ($r = mysqli_fetch_assoc($res))) $rows[] = $r;
    mysqli_stmt_close($stmt);
}

$total_fine = 0; $total_paid = 0; $pending = 0;
foreach ($rows as $r) {
    $total_fine += (float) $r['fine_amount'];
    if ($r['payment_status'] === 'Paid') $total_paid += (float) $r['amount_collected'];
    if ($r['payment_status'] === 'Pending') $pending++;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Challans — E-Challan System</title>
<link href="https://fonts.googleapis.com/css2?family=Rajdhani:wght@400;600;700&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
:root{--primary:#0f172a;--accent:#f59e0b;--accent-dark:#d97706;--surface:#1e293b;--surface2:#334155;--border:#475569;--text:#e2e8f0;--text-muted:#94a3b8;}
*{margin:0;padding:0;box-sizing:border-box;}
body{background:var(--primary);color:var(--text);font-family:'Inter',sans-serif;min-height:100vh;}
nav{background:var(--surface);border-bottom:2px solid var(--accent);padding:0 2rem;display:flex;align-items:center;gap:2rem;}
.nav-brand{font-family:'Rajdhani',sans-serif;font-size:1.6rem;font-weight:700;color:var(--accent);padding:1rem 0;}
.nav-brand span{color:var(--text);}
nav a{color:var(--text-muted);text-decoration:none;font-size:.9rem;padding:1.4rem .8rem;}
nav a:hover,nav a.active{color:var(--accent);}
.nav-user{margin-left:auto;color:var(--text-muted);font-size:.85rem;}
.container{max-width:1000px;margin:2rem auto;padding:0 1.5rem 3rem;}
.hero h1{font-family:'Rajdhani',sans-serif;font-size:2rem;}
.hero h1 span{color:var(--accent);}
.hero p{color:var(--text-muted);margin-top:.3rem;}
.card{background:var(--surface);border:1px solid var(--surface2);border-radius:14px;padding:1.6rem;margin-top:1.5rem;}
label{font-size:.8rem;font-weight:600;color:var(--text-muted);text-transform:uppercase;letter-spacing:.7px;display:block;margin-bottom:.4rem;}
input{background:var(--primary);border:1.5px solid var(--border);color:var(--text);padding:.7rem 1rem;border-radius:8px;font-size:1rem;width:100%;max-width:320px;text-transform:uppercase;}
input:focus{border-color:var(--accent);outline:none;}
.btn{background:var(--accent);color:#000;border:none;padding:.7rem 1.6rem;border-radius:8px;font-weight:700;cursor:pointer;font-size:.95rem;margin-left:.5rem;}
.btn:hover{background:var(--accent-dark);}
.alert{padding:.9rem 1.2rem;border-radius:8px;margin-top:1.2rem;font-size:.9rem;}
.alert-success{background:rgba(34,197,94,.12);border:1px solid rgba(34,197,94,.3);color:#4ade80;}
.alert-error{background:rgba(239,68,68,.12);border:1px solid rgba(239,68,68,.3);color:#f87171;}
.alert-info{background:rgba(59,130,246,.12);border:1px solid rgba(59,130,246,.3);color:#93c5fd;}
.chips{display:flex;gap:.7rem;flex-wrap:wrap;margin-top:1.2rem;}
.chip{background:var(--surface);border:1px solid var(--surface2);border-radius:999px;padding:.35rem 1rem;font-size:.85rem;color:var(--text-muted);}
.chip strong{color:var(--accent);}
table{width:100%;border-collapse:collapse;font-size:.88rem;margin-top:1rem;}
thead th{background:var(--surface2);color:var(--accent);padding:.8rem 1rem;text-align:left;font-family:'Rajdhani',sans-serif;}
td{padding:.75rem 1rem;border-bottom:1px solid rgba(71,85,105,.3);background:var(--surface);}
.badge{display:inline-block;padding:.22rem .7rem;border-radius:999px;font-size:.76rem;font-weight:600;}
.badge-paid{background:rgba(34,197,94,.15);color:#4ade80;}
.badge-pending{background:rgba(239,68,68,.15);color:#f87171;}
.badge-warning{background:rgba(245,158,11,.15);color:#fcd34d;}
.print-btn{background:var(--surface2);color:var(--text);border:1px solid var(--border);padding:.35rem .9rem;border-radius:7px;text-decoration:none;font-size:.82rem;font-weight:600;}
.print-btn:hover{border-color:var(--accent);color:var(--accent);}
</style>
</head>
<body>
<nav>
    <div class="nav-brand">E-<span>Challan</span></div>
    <a href="user_dashboard.php" class="active">🚗 My Challans</a>
    <span class="nav-user">👤 <?= e($_SESSION['full_name'] ?? '') ?> (<?= e($my_vehicle ?? '') ?>) &nbsp;|&nbsp; <a href="logout.php">🚪 Logout</a></span>
</nav>
<div class="container">
    <div class="hero">
        <h1>Check <span>My Challan</span></h1>
        <p>Enter your vehicle number to see if any challan is issued on your vehicle.</p>
    </div>

    <?php if (isset($_GET['welcome'])): ?>
        <div class="alert alert-success">✅ Welcome, <?= e($_SESSION['full_name'] ?? '') ?>! Your account is created for vehicle <strong><?= e($my_vehicle ?? '') ?></strong>.</div>
    <?php endif; ?>

    <div class="card">
        <form method="GET" action="user_dashboard.php">
            <label>Vehicle Number</label>
            <input type="text" name="vehicle_number" maxlength="20" required
                   value="<?= e($search_no) ?>" placeholder="e.g. LEB-1234">
            <button type="submit" class="btn">🔍 Check Challan</button>
        </form>
        <?php if ($search_error): ?>
            <div class="alert alert-error">⚠️ <?= $search_error ?></div>
        <?php endif; ?>
    </div>

    <?php if ($searched && !$search_error): ?>
        <div class="chips">
            <div class="chip">Vehicle: <strong><?= e($search_no) ?></strong></div>
            <div class="chip">Total Challans: <strong><?= count($rows) ?></strong></div>
            <div class="chip">Pending: <strong><?= $pending ?></strong></div>
            <div class="chip">Total Fine: <strong>Rs <?= number_format($total_fine, 2) ?></strong></div>
            <div class="chip">Paid: <strong>Rs <?= number_format($total_paid, 2) ?></strong></div>
        </div>

        <?php if (count($rows) === 0): ?>
            <div class="alert alert-success" style="margin-top:1.2rem;">✅ Good news — no challan is issued on vehicle <strong><?= e($search_no) ?></strong>.</div>
        <?php else: ?>
            <div class="card" style="padding:0;overflow:hidden;">
            <table>
                <thead><tr>
                    <th>Challan No.</th><th>Date</th><th>Violation</th><th>Fine (Rs)</th>
                    <th>City</th><th>Status</th><th>Collected (Rs)</th><th>Print</th>
                </tr></thead>
                <tbody>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td><strong style="color:var(--accent)">CHN-<?= str_pad($r['challan_id'], 4, '0', STR_PAD_LEFT) ?></strong></td>
                        <td><?= date('d M Y', strtotime($r['challan_date'])) ?></td>
                        <td><?= e($r['violation_name']) ?></td>
                        <td><?= number_format($r['fine_amount'], 2) ?></td>
                        <td><?= e($r['city_name']) ?></td>
                        <td><span class="badge badge-<?= strtolower(e($r['payment_status'])) ?>"><?= e($r['payment_status']) ?></span></td>
                        <td><?= number_format($r['amount_collected'], 2) ?></td>
                        <td><a class="print-btn" href="print_challan.php?id=<?= (int) $r['challan_id'] ?>" target="_blank">🖨️ Print</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
</body>
</html>
