<?php
// student/dashboard.php — Student Dashboard
session_start();

// Access control — students only
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header('Location: ../auth/login.php');
    exit;
}

require_once '../config/db.php';

$student_id   = $_SESSION['user_id'];
$student_name = $_SESSION['name'];

// Get active (non-expired) jobs not already applied to
$stmt = mysqli_prepare($conn,
    "SELECT j.*, u.name AS employer_name
     FROM jobs j
     JOIN users u ON j.employer_id = u.id
     WHERE j.deadline >= CURDATE()
       AND j.id NOT IN (
           SELECT job_id FROM applications WHERE student_id = ?
       )
     ORDER BY j.created_at DESC
     LIMIT 10"
);
mysqli_stmt_bind_param($stmt, 'i', $student_id);
mysqli_stmt_execute($stmt);
$jobs_result = mysqli_stmt_get_result($stmt);
$jobs        = mysqli_fetch_all($jobs_result, MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

// Application count stats
$stmt2 = mysqli_prepare($conn,
    "SELECT status, COUNT(*) AS cnt FROM applications WHERE student_id = ? GROUP BY status"
);
mysqli_stmt_bind_param($stmt2, 'i', $student_id);
mysqli_stmt_execute($stmt2);
$stats_result = mysqli_stmt_get_result($stmt2);
$stats = ['Pending' => 0, 'Accepted' => 0, 'Rejected' => 0];
while ($row = mysqli_fetch_assoc($stats_result)) {
    $stats[$row['status']] = $row['cnt'];
}
mysqli_stmt_close($stmt2);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Student Dashboard — Job Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
    <link href="../assets/style.css" rel="stylesheet"/>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg">
    <div class="container">
        <a class="navbar-brand" href="dashboard.php">Job Portal <span>/ Student</span></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav">
            <span class="navbar-toggler-icon" style="filter:invert(1)"></span>
        </button>
        <div class="collapse navbar-collapse" id="nav">
            <ul class="navbar-nav ms-auto align-items-lg-center">
                <li class="nav-item"><a class="nav-link" href="dashboard.php">Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="my_applications.php">My Applications</a></li>
                <li class="nav-item"><a class="nav-link btn-logout" href="../auth/logout.php">Logout</a></li>
            </ul>
        </div>
    </div>
</nav>
<!-- END NAVBAR -->

<main>
<div class="container page-wrapper">

    <!-- Page Header -->
    <div class="page-header">
        <p class="page-label">Student Dashboard</p>
        <h1 class="page-title">Welcome back, <?= htmlspecialchars($student_name) ?>!</h1>
    </div>

    <!-- Stats Row -->
    <div class="row g-3 mb-4">
        <div class="col-4">
            <div class="stat-card">
                <div class="stat-number"><?= $stats['Pending'] ?></div>
                <p class="stat-label">Pending</p>
            </div>
        </div>
        <div class="col-4">
            <div class="stat-card">
                <div class="stat-number" style="color:#059669"><?= $stats['Accepted'] ?></div>
                <p class="stat-label">Accepted</p>
            </div>
        </div>
        <div class="col-4">
            <div class="stat-card">
                <div class="stat-number" style="color:#dc2626"><?= $stats['Rejected'] ?></div>
                <p class="stat-label">Rejected</p>
            </div>
        </div>
    </div>

    <!-- Available Jobs -->
    <div class="card-panel">
        <h5>Available Jobs</h5>

        <?php if (empty($jobs)): ?>
            <div class="empty-state">
                <div class="empty-icon">No Jobs</div>
                <p>No new jobs available right now. Check back later!</p>
            </div>
        <?php else: ?>
            <?php foreach ($jobs as $job): ?>
            <div class="job-card">
                <h6><?= htmlspecialchars($job['title']) ?></h6>
                <div class="job-meta">
                    <span>Company: <?= htmlspecialchars($job['employer_name']) ?></span>
                    <span>Location: <?= htmlspecialchars($job['location']) ?></span>
                    <span><span class="badge-type"><?= htmlspecialchars($job['type']) ?></span></span>
                    <span>Deadline: <?= date('M d, Y', strtotime($job['deadline'])) ?></span>
                </div>
                <p style="font-size:13px;color:#555;margin-bottom:12px;">
                    <?= htmlspecialchars(substr($job['description'], 0, 120)) ?>...
                </p>
                <a href="apply_job.php?id=<?= $job['id'] ?>" class="btn-purple btn-purple-sm">Apply Now</a>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Quick Link -->
    <div style="text-align:center; margin-top: 8px;">
        <a href="my_applications.php" class="btn-outline-purple">View All My Applications</a>
    </div>

</div>
</main>

<footer>&copy; 2025 Student Job Portal</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/script.js"></script>
</body>
</html>