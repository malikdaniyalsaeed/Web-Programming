<?php
require_once 'auth.php';

// Already logged in? Go to your own home page.
if (is_logged_in()) {
    header("Location: " . (is_admin() ? "index.php" : "user_dashboard.php"));
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name        = trim($_POST['full_name'] ?? '');
    $vehicle_number   = strtoupper(trim($_POST['vehicle_number'] ?? ''));
    $vehicle_category = trim($_POST['vehicle_category'] ?? '');
    $password         = $_POST['password'] ?? '';
    $confirm          = $_POST['confirm_password'] ?? '';

    $allowed_categories = ['2 Wheeler', '4 Wheeler', 'Heavy Vehicle'];

    if ($full_name === '' || $vehicle_number === '' || $vehicle_category === ''
        || $password === '' || $confirm === '') {
        $error = 'Please fill in all fields.';
    } elseif (!in_array($vehicle_category, $allowed_categories, true)) {
        $error = 'Please select a valid vehicle category.';
    } elseif (!preg_match('/^[A-Z0-9\-]{3,20}$/', $vehicle_number)) {
        $error = 'Vehicle number is not valid. Example: LEB-1234';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        // Is this vehicle number already registered?
        $stmt = mysqli_prepare($conn,
            "SELECT user_id FROM users WHERE vehicle_number = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "s", $vehicle_number);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        if ($res && mysqli_num_rows($res) > 0) {
            $error = 'This vehicle number is already registered. Please login instead.';
        }
        mysqli_stmt_close($stmt);

        if ($error === '') {
            $hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = mysqli_prepare($conn,
                "INSERT INTO users (full_name, vehicle_number, vehicle_category, password_hash, role)
                 VALUES (?, ?, ?, ?, 'user')");
            mysqli_stmt_bind_param($stmt, "ssss", $full_name, $vehicle_number, $vehicle_category, $hash);

            if (mysqli_stmt_execute($stmt)) {
                $new_user_id = mysqli_insert_id($conn);
                mysqli_stmt_close($stmt);

                // Keep the vehicles table in sync: if this vehicle is not there yet, add it.
                // If it IS there, keep its existing category (FIX: old insert.php ignored
                // the stored category and could create a mismatch).
                $stmt2 = mysqli_prepare($conn,
                    "INSERT IGNORE INTO vehicles (vehicle_category, vehicle_number) VALUES (?, ?)");
                mysqli_stmt_bind_param($stmt2, "ss", $vehicle_category, $vehicle_number);
                mysqli_stmt_execute($stmt2);
                mysqli_stmt_close($stmt2);

                // Log the new user straight in
                session_regenerate_id(true);
                $_SESSION['logged_in']        = true;
                $_SESSION['user_id']          = $new_user_id;
                $_SESSION['full_name']        = $full_name;
                $_SESSION['username']         = null;
                $_SESSION['vehicle_number']   = $vehicle_number;
                $_SESSION['vehicle_category'] = $vehicle_category;
                $_SESSION['role']             = 'user';

                header("Location: user_dashboard.php?welcome=1");
                exit;
            } else {
                $error = 'Registration failed. Please try again.';
                error_log("Signup error: " . mysqli_error($conn));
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
<title>Sign Up — E-Challan System</title>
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
input,select{width:100%;background:var(--primary);border:1.5px solid var(--border);color:var(--text);padding:.75rem 1rem;border-radius:9px;font-size:.95rem;font-family:'Inter',sans-serif;outline:none;}
input:focus,select:focus{border-color:var(--accent);box-shadow:0 0 0 3px rgba(245,158,11,.15);}
select option{background:var(--surface);}
.alert-error{background:rgba(239,68,68,.12);border:1px solid rgba(239,68,68,.3);color:#f87171;padding:.75rem 1rem;border-radius:8px;font-size:.88rem;margin-bottom:1.2rem;}
.btn{width:100%;background:var(--accent);color:#000;border:none;padding:.85rem;border-radius:9px;font-size:1.05rem;font-weight:700;font-family:'Rajdhani',sans-serif;letter-spacing:.8px;cursor:pointer;}
.btn:hover{background:var(--accent-dark);}
.hint-box{text-align:center;margin-top:1.2rem;font-size:.85rem;color:var(--text-muted);}
.hint-box a{color:var(--accent);text-decoration:none;font-weight:600;}
</style>
</head>
<body>
<div class="signup-wrapper">
    <div class="logo">
        <h1>E-<span>Challan</span></h1>
        <p>Create your account with your vehicle number</p>
    </div>
    <div class="card">
        <div class="card-title">User Sign Up</div>
        <?php if (!empty($error)): ?>
            <div class="alert-error">⚠️ <?= e($error) ?></div>
        <?php endif; ?>
        <form method="POST" action="signup.php">
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="full_name" placeholder="e.g. Daniyal Asghar" required
                       value="<?= e($_POST['full_name'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Vehicle Number</label>
                <input type="text" name="vehicle_number" placeholder="e.g. LEB-1234" maxlength="20"
                       style="text-transform:uppercase" required
                       value="<?= e($_POST['vehicle_number'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Vehicle Category</label>
                <select name="vehicle_category" required>
                    <option value="">— Select Category —</option>
                    <option value="2 Wheeler" <?= ($_POST['vehicle_category'] ?? '') === '2 Wheeler' ? 'selected' : '' ?>>🏍️ 2 Wheeler</option>
                    <option value="4 Wheeler" <?= ($_POST['vehicle_category'] ?? '') === '4 Wheeler' ? 'selected' : '' ?>>🚗 4 Wheeler</option>
                    <option value="Heavy Vehicle" <?= ($_POST['vehicle_category'] ?? '') === 'Heavy Vehicle' ? 'selected' : '' ?>>🚛 Heavy Vehicle</option>
                </select>
            </div>
            <div class="form-group">
                <label>Password (min. 6 characters)</label>
                <input type="password" name="password" placeholder="Create a password" required>
            </div>
            <div class="form-group">
                <label>Confirm Password</label>
                <input type="password" name="confirm_password" placeholder="Repeat the password" required>
            </div>
            <button type="submit" class="btn">CREATE ACCOUNT</button>
        </form>
        <div class="hint-box">Already have an account? <a href="login.php">Login here</a><br>
        Are you an admin? <a href="signup_admin.php">Create admin account</a><br>
        <a href="index.php">← Back to Home</a></div>
    </div>
</div>
</body>
</html>
