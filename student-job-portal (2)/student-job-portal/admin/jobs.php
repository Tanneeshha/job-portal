<?php
// admin/jobs.php — Manage All Job Posts
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

require_once '../config/db.php';

$msg = '';

// Handle job deletion
if (isset($_GET['delete'])) {
    $del_id = intval($_GET['delete']);
    if ($del_id > 0) {
        $stmt = mysqli_prepare($conn, "DELETE FROM jobs WHERE id = ?");
        mysqli_stmt_bind_param($stmt, 'i', $del_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $msg = 'Job post deleted successfully.';
    }
}

// Filters
$type_filter    = $_GET['type']   ?? '';
$status_filter  = $_GET['status'] ?? ''; // active / expired

$where_parts = [];
$params      = [];
$types       = '';

$allowed_types = ['Full-Time','Part-Time','Internship','Contract'];
if (in_array($type_filter, $allowed_types)) {
    $where_parts[] = "j.type = ?";
    $params[]      = $type_filter;
    $types        .= 's';
}

if ($status_filter === 'active') {
    $where_parts[] = "j.deadline >= CURDATE()";
} elseif ($status_filter === 'expired') {
    $where_parts[] = "j.deadline < CURDATE()";
}

$where_sql = $where_parts ? 'WHERE ' . implode(' AND ', $where_parts) : '';

$sql = "SELECT j.*, u.name AS employer_name,
               COUNT(a.id) AS applicant_count
        FROM jobs j
        JOIN users u ON j.employer_id = u.id
        LEFT JOIN applications a ON j.id = a.job_id
        {$where_sql}
        GROUP BY j.id
        ORDER BY j.created_at DESC";

$stmt = mysqli_prepare($conn, $sql);
if ($params) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$jobs   = mysqli_fetch_all($result, MYSQLI_ASSOC);
mysqli_stmt_close($stmt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Manage Jobs — Admin</title>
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
        <h1 class="page-title">Manage Job Posts</h1>
    </div>

    <?php if ($msg): ?>
        <div class="alert-portal alert-success" data-auto-dismiss>✅ <?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>

    <!-- Filter Bar -->
    <div class="card-panel" style="padding:16px 20px;">
        <form method="GET" action="" class="row g-2 align-items-end">
            <div class="col-auto">
                <label class="form-label">Job Type</label>
                <select name="type" class="form-select form-select-sm">
                    <option value="">All Types</option>
                    <?php foreach (['Full-Time','Part-Time','Internship','Contract'] as $t): ?>
                    <option value="<?= $t ?>" <?= $type_filter===$t ? 'selected':'' ?>><?= $t ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-auto">
                <label class="form-label">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">All</option>
                    <option value="active"  <?= $status_filter==='active'  ? 'selected':'' ?>>Active</option>
                    <option value="expired" <?= $status_filter==='expired' ? 'selected':'' ?>>Expired</option>
                </select>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn-purple btn-purple-sm">Filter</button>
                <a href="jobs.php" class="btn-outline-purple btn-purple-sm ms-2">Reset</a>
            </div>
        </form>
    </div>

    <div class="card-panel">
        <h5>All Job Posts (<?= count($jobs) ?>)</h5>
        <div class="table-wrapper">
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Job Title</th>
                    <th>Employer</th>
                    <th>Type</th>
                    <th>Location</th>
                    <th>Deadline</th>
                    <th>Applicants</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($jobs)): ?>
                <tr><td colspan="9" class="text-center" style="color:#999;padding:30px;">No jobs found.</td></tr>
                <?php endif; ?>
                <?php foreach ($jobs as $i => $job): ?>
                <?php $expired = strtotime($job['deadline']) < strtotime('today'); ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><strong><?= htmlspecialchars($job['title']) ?></strong></td>
                    <td><?= htmlspecialchars($job['employer_name']) ?></td>
                    <td><span class="badge-type"><?= htmlspecialchars($job['type']) ?></span></td>
                    <td><?= htmlspecialchars($job['location']) ?></td>
                    <td><?= date('M d, Y', strtotime($job['deadline'])) ?></td>
                    <td style="text-align:center;"><?= $job['applicant_count'] ?></td>
                    <td>
                        <?php if ($expired): ?>
                            <span class="badge-status badge-rejected">Expired</span>
                        <?php else: ?>
                            <span class="badge-status badge-active">Active</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="jobs.php?delete=<?= $job['id'] ?>"
                           class="btn btn-sm btn-outline-danger"
                           data-confirm="Delete this job post? All applications will also be deleted.">Delete</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>

</div>
</main>

<footer>&copy; 2025 Student Job Portal</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/script.js"></script>
</body>
</html>
