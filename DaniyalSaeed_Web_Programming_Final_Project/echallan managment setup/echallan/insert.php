<?php
require_once 'auth.php';
require_admin(); // FIX: old insert.php had NO login check — anyone could POST to it.

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

$challan_date       = trim($_POST['challan_date'] ?? '');
$city_id            = (int) ($_POST['city_id'] ?? 0);
$violation_id       = (int) ($_POST['violation_id'] ?? 0);
$vehicle_category   = trim($_POST['vehicle_category'] ?? '');
$vehicle_number     = strtoupper(trim($_POST['vehicle_number'] ?? ''));
$enforcement_method = trim($_POST['enforcement_method'] ?? '');
$payment_status     = trim($_POST['payment_status'] ?? '');

$allowed_categories = ['2 Wheeler', '4 Wheeler', 'Heavy Vehicle'];
$allowed_methods    = ['Traffic Warden', 'Mobile Patrol', 'Checkpoint'];
$allowed_status     = ['Paid', 'Pending', 'Warning'];

if (empty($challan_date) || $city_id <= 0 || $violation_id <= 0
    || !in_array($vehicle_category, $allowed_categories, true)
    || $vehicle_number === ''
    || !in_array($enforcement_method, $allowed_methods, true)
    || !in_array($payment_status, $allowed_status, true)) {
    header("Location: index.php?status=error");
    exit;
}

// ── Fetch the real fine for this violation (server-side, not from the form) ──
$stmt = mysqli_prepare($conn, "SELECT fine_amount FROM violations WHERE violation_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $violation_id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$fine_row = $res ? mysqli_fetch_assoc($res) : null;
mysqli_stmt_close($stmt);
if (!$fine_row) {
    header("Location: index.php?status=error");
    exit;
}

// FIX (amount logic): Paid = full fine, Pending / Warning = 0.
// The amount typed in the form is ignored — otherwise Paid+0 or Pending+5000 was possible.
$amount_collected = ($payment_status === 'Paid') ? (float) $fine_row['fine_amount'] : 0.00;

// ── Find or Create Vehicle (prepared statements, no string interpolation) ──
// FIX (category bug): vehicle_number is now UNIQUE. If the number already exists
// we reuse that vehicle AND its stored category — we do NOT create a second
// row with a different category for the same number.
$stmt = mysqli_prepare($conn, "SELECT vehicle_id FROM vehicles WHERE vehicle_number = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "s", $vehicle_number);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
if ($res && mysqli_num_rows($res) > 0) {
    $vehicle_id = (int) mysqli_fetch_assoc($res)['vehicle_id'];
    mysqli_stmt_close($stmt);
} else {
    mysqli_stmt_close($stmt);
    $stmt = mysqli_prepare($conn,
        "INSERT INTO vehicles (vehicle_category, vehicle_number) VALUES (?, ?)");
    mysqli_stmt_bind_param($stmt, "ss", $vehicle_category, $vehicle_number);
    if (!mysqli_stmt_execute($stmt)) {
        error_log("Vehicle insert error: " . mysqli_error($conn));
        mysqli_stmt_close($stmt);
        header("Location: index.php?status=error");
        exit;
    }
    $vehicle_id = (int) mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);
}

if ($vehicle_id <= 0) {
    header("Location: index.php?status=error");
    exit;
}

// ── Insert Challan (prepared statement) ──
$stmt = mysqli_prepare($conn,
    "INSERT INTO challans
        (challan_date, city_id, violation_id, vehicle_id,
         enforcement_method, payment_status, amount_collected)
     VALUES (?, ?, ?, ?, ?, ?, ?)");
mysqli_stmt_bind_param($stmt, "siiissd",
    $challan_date, $city_id, $violation_id, $vehicle_id,
    $enforcement_method, $payment_status, $amount_collected);

if (mysqli_stmt_execute($stmt)) {
    $new_id = (int) mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);
    mysqli_close($conn);
    // Redirect with the new id so the success message can offer Print.
    header("Location: index.php?status=success&id=" . $new_id);
} else {
    error_log("DB Insert Error: " . mysqli_error($conn));
    mysqli_stmt_close($stmt);
    mysqli_close($conn);
    header("Location: index.php?status=error");
}
exit;
