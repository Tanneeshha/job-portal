<?php
// ============================================================
// config/db.php — Database Connection
// Edit host, user, password if needed for your XAMPP setup
// ============================================================

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'student_job_portal');

$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if (!$conn) {
    die('<div style="font-family:Arial;padding:40px;color:red;">
        <h2>Database Connection Failed</h2>
        <p>' . mysqli_connect_error() . '</p>
        <p>Please check your database settings in <strong>config/db.php</strong> and make sure you have imported <strong>database.sql</strong>.</p>
    </div>');
}

mysqli_set_charset($conn, 'utf8mb4');
