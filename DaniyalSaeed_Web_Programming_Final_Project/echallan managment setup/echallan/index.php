<?php
require_once 'auth.php';

// ── FIRST INTERFACE: guests see Login / Sign Up, not the admin form ──
if (!is_logged_in()) {
    // Landing page below (no redirect loop — this IS the home page)
} elseif (is_user()) {
    header("Location: user_dashboard.php");
    exit;
}
// From here on: admin only (guest falls through to the landing page below,
// user was redirected above — do NOT call require_admin() here or guests
// would be redirected to login.php and never see the landing page).
?>
<?php if (!is_logged_in()): ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>E-Challan Management System</title>
<link href="https://fonts.googleapis.com/css2?family=Rajdhani:wght@400;600;700&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
:root{--primary:#0f172a;--accent:#f59e0b;--accent-dark:#d97706;--surface:#1e293b;--surface2:#334155;--border:#475569;--text:#e2e8f0;--text-muted:#94a3b8;}
*{margin:0;padding:0;box-sizing:border-box;}
body{background:var(--primary);color:var(--text);font-family:'Inter',sans-serif;min-height:100vh;display:flex;flex-direction:column;}
nav{background:var(--surface);border-bottom:2px solid var(--accent);padding:0 2rem;display:flex;align-items:center;gap:2rem;}
.nav-brand{font-family:'Rajdhani',sans-serif;font-size:1.6rem;font-weight:700;color:var(--accent);padding:1rem 0;}
.nav-brand span{color:var(--text);}
nav a{color:var(--text-muted);text-decoration:none;font-size:.9rem;font-weight:500;padding:1.4rem .8rem;}
nav a:hover{color:var(--accent);}
.hero{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;padding:3rem 1.5rem;gap:1rem;}
.hero h1{font-family:'Rajdhani',sans-serif;font-size:3rem;font-weight:700;}
.hero h1 span{color:var(--accent);}
.hero p{color:var(--text-muted);max-width:560px;line-height:1.6;}
.btn-row{display:flex;gap:1rem;margin-top:1rem;flex-wrap:wrap;justify-content:center;}
.btn{display:inline-block;padding:.9rem 2.2rem;border-radius:9px;font-weight:700;font-family:'Rajdhani',sans-serif;font-size:1.1rem;letter-spacing:.5px;text-decoration:none;cursor:pointer;border:none;}
.btn-primary{background:var(--accent);color:#000;}
.btn-primary:hover{background:var(--accent-dark);}
.btn-outline{background:transparent;color:var(--text);border:1.5px solid var(--border);}
.btn-outline:hover{border-color:var(--accent);color:var(--accent);}
.cards{display:flex;gap:1rem;flex-wrap:wrap;justify-content:center;margin-top:2.5rem;}
.card{background:var(--surface);border:1px solid var(--surface2);border-radius:12px;padding:1.4rem;max-width:260px;text-align:left;}
.card h3{font-family:'Rajdhani',sans-serif;color:var(--accent);margin-bottom:.4rem;}
.card p{font-size:.88rem;color:var(--text-muted);line-height:1.5;}
footer{text-align:center;color:var(--text-muted);font-size:.8rem;padding:1.5rem;}
</style>
</head>
<body>
<nav>
    <div class="nav-brand">E-<span>Challan</span></div>
    <a href="login.php">Login</a>
    <a href="signup.php">Sign Up</a>
    <a href="signup_admin.php">Admin Sign Up</a>
</nav>
<div class="hero">
    <h1>E-Challan <span>Management</span> System</h1>
    <p>Digital Traffic Challan Administration — check your challan by vehicle number,
       or login as admin to issue and manage challans.</p>
    <div class="btn-row">
        <a class="btn btn-primary" href="login.php">🔐 Login</a>
        <a class="btn btn-outline" href="signup.php">📝 Sign Up — New User</a>
        <a class="btn btn-outline" href="signup_admin.php">🛡️ Admin Sign Up — New Admin</a>
    </div>
    <div class="cards">
        <div class="card">
            <h3>👤 For Users</h3>
            <p>Sign up with your vehicle number, create a password, login and check
               whether any challan is issued on your vehicle — and print it.</p>
        </div>
        <div class="card">
            <h3>🛡️ For Admin</h3>
            <p>Default admin is <strong>admin / admin123</strong>. New admins can
               also sign up from this page — with their own name, username,
               batch no. and email (separate from a user's vehicle number).
               Login to add challans, view all records, see vehicle-wise
               reports and print any challan.</p>
        </div>
        <div class="card">
            <h3>🖨️ Printable Challan</h3>
            <p>Every challan can be printed as a proper receipt — vehicle number,
               violation, fine, city, date and payment status.</p>
        </div>
    </div>
</div>
<footer>&copy; <?= date('Y') ?> E-Challan System &nbsp;|&nbsp; Powered by PHP &amp; MySQL</footer>
</body>
</html>
<?php exit; endif; ?>
<?php
// ── ADMIN: Add Challan page (same design as before, bugs fixed) ──
$total_challans = 0; $total_amount = 0; $pending_count = 0; $paid_count = 0;
$r = mysqli_query($conn, "SELECT COUNT(*) AS c FROM challans");
if ($r) $total_challans = (int) (mysqli_fetch_assoc($r)['c'] ?? 0);
$r = mysqli_query($conn, "SELECT COALESCE(SUM(amount_collected),0) AS s FROM challans");
if ($r) $total_amount = (float) (mysqli_fetch_assoc($r)['s'] ?? 0);
$r = mysqli_query($conn, "SELECT COUNT(*) AS c FROM challans WHERE payment_status='Pending'");
if ($r) $pending_count = (int) (mysqli_fetch_assoc($r)['c'] ?? 0);
$r = mysqli_query($conn, "SELECT COUNT(*) AS c FROM challans WHERE payment_status='Paid'");
if ($r) $paid_count = (int) (mysqli_fetch_assoc($r)['c'] ?? 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Challan Management System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Rajdhani:wght@400;500;600;700&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        :root{--primary:#0f172a;--accent:#f59e0b;--accent-dark:#d97706;--surface:#1e293b;--surface2:#334155;--border:#475569;--text:#e2e8f0;--text-muted:#94a3b8;--radius:10px;}
        *{margin:0;padding:0;box-sizing:border-box;}
        body{background:var(--primary);color:var(--text);font-family:'Inter',sans-serif;min-height:100vh;}
        nav{background:var(--surface);border-bottom:2px solid var(--accent);padding:0 2rem;display:flex;align-items:center;gap:2rem;position:sticky;top:0;z-index:100;box-shadow:0 4px 20px rgba(0,0,0,.4);}
        .nav-brand{font-family:'Rajdhani',sans-serif;font-size:1.6rem;font-weight:700;color:var(--accent);letter-spacing:1px;padding:1rem 0;white-space:nowrap;}
        .nav-brand span{color:var(--text);}
        nav a{color:var(--text-muted);text-decoration:none;font-size:.9rem;font-weight:500;padding:1.4rem .8rem;border-bottom:3px solid transparent;transition:all .2s;}
        nav a:hover,nav a.active{color:var(--accent);border-bottom-color:var(--accent);}
        .nav-user{margin-left:auto;color:var(--text-muted);font-size:.85rem;}
        .nav-user a{padding:1.4rem .4rem;}
        .hero-strip{background:linear-gradient(135deg,#0f172a 0%,#1e293b 50%,#0f172a 100%);padding:2.5rem 2rem 2rem;border-bottom:1px solid var(--surface2);}
        .hero-strip h1{font-family:'Rajdhani',sans-serif;font-size:2.2rem;font-weight:700;}
        .hero-strip h1 span{color:var(--accent);}
        .hero-strip p{color:var(--text-muted);font-size:.95rem;margin-top:.4rem;}
        .stats-bar{display:flex;gap:1rem;padding:1.2rem 2rem;background:var(--surface);border-bottom:1px solid var(--surface2);overflow-x:auto;}
        .stat-card{background:var(--primary);border:1px solid var(--surface2);border-radius:var(--radius);padding:.8rem 1.4rem;min-width:150px;flex-shrink:0;}
        .stat-card .label{font-size:.75rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:.8px;}
        .stat-card .value{font-family:'Rajdhani',sans-serif;font-size:1.8rem;font-weight:700;color:var(--accent);}
        .container{max-width:900px;margin:2rem auto;padding:0 1.5rem 3rem;}
        .card{background:var(--surface);border:1px solid var(--surface2);border-radius:14px;overflow:hidden;box-shadow:0 8px 32px rgba(0,0,0,.3);}
        .card-header{background:linear-gradient(90deg,var(--surface2),var(--surface));padding:1.2rem 1.8rem;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:.8rem;}
        .card-header .icon{width:36px;height:36px;background:var(--accent);border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:1.1rem;}
        .card-header h2{font-family:'Rajdhani',sans-serif;font-size:1.3rem;font-weight:600;}
        .card-body{padding:1.8rem;}
        .form-grid{display:grid;grid-template-columns:1fr 1fr;gap:1.2rem;}
        .form-group{display:flex;flex-direction:column;gap:.4rem;}
        .form-group.full{grid-column:1/-1;}
        label{font-size:.8rem;font-weight:600;color:var(--text-muted);text-transform:uppercase;letter-spacing:.7px;}
        input,select{background:var(--primary);border:1.5px solid var(--border);color:var(--text);padding:.7rem 1rem;border-radius:8px;font-size:.95rem;font-family:'Inter',sans-serif;outline:none;width:100%;}
        input:focus,select:focus{border-color:var(--accent);box-shadow:0 0 0 3px rgba(245,158,11,.15);}
        select option{background:var(--surface);}
        .btn{display:inline-flex;align-items:center;gap:.5rem;padding:.75rem 1.8rem;border:none;border-radius:8px;font-size:.95rem;font-weight:600;font-family:'Inter',sans-serif;cursor:pointer;transition:all .2s;text-decoration:none;}
        .btn-primary{background:var(--accent);color:#000;}
        .btn-primary:hover{background:var(--accent-dark);}
        .btn-secondary{background:var(--surface2);color:var(--text);border:1px solid var(--border);}
        .form-actions{display:flex;gap:1rem;margin-top:1.5rem;padding-top:1.5rem;border-top:1px solid var(--surface2);flex-wrap:wrap;}
        .alert{padding:.9rem 1.2rem;border-radius:8px;margin-bottom:1.5rem;font-size:.9rem;display:flex;align-items:center;gap:.6rem;flex-wrap:wrap;}
        .alert-success{background:rgba(34,197,94,.12);border:1px solid rgba(34,197,94,.3);color:#4ade80;}
        .alert-error{background:rgba(239,68,68,.12);border:1px solid rgba(239,68,68,.3);color:#f87171;}
        .alert a{color:#fff;font-weight:700;}
        .section-title{font-family:'Rajdhani',sans-serif;font-size:1.4rem;font-weight:700;margin-bottom:1.2rem;}
        .section-title::after{content:'';display:block;width:40px;height:3px;background:var(--accent);margin-top:4px;border-radius:2px;}
        .note{font-size:.82rem;color:var(--text-muted);}
        @media(max-width:600px){.form-grid{grid-template-columns:1fr;}.form-group.full{grid-column:1;}}
    </style>
</head>
<body>
<nav>
    <div class="nav-brand">E-<span>Challan</span></div>
    <a href="index.php" class="active">➕ Add Challan</a>
    <a href="display.php">📋 View Records</a>
    <a href="vehicle_report.php">📊 Vehicle Report</a>
    <span class="nav-user">👤 Admin (<?= e($_SESSION['full_name'] ?? 'admin') ?><?= !empty($_SESSION['batch_no']) ? ' — Batch: ' . e($_SESSION['batch_no']) : '' ?>) &nbsp;|&nbsp; <a href="logout.php">🚪 Logout</a></span>
</nav>
<div class="hero-strip">
    <h1>E-Challan <span>Management</span> System</h1>
    <p>Digital Traffic Challan Administration &nbsp;|&nbsp; Powered by PHP &amp; MySQL</p>
</div>
<div class="stats-bar">
    <div class="stat-card"><div class="label">Total Challans</div><div class="value"><?= $total_challans ?></div></div>
    <div class="stat-card"><div class="label">Amount Collected</div><div class="value">Rs <?= number_format($total_amount) ?></div></div>
    <div class="stat-card"><div class="label">Paid</div><div class="value" style="color:#4ade80"><?= $paid_count ?></div></div>
    <div class="stat-card"><div class="label">Pending</div><div class="value" style="color:#f87171"><?= $pending_count ?></div></div>
</div>
<div class="container">
    <?php if (isset($_GET['admin_welcome'])): ?>
        <div class="alert alert-success">✅ Welcome, <?= e($_SESSION['full_name'] ?? '') ?>! Your admin account is created — username <strong><?= e($_SESSION['username'] ?? '') ?></strong><?= !empty($_SESSION['batch_no']) ? ', Batch: <strong>' . e($_SESSION['batch_no']) . '</strong>' : '' ?>. You can now add challans.</div>
    <?php endif; ?>
    <?php if (isset($_GET['status'])): ?>
        <?php if ($_GET['status'] === 'success'): ?>
            <div class="alert alert-success">✅ Challan record added successfully!
                <?php if (!empty($_GET['id'])): ?>
                    &nbsp;<a href="print_challan.php?id=<?= (int) $_GET['id'] ?>" target="_blank">🖨️ Print Challan</a>
                <?php endif; ?>
            </div>
        <?php elseif ($_GET['status'] === 'error'): ?>
            <div class="alert alert-error">❌ Error inserting record. Please try again.</div>
        <?php endif; ?>
    <?php endif; ?>

    <p class="section-title">Add New Challan Record</p>
    <div class="card">
        <div class="card-header"><div class="icon">📝</div><h2>Challan Entry Form</h2></div>
        <div class="card-body">
            <form action="insert.php" method="POST">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Challan Date</label>
                        <input type="date" name="challan_date" required value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="form-group">
                        <label>City</label>
                        <select name="city_id" required>
                            <option value="">— Select City —</option>
                            <?php
                            $cities = mysqli_query($conn, "SELECT * FROM cities ORDER BY city_name");
                            while ($city = mysqli_fetch_assoc($cities)):
                            ?>
                                <option value="<?= $city['city_id'] ?>"><?= e($city['city_name']) ?> (<?= e($city['province']) ?>)</option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Violation Type</label>
                        <select name="violation_id" id="violation_id" required>
                            <option value="">— Select Violation —</option>
                            <?php
                            $violations = mysqli_query($conn, "SELECT * FROM violations ORDER BY violation_name");
                            while ($v = mysqli_fetch_assoc($violations)):
                            ?>
                                <option value="<?= $v['violation_id'] ?>" data-fine="<?= $v['fine_amount'] ?>">
                                    <?= e($v['violation_name']) ?> — Rs <?= number_format($v['fine_amount'], 2) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Vehicle Category</label>
                        <select name="vehicle_category" required>
                            <option value="">— Select Category —</option>
                            <option value="2 Wheeler">🏍️ 2 Wheeler</option>
                            <option value="4 Wheeler">🚗 4 Wheeler</option>
                            <option value="Heavy Vehicle">🚛 Heavy Vehicle</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Vehicle Number</label>
                        <input type="text" name="vehicle_number" placeholder="e.g. LEB-1234" maxlength="20" style="text-transform:uppercase" required>
                    </div>
                    <div class="form-group">
                        <label>Enforcement Method</label>
                        <select name="enforcement_method" required>
                            <option value="">— Select Method —</option>
                            <option value="Traffic Warden">Traffic Warden</option>
                            <option value="Mobile Patrol">Mobile Patrol</option>
                            <option value="Checkpoint">Checkpoint</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Payment Status</label>
                        <select name="payment_status" id="payment_status" required>
                            <option value="">— Select Status —</option>
                            <option value="Paid">Paid</option>
                            <option value="Pending">Pending</option>
                            <option value="Warning">Warning</option>
                        </select>
                    </div>
                    <div class="form-group full" id="amount_group">
                        <label>Amount Collected (Rs)</label>
                        <input type="number" name="amount_collected" id="amount_collected" min="0" step="0.01" placeholder="e.g. 1500.00" required>
                        <span class="note">Amount is auto-filled from the violation fine when status is Paid, and set to 0 for Pending / Warning. The server re-checks this — the form value alone is not trusted. If you select Warning, this amount field hides completely, because a warning has no fine to collect.</span>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">➕ Add Challan Record</button>
                    <button type="reset" class="btn btn-secondary">🔄 Reset Form</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
// Auto-fill amount: Paid = fine amount, Pending = 0.
// NEW: if status is Warning, the amount field hides completely —
// a warning challan has no amount to collect, so there is nothing to type.
function updateAmount() {
    var v = document.getElementById('violation_id');
    var s = document.getElementById('payment_status');
    var a = document.getElementById('amount_collected');
    var g = document.getElementById('amount_group');
    if (!v || !s || !a || !g) return;
    var fine = v.options[v.selectedIndex] ? parseFloat(v.options[v.selectedIndex].getAttribute('data-fine') || 0) : 0;
    if (s.value === 'Warning') {
        g.style.display = 'none';
        a.value = '0.00';
        a.required = false;   // hidden field must not block submit
        a.disabled = true;    // disabled fields are not sent — server sets 0 anyway
    } else {
        g.style.display = '';
        a.required = true;
        a.disabled = false;
        if (s.value === 'Paid') a.value = fine.toFixed(2);
        else if (s.value === 'Pending') a.value = '0.00';
    }
}
document.getElementById('violation_id').addEventListener('change', updateAmount);
document.getElementById('payment_status').addEventListener('change', updateAmount);
// Reset button: show the amount field again after the form resets
document.querySelector('form').addEventListener('reset', function () {
    setTimeout(updateAmount, 0);
});
updateAmount(); // run once on page load (e.g. after a back-button visit)
</script>
</body>
</html>
