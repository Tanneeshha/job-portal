<?php
// employer/delete_job.php — Delete Job Handler

session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'employer') {
    header('Location: ../auth/login.php');
    exit;
}

require_once '../config/db.php';

$employer_id = $_SESSION['user_id'];
$job_id      = intval($_GET['id'] ?? 0);

if ($job_id > 0) {

    // Delete job only if it belongs to the logged-in employer
    $stmt = mysqli_prepare($conn,
        "DELETE FROM jobs WHERE id = ? AND employer_id = ?"
    );

    mysqli_stmt_bind_param($stmt, 'ii', $job_id, $employer_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

// Redirect back to dashboard after deletion
header('Location: dashboard.php?deleted=1');
exit;
?>