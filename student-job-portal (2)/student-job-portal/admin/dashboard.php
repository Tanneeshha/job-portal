<?php
// admin/dashboard.php — Admin Overview Dashboard
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

require_once '../config/db.php';

// Fetch summary stats
$stats = [];

$res = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM users WHERE role='student'");
$stats['students'] = mysqli_fetch_assoc($res)['cnt'];

$res = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM users WHERE role='employer'");
$stats['employers'] = mysqli_fetch_assoc($res)['cnt'];

$res = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM jobs");
$stats['jobs'] = mysqli_fetch_assoc($res)['cnt'];

$res = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM applications");
$stats['applications'] = mysqli_fetch_assoc($res)['cnt'];

$res = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM users WHERE status='banned'");
$stats['banned'] = mysqli_fetch_assoc($res)['cnt'];

// Recent users
$recent_users = mysqli_query($conn,
    "SELECT id, name, email, role, status, created_at
     FROM users ORDER BY created_at DESC LIMIT 5"
);

// Recent jobs
$recent_jobs = mysqli_query($conn,
    "SELECT j.id, j.title, j.type, j.deadline, u.name AS employer_name
     FROM jobs j JOIN users u ON j.employer_id = u.id
     ORDER BY j.created_at DESC LIMIT 5"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Admin Dashboard — Job Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
    <link href="../assets/style.css" rel="stylesheet"/>
</head>
<body>

<nav class="navbar navbar-expand-lg">
    <div class="container">
        <a class="navbar-brand" href="dashboard.php">Job Portal <span>/ Admin</span></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav">
            <span class="navbar-toggler-icon" style="filter:invert(1)"></span>
        </button>
        <div class="collapse navbar-collapse" id="nav">
            <ul class="navbar-nav ms-auto align-items-lg-center">
                <li class="nav-item"><a class="nav-link" href="dashboard.php">Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="users.php">Users</a></li>
                <li class="nav-item"><a class="nav-link" href="jobs.php">Jobs</a></li>
                <li class="nav-item"><a class="nav-link btn-logout" href="../auth/logout.php">Logout</a></li>
            </ul>
        </div>
    </div>
</nav>

<main>
<div class="container page-wrapper">

    <div class="page-header">
        <p class="page-label">Admin Panel</p>
        <h1 class="page-title">Admin Dashboard</h1>
    </div>

    <!-- Stats Row -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4 col-lg-2-4">
            <div class="stat-card">
                <div class="stat-number"><?= number_format($stats['students']) ?></div>
                <p class="stat-label">Students</p>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="stat-card">
                <div class="stat-number"><?= number_format($stats['employers']) ?></div>
                <p class="stat-label">Employers</p>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="stat-card">
                <div class="stat-number"><?= number_format($stats['jobs']) ?></div>
                <p class="stat-label">Jobs Posted</p>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="stat-card">
                <div class="stat-number"><?= number_format($stats['applications']) ?></div>
                <p class="stat-label">Applications</p>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="stat-card">
                <div class="stat-number" style="color:#dc2626"><?= $stats['banned'] ?></div>
                <p class="stat-label">Banned Users</p>
            </div>
        </div>
    </div>

    <div class="row g-3">

        <!-- Recent Users -->
        <div class="col-lg-6">
            <div class="card-panel">
                <div class="d-flex justify-content-between align-items-center" style="border-bottom:2px solid var(--purple-light);padding-bottom:10px;margin-bottom:14px;">
                    <h5 style="margin:0;border:none;padding:0;">Recent Users</h5>
                    <a href="users.php" class="btn-purple btn-purple-sm">Manage All</a>
                </div>

                <div class="table-wrapper">
                <table class="table table-bordered" style="font-size:13px;">
                    <thead><tr><th>Name</th><th>Role</th><th>Status</th></tr></thead>
                    <tbody>
                        <?php while ($u = mysqli_fetch_assoc($recent_users)): ?>
                        <tr>
                            <td>
                                <strong><?= htmlspecialchars($u['name']) ?></strong><br>
                                <small style="color:#999"><?= htmlspecialchars($u['email']) ?></small>
                            </td>
                            <td><span class="badge-type"><?= ucfirst($u['role']) ?></span></td>
                            <td>
                                <span class="badge-status <?= $u['status']==='active'?'badge-active':'badge-banned' ?>">
                                    <?= ucfirst($u['status']) ?>
                                </span>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                </div>
            </div>
        </div>

        <!-- Recent Jobs -->
        <div class="col-lg-6">
            <div class="card-panel">
                <div class="d-flex justify-content-between align-items-center" style="border-bottom:2px solid var(--purple-light);padding-bottom:10px;margin-bottom:14px;">
                    <h5 style="margin:0;border:none;padding:0;">Recent Jobs</h5>
                    <a href="jobs.php" class="btn-purple btn-purple-sm">Manage All</a>
                </div>

                <div class="table-wrapper">
                <table class="table table-bordered" style="font-size:13px;">
                    <thead><tr><th>Title</th><th>Employer</th><th>Deadline</th></tr></thead>
                    <tbody>
                        <?php while ($j = mysqli_fetch_assoc($recent_jobs)): ?>
                        <?php $expired = strtotime($j['deadline']) < strtotime('today'); ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($j['title']) ?></strong></td>
                            <td><?= htmlspecialchars($j['employer_name']) ?></td>
                            <td>
                                <?= date('M d, Y', strtotime($j['deadline'])) ?>
                                <?php if ($expired): ?>
                                    <span class="badge-status badge-rejected" style="font-size:10px;">Expired</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                </div>
            </div>
        </div>

    </div>

</div>
</main>

<footer>&copy; 2025 Student Job Portal</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/script.js"></script>
</body>
</html>