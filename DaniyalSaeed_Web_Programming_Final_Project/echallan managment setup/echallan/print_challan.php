<?php
require_once 'auth.php';
require_login();

$challan_id = (int) ($_GET['id'] ?? 0);
if ($challan_id <= 0) {
    die("Invalid challan ID.");
}

// Fetch the full challan with JOINs (same data as display.php)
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
     WHERE challans.challan_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $challan_id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$row = $res ? mysqli_fetch_assoc($res) : null;
mysqli_stmt_close($stmt);

if (!$row) {
    die("Challan not found.");
}

// SECURITY: a normal user may only print challans of HIS OWN vehicle.
if (is_user() && strtoupper((string) $row['vehicle_number']) !== strtoupper((string) current_vehicle_number())) {
    die("You can only print challans issued on your own vehicle.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Challan CHN-<?= str_pad($row['challan_id'], 4, '0', STR_PAD_LEFT) ?> — Print</title>
<style>
  *{margin:0;padding:0;box-sizing:border-box;}
  body{font-family:Arial,Helvetica,sans-serif;background:#f1f5f9;color:#111;padding:20px;}
  .toolbar{text-align:center;margin-bottom:16px;}
  .toolbar button{background:#f59e0b;border:none;padding:10px 24px;border-radius:8px;font-size:15px;font-weight:700;cursor:pointer;}
  .toolbar a{color:#334155;font-size:14px;margin-left:14px;}
  .receipt{max-width:640px;margin:0 auto;background:#fff;border:2px solid #0f172a;border-radius:10px;overflow:hidden;}
  .receipt-head{background:#0f172a;color:#fff;text-align:center;padding:20px;}
  .receipt-head h1{font-size:22px;letter-spacing:1px;}
  .receipt-head h1 span{color:#f59e0b;}
  .receipt-head p{font-size:13px;color:#cbd5e1;margin-top:4px;}
  .receipt-body{padding:22px 26px;}
  .receipt-body h2{text-align:center;font-size:17px;margin-bottom:16px;border-bottom:2px dashed #cbd5e1;padding-bottom:10px;}
  table{width:100%;border-collapse:collapse;font-size:14px;}
  td{padding:9px 6px;border-bottom:1px solid #e2e8f0;vertical-align:top;}
  td.label{width:42%;font-weight:700;color:#475569;}
  .amount{font-size:18px;font-weight:800;}
  .badge{display:inline-block;padding:3px 12px;border-radius:999px;font-size:13px;font-weight:700;}
  .badge-paid{background:#dcfce7;color:#166534;}
  .badge-pending{background:#fee2e2;color:#991b1b;}
  .badge-warning{background:#fef3c7;color:#92400e;}
  .receipt-foot{padding:16px 26px 22px;font-size:12px;color:#64748b;text-align:center;border-top:2px dashed #cbd5e1;}
  .sign-row{display:flex;justify-content:space-between;margin:26px 26px 0;font-size:13px;}
  @media print{
    body{background:#fff;padding:0;}
    .toolbar{display:none;}
    .receipt{border:2px solid #000;max-width:100%;}
  }
</style>
</head>
<body>
<div class="toolbar">
    <button onclick="window.print()">🖨️ Print Challan</button>
    <a href="<?= is_admin() ? 'display.php' : 'user_dashboard.php' ?>">← Back</a>
</div>

<div class="receipt">
    <div class="receipt-head">
        <h1>E-<span>CHALLAN</span></h1>
        <p>Traffic Challan Management System &nbsp;|&nbsp; Official Challan Receipt</p>
    </div>
    <div class="receipt-body">
        <h2>Challan No: CHN-<?= str_pad($row['challan_id'], 4, '0', STR_PAD_LEFT) ?></h2>
        <table>
            <tr><td class="label">Challan Date</td><td><?= date('d M Y', strtotime($row['challan_date'])) ?></td></tr>
            <tr><td class="label">Vehicle Number</td><td><strong><?= e($row['vehicle_number']) ?></strong></td></tr>
            <tr><td class="label">Vehicle Category</td><td><?= e($row['vehicle_category']) ?></td></tr>
            <tr><td class="label">City</td><td><?= e($row['city_name']) ?> (<?= e($row['province']) ?>)</td></tr>
            <tr><td class="label">Violation</td><td><?= e($row['violation_name']) ?></td></tr>
            <tr><td class="label">Fine Amount</td><td>Rs <?= number_format($row['fine_amount'], 2) ?></td></tr>
            <tr><td class="label">Enforcement Method</td><td><?= e($row['enforcement_method']) ?></td></tr>
            <tr><td class="label">Payment Status</td><td>
                <span class="badge badge-<?= strtolower(e($row['payment_status'])) ?>"><?= e($row['payment_status']) ?></span>
            </td></tr>
            <tr><td class="label">Amount Collected</td><td class="amount">Rs <?= number_format($row['amount_collected'], 2) ?></td></tr>
        </table>
        <div class="sign-row">
            <span>___________________<br>Issued By (Admin)</span>
            <span>___________________<br>Vehicle Owner</span>
        </div>
    </div>
    <div class="receipt-foot">
        <?php if ($row['payment_status'] === 'Paid'): ?>
            This challan has been paid. Please keep this receipt for your record.
        <?php elseif ($row['payment_status'] === 'Pending'): ?>
            This challan is pending. Please pay Rs <?= number_format($row['fine_amount'], 2) ?> at the nearest traffic office / bank.
        <?php else: ?>
            This is a warning challan. No fine is payable for this challan.
        <?php endif; ?>
        <br>Generated on <?= date('d M Y, h:i A') ?> &nbsp;|&nbsp; E-Challan System
    </div>
</div>
</body>
</html>
