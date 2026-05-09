<?php
// student/my_applications.php — View My Applications
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header('Location: ../auth/login.php');
    exit;
}

require_once '../config/db.php';

$student_id = $_SESSION['user_id'];

// Fetch all applications with job and employer info
$stmt = mysqli_prepare($conn,
    "SELECT a.id, a.status, a.applied_at, a.cover_note,
            j.title, j.location, j.type, j.deadline,
            u.name AS employer_name
     FROM applications a
     JOIN jobs j  ON a.job_id  = j.id
     JOIN users u ON j.employer_id = u.id
     WHERE a.student_id = ?
     ORDER BY a.applied_at DESC"
);
mysqli_stmt_bind_param($stmt, 'i', $student_id);
mysqli_stmt_execute($stmt);
$result       = mysqli_stmt_get_result($stmt);
$applications = mysqli_fetch_all($result, MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

// Badge helper
function status_badge($status) {
    $map = [
        'Pending'  => 'badge-pending',
        'Accepted' => 'badge-accepted',
        'Rejected' => 'badge-rejected',
    ];
    $cls = $map[$status] ?? 'badge-pending';
    return "<span class='badge-status {$cls}'>{$status}</span>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>My Applications — Job Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
    <link href="../assets/style.css" rel="stylesheet"/>
</head>
<body>

<nav class="navbar navbar-expand-lg">
    <div class="container">
        <a class="navbar-brand" href="dashboard.php">Job Portal <span>/ Student</span></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav">
            <span class="navbar-toggler-icon" style="filter:invert(1)"></span>
        </button>
        <div class="collapse navbar-collapse" id="nav">
            <ul class="navbar-nav ms-auto align-items-lg-center">
                <li class="nav-item"><a class="nav-link" href="dashboard.php">Home Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="my_applications.php">My Applications</a></li>
                <li class="nav-item"><a class="nav-link btn-logout" href="../auth/logout.php">Logout</a></li>
            </ul>
        </div>
    </div>
</nav>

<main>
<div class="container page-wrapper">

    <div class="page-header">
        <p class="page-label">Student Dashboard</p>
        <h1 class="page-title">My Applications</h1>
    </div>

    <div class="card-panel">
        <h5>Application History</h5>

        <?php if (empty($applications)): ?>
            <div class="empty-state">
                <div class="empty-icon">No Data</div>
                <p>You haven't applied to any jobs yet.</p>
                <a href="dashboard.php" class="btn-purple btn-purple-sm" style="margin-top:14px;">Browse Jobs</a>
            </div>
        <?php else: ?>
            <div class="table-wrapper">
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Job Title</th>
                        <th>Company</th>
                        <th>Type</th>
                        <th>Applied On</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($applications as $i => $app): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><strong><?= htmlspecialchars($app['title']) ?></strong></td>
                        <td><?= htmlspecialchars($app['employer_name']) ?></td>
                        <td><span class="badge-type"><?= htmlspecialchars($app['type']) ?></span></td>
                        <td><?= date('M d, Y', strtotime($app['applied_at'])) ?></td>
                        <td><?= status_badge($app['status']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        <?php endif; ?>
    </div>

    <div style="text-align:center;">
        <a href="dashboard.php" class="btn-outline-purple">Back to Dashboard</a>
    </div>

</div>
</main>

<footer>&copy; 2025 Student Job Portal</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/script.js"></script>
</body>
</html>