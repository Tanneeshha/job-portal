<?php
// employer/dashboard.php — Employer Dashboard
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'employer') {
    header('Location: ../auth/login.php');
    exit;
}

require_once '../config/db.php';

$employer_id   = $_SESSION['user_id'];
$employer_name = $_SESSION['name'];

// Fetch jobs + applicant count
$stmt = mysqli_prepare($conn,
    "SELECT j.*, COUNT(a.id) AS applicant_count
     FROM jobs j
     LEFT JOIN applications a ON j.id = a.job_id
     WHERE j.employer_id = ?
     GROUP BY j.id
     ORDER BY j.created_at DESC"
);
mysqli_stmt_bind_param($stmt, 'i', $employer_id);
mysqli_stmt_execute($stmt);
$jobs_result = mysqli_stmt_get_result($stmt);
$jobs        = mysqli_fetch_all($jobs_result, MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

// Stats
$total_jobs = count($jobs);
$total_apps = array_sum(array_column($jobs, 'applicant_count'));

$msg = '';
if (isset($_GET['deleted']) && $_GET['deleted'] === '1') {
    $msg = 'Job deleted successfully.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Employer Dashboard — Job Portal</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
<link href="../assets/style.css" rel="stylesheet"/>
</head>

<body>

<nav class="navbar navbar-expand-lg">
<div class="container">
    <a class="navbar-brand" href="dashboard.php">Job Portal <span>/ Employer</span></a>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav">
        <span class="navbar-toggler-icon" style="filter:invert(1)"></span>
    </button>

    <div class="collapse navbar-collapse" id="nav">
        <ul class="navbar-nav ms-auto align-items-lg-center">
            <li class="nav-item"><a class="nav-link" href="dashboard.php">Dashboard</a></li>
            <li class="nav-item"><a class="nav-link" href="post_job.php">Post Job</a></li>
            <li class="nav-item"><a class="nav-link" href="applications.php">Applications</a></li>
            <li class="nav-item"><a class="nav-link btn-logout" href="../auth/logout.php">Logout</a></li>
        </ul>
    </div>
</div>
</nav>

<main>
<div class="container page-wrapper">

<div class="page-header">
    <p class="page-label">Employer Dashboard</p>
    <h1 class="page-title">
        Welcome, <?= htmlspecialchars($employer_name) ?>
    </h1>
</div>

<?php if ($msg): ?>
<div class="alert-portal alert-success" data-auto-dismiss>
    <?= htmlspecialchars($msg) ?>
</div>
<?php endif; ?>

<!-- Statistics -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-number"><?= $total_jobs ?></div>
            <p class="stat-label">Jobs Posted</p>
        </div>
    </div>

    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-number"><?= $total_apps ?></div>
            <p class="stat-label">Total Applicants</p>
        </div>
    </div>
</div>

<!-- Job Listings -->
<div class="card-panel">

<div class="d-flex justify-content-between align-items-center mb-3"
     style="border-bottom:2px solid var(--purple-light);padding-bottom:10px;">

    <h5 style="margin:0;border:none;padding:0;">My Job Listings</h5>

    <a href="post_job.php" class="btn-purple btn-purple-sm">
        Post New Job
    </a>
</div>

<?php if (empty($jobs)): ?>

<div class="empty-state">
    <p>You have not posted any jobs yet.</p>
    <a href="post_job.php" class="btn-purple btn-purple-sm" style="margin-top:14px;">
        Post Your First Job
    </a>
</div>

<?php else: ?>

<div class="table-wrapper">
<table class="table table-bordered">

<thead>
<tr>
<th>#</th>
<th>Job Title</th>
<th>Type</th>
<th>Location</th>
<th>Deadline</th>
<th>Applicants</th>
<th>Status</th>
<th>Actions</th>
</tr>
</thead>

<tbody>
<?php foreach ($jobs as $i => $job): ?>
<?php $expired = strtotime($job['deadline']) < strtotime('today'); ?>

<tr>
<td><?= $i + 1 ?></td>

<td>
<strong><?= htmlspecialchars($job['title']) ?></strong>
</td>

<td>
<span class="badge-type"><?= htmlspecialchars($job['type']) ?></span>
</td>

<td><?= htmlspecialchars($job['location']) ?></td>

<td><?= date('M d, Y', strtotime($job['deadline'])) ?></td>

<td style="text-align:center;">
<?= $job['applicant_count'] ?>
</td>

<td>
<?php if ($expired): ?>
<span class="badge-status badge-rejected">Expired</span>
<?php else: ?>
<span class="badge-status badge-active">Active</span>
<?php endif; ?>
</td>

<td>
<a href="edit_job.php?id=<?= $job['id'] ?>"
   class="btn btn-sm btn-outline-secondary">
   Edit
</a>

<a href="delete_job.php?id=<?= $job['id'] ?>"
   class="btn btn-sm btn-outline-danger ms-1"
   data-confirm="Are you sure you want to delete this job?">
   Delete
</a>
</td>

</tr>
<?php endforeach; ?>
</tbody>

</table>
</div>

<?php endif; ?>
</div>

</div>
</main>

<footer>&copy; 2025 Student Job Portal</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/script.js"></script>

</body>
</html>