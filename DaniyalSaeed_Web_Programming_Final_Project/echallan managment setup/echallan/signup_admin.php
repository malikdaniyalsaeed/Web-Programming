<?php
require_once 'auth.php';

// Already logged in? Go to your own home page.
if (is_logged_in()) {
    header("Location: " . (is_admin() ? "index.php" : "user_dashboard.php"));
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $username  = trim($_POST['username'] ?? '');
    $batch_no  = strtoupper(trim($_POST['batch_no'] ?? ''));
    $email     = trim($_POST['email'] ?? '');
    $password  = $_POST['password'] ?? '';
    $confirm   = $_POST['confirm_password'] ?? '';

    if ($full_name === '' || $username === '' || $batch_no === ''
        || $password === '' || $confirm === '') {
        $error = 'Please fill in all required fields (name, username, batch no. and password).';
    } elseif (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $username)) {
        $error = 'Username must be 3–30 characters: letters, numbers or underscore only. Example: daniyal_admin';
    } elseif (!preg_match('/^[A-Z0-9\-]{2,20}$/', $batch_no)) {
        $error = 'Batch no. is not valid. Example: 2023-27 or BSCS-07';
    } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Email address is not valid.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        // Is this username already taken? (by the default admin or another admin)
        $stmt = mysqli_prepare($conn,
            "SELECT user_id FROM users WHERE username = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        if ($res && mysqli_num_rows($res) > 0) {
            $error = 'This username is already taken. Please choose another username.';
        }
        mysqli_stmt_close($stmt);

        if ($error === '') {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            // Admin credentials are SEPARATE from a user's:
            // username + batch_no + email, and NO vehicle number.
            $stmt = mysqli_prepare($conn,
                "INSERT INTO users (full_name, username, vehicle_number, vehicle_category,
                                    batch_no, email, password_hash, role)
                 VALUES (?, ?, NULL, NULL, ?, ?, ?, 'admin')");
            mysqli_stmt_bind_param($stmt, "sssss", $full_name, $username, $batch_no, $email, $hash);

            if (mysqli_stmt_execute($stmt)) {
                $new_admin_id = mysqli_insert_id($conn);
                mysqli_stmt_close($stmt);

                // Log the new admin straight in
                session_regenerate_id(true);
                $_SESSION['logged_in']      = true;
                $_SESSION['user_id']        = $new_admin_id;
                $_SESSION['full_name']      = $full_name;
                $_SESSION['username']       = $username;
                $_SESSION['vehicle_number'] = null;
                $_SESSION['vehicle_category'] = null;
                $_SESSION['batch_no']       = $batch_no;
                $_SESSION['email']          = $email;
                $_SESSION['role']           = 'admin';

                header("Location: index.php?admin_welcome=1");
                exit;
            } else {
                $error = 'Registration failed. Please try again.';
                error_log("Admin signup error: " . mysqli_error($conn));
                mysqli_stmt_close($stmt);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Sign Up — E-Challan System</title>
<link href="https://fonts.googleapis.com/css2?family=Rajdhani:wght@400;600;700&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
:root{--primary:#0f172a;--accent:#f59e0b;--accent-dark:#d97706;--surface:#1e293b;--surface2:#334155;--border:#475569;--text:#e2e8f0;--text-muted:#94a3b8;}
*{margin:0;padding:0;box-sizing:border-box;}
body{background:var(--primary);color:var(--text);font-family:'Inter',sans-serif;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:1rem;}
.signup-wrapper{width:100%;max-width:460px;}
.logo{text-align:center;margin-bottom:1.5rem;}
.logo h1{font-family:'Rajdhani',sans-serif;font-size:2rem;font-weight:700;}
.logo h1 span{color:var(--accent);}
.logo p{color:var(--text-muted);font-size:.85rem;margin-top:.3rem;}
.card{background:var(--surface);border:1px solid var(--surface2);border-radius:16px;padding:2rem;box-shadow:0 20px 60px rgba(0,0,0,.4);}
.card-title{font-family:'Rajdhani',sans-serif;font-size:1.3rem;font-weight:700;margin-bottom:1.5rem;}
.card-title::after{content:'';display:block;width:35px;height:3px;background:var(--accent);margin-top:5px;border-radius:2px;}
.form-group{margin-bottom:1.1rem;}
label{display:block;font-size:.78rem;font-weight:600;color:var(--text-muted);text-transform:uppercase;letter-spacing:.7px;margin-bottom:.45rem;}
input{width:100%;background:var(--primary);border:1.5px solid var(--border);color:var(--text);padding:.75rem 1rem;border-radius:9px;font-size:.95rem;font-family:'Inter',sans-serif;outline:none;}
input:focus{border-color:var(--accent);box-shadow:0 0 0 3px rgba(245,158,11,.15);}
.alert-error{background:rgba(239,68,68,.12);border:1px solid rgba(239,68,68,.3);color:#f87171;padding:.75rem 1rem;border-radius:8px;font-size:.88rem;margin-bottom:1.2rem;}
.btn{width:100%;background:var(--accent);color:#000;border:none;padding:.85rem;border-radius:9px;font-size:1.05rem;font-weight:700;font-family:'Rajdhani',sans-serif;letter-spacing:.8px;cursor:pointer;}
.btn:hover{background:var(--accent-dark);}
.hint-box{text-align:center;margin-top:1.2rem;font-size:.85rem;color:var(--text-muted);}
.hint-box a{color:var(--accent);text-decoration:none;font-weight:600;}
.note{font-size:.82rem;color:var(--text-muted);margin-top:.4rem;line-height:1.5;}
</style>
</head>
<body>
<div class="signup-wrapper">
    <div class="logo">
        <h1>E-<span>Challan</span></h1>
        <p>Create a new admin account</p>
    </div>
    <div class="card">
        <div class="card-title">Admin Sign Up</div>
        <?php if (!empty($error)): ?>
            <div class="alert-error">⚠️ <?= e($error) ?></div>
        <?php endif; ?>
        <form method="POST" action="signup_admin.php">
            <div class="form-group">
                <label>Full Name *</label>
                <input type="text" name="full_name" placeholder="e.g. Daniyal Asghar" required
                       value="<?= e($_POST['full_name'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Username (Login ID) *</label>
                <input type="text" name="username" placeholder="e.g. daniyal_admin" required
                       value="<?= e($_POST['username'] ?? '') ?>">
                <div class="note">This is what you will type on the Login page. It is separate from a user's vehicle number.</div>
            </div>
            <div class="form-group">
                <label>Batch No. *</label>
                <input type="text" name="batch_no" placeholder="e.g. 2023-27" maxlength="20"
                       style="text-transform:uppercase" required
                       value="<?= e($_POST['batch_no'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Email (optional)</label>
                <input type="email" name="email" placeholder="e.g. daniyal@example.com"
                       value="<?= e($_POST['email'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Password (min. 6 characters) *</label>
                <input type="password" name="password" placeholder="Create a password" required>
            </div>
            <div class="form-group">
                <label>Confirm Password *</label>
                <input type="password" name="confirm_password" placeholder="Repeat the password" required>
            </div>
            <button type="submit" class="btn">CREATE ADMIN ACCOUNT</button>
        </form>
        <div class="hint-box">Already an admin? <a href="login.php">Login here</a><br>
        Normal user? <a href="signup.php">User Sign Up</a> &nbsp;|&nbsp; <a href="index.php">← Back to Home</a></div>
    </div>
</div>
</body>
</html>
