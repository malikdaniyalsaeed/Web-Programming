<?php
require_once 'auth.php';

// Already logged in? Send each role to its own home page.
if (is_logged_in()) {
    header("Location: " . (is_admin() ? "index.php" : "user_dashboard.php"));
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login_id = trim($_POST['login_id'] ?? '');   // admin username OR user vehicle number
    $password = $_POST['password'] ?? '';

    if ($login_id === '' || $password === '') {
        $error = 'Please enter your login ID and password.';
    } else {
        // FIX: no more hardcoded password check.
        // Admin logs in with username 'admin', users log in with their vehicle number.
        // Both are looked up in the same users table, password checked with password_verify().
        $stmt = mysqli_prepare($conn,
            "SELECT user_id, full_name, username, vehicle_number, vehicle_category,
                    batch_no, email, password_hash, role
             FROM users WHERE username = ? OR vehicle_number = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "ss", $login_id, $login_id);
        mysqli_stmt_execute($stmt);
        $res  = mysqli_stmt_get_result($stmt);
        $user = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true); // FIX: prevents session fixation
            $_SESSION['logged_in']      = true;
            $_SESSION['user_id']        = (int) $user['user_id'];
            $_SESSION['full_name']      = $user['full_name'];
            $_SESSION['username']       = $user['username'];
            $_SESSION['vehicle_number'] = $user['vehicle_number'];
            $_SESSION['vehicle_category'] = $user['vehicle_category'];
            $_SESSION['batch_no']       = $user['batch_no'];
            $_SESSION['email']          = $user['email'];
            $_SESSION['role']           = $user['role'];

            header("Location: " . ($user['role'] === 'admin' ? "index.php" : "user_dashboard.php"));
            exit;
        } else {
            $error = 'Invalid login ID or password!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login — E-Challan System</title>
<link href="https://fonts.googleapis.com/css2?family=Rajdhani:wght@400;600;700&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
:root{--primary:#0f172a;--accent:#f59e0b;--accent-dark:#d97706;--surface:#1e293b;--surface2:#334155;--border:#475569;--text:#e2e8f0;--text-muted:#94a3b8;}
*{margin:0;padding:0;box-sizing:border-box;}
body{background:var(--primary);color:var(--text);font-family:'Inter',sans-serif;min-height:100vh;display:flex;align-items:center;justify-content:center;position:relative;}
body::before{content:'';position:absolute;top:-150px;left:-150px;width:500px;height:500px;background:radial-gradient(circle,rgba(245,158,11,.09) 0%,transparent 70%);border-radius:50%;pointer-events:none;}
.login-wrapper{width:100%;max-width:420px;padding:1.5rem;position:relative;z-index:1;}
.logo{text-align:center;margin-bottom:2rem;}
.logo-icon{width:72px;height:72px;background:linear-gradient(135deg,var(--accent),var(--accent-dark));border-radius:18px;display:flex;align-items:center;justify-content:center;font-size:2.2rem;margin:0 auto 1rem;box-shadow:0 8px 30px rgba(245,158,11,.4);}
.logo h1{font-family:'Rajdhani',sans-serif;font-size:2.2rem;font-weight:700;letter-spacing:1px;}
.logo h1 span{color:var(--accent);}
.logo p{color:var(--text-muted);font-size:.85rem;margin-top:.3rem;}
.login-card{background:var(--surface);border:1px solid var(--surface2);border-radius:16px;padding:2rem;box-shadow:0 20px 60px rgba(0,0,0,.4);}
.card-title{font-family:'Rajdhani',sans-serif;font-size:1.3rem;font-weight:700;margin-bottom:1.5rem;letter-spacing:.5px;}
.card-title::after{content:'';display:block;width:35px;height:3px;background:var(--accent);margin-top:5px;border-radius:2px;}
.form-group{margin-bottom:1.2rem;}
label{display:block;font-size:.78rem;font-weight:600;color:var(--text-muted);text-transform:uppercase;letter-spacing:.7px;margin-bottom:.45rem;}
input[type="text"],input[type="password"]{width:100%;background:var(--primary);border:1.5px solid var(--border);color:var(--text);padding:.75rem 1rem;border-radius:9px;font-size:.95rem;font-family:'Inter',sans-serif;outline:none;transition:border-color .2s,box-shadow .2s;}
input:focus{border-color:var(--accent);box-shadow:0 0 0 3px rgba(245,158,11,.15);}
.alert-error{background:rgba(239,68,68,.12);border:1px solid rgba(239,68,68,.3);color:#f87171;padding:.75rem 1rem;border-radius:8px;font-size:.88rem;margin-bottom:1.2rem;}
.btn-login{width:100%;background:var(--accent);color:#000;border:none;padding:.85rem;border-radius:9px;font-size:1.05rem;font-weight:700;font-family:'Rajdhani',sans-serif;letter-spacing:.8px;cursor:pointer;transition:all .2s;margin-top:.4rem;}
.btn-login:hover{background:var(--accent-dark);transform:translateY(-1px);box-shadow:0 6px 20px rgba(245,158,11,.35);}
.hint-box{background:rgba(245,158,11,.07);border:1px solid rgba(245,158,11,.2);border-radius:8px;padding:.65rem 1rem;margin-top:1.2rem;font-size:.82rem;color:var(--text-muted);text-align:center;}
.hint-box a{color:var(--accent);text-decoration:none;font-weight:600;}
.login-footer{text-align:center;margin-top:1.5rem;color:var(--text-muted);font-size:.78rem;}
</style>
</head>
<body>
<div class="login-wrapper">
    <div class="logo">
        <div class="logo-icon">🚦</div>
        <h1>E-<span>Challan</span></h1>
        <p>Traffic Challan Management System</p>
    </div>
    <div class="login-card">
        <div class="card-title">Login</div>
        <?php if (!empty($error)): ?>
            <div class="alert-error">⚠️ <?= e($error) ?></div>
        <?php endif; ?>
        <form method="POST" action="login.php">
            <div class="form-group">
                <label>Username / Vehicle Number</label>
                <input type="text" name="login_id" placeholder="Admin: admin &nbsp;|&nbsp; User: LEB-1234" required autofocus>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="Enter password" required>
            </div>
            <button type="submit" class="btn-login">LOGIN</button>
        </form>
        <!-- FIX: the old hint box printed the admin password on the login page. Removed. -->
        <div class="hint-box">New user? <a href="signup.php">Create an account (Sign Up)</a><br>
        New admin? <a href="signup_admin.php">Create an admin account</a><br>
        <a href="index.php">← Back to Home</a></div>
    </div>
    <div class="login-footer">&copy; <?= date('Y') ?> E-Challan System &nbsp;|&nbsp; Powered by PHP &amp; MySQL</div>
</div>
</body>
</html>
