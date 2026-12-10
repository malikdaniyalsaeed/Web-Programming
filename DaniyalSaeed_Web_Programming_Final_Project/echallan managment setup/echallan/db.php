<?php
// Database Configuration (XAMPP defaults)
$host     = "localhost";
$user     = "root";
$password = "";
$database = "echallan_db";

// Create Connection
$conn = mysqli_connect($host, $user, $password, $database);

// Check Connection - generic message for the user, real error only in the log
if (!$conn) {
    error_log("DB Connection Failed: " . mysqli_connect_error());
    die("<div style='color:red; font-family:sans-serif; padding:20px;'>
        <strong>Database connection failed.</strong> Please check that
        MySQL is running in XAMPP and the database <code>echallan_db</code> exists.
    </div>");
}

// FIX: character set was never set (Urdu / special characters could break)
mysqli_set_charset($conn, "utf8mb4");
