<?php
// employer/applications.php — View & Manage Applications
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'employer') {
    header('Location: ../auth/login.php');
    exit;
}

require_once '../config/db.php';

$employer_id = $_SESSION['user_id'];
$msg         = '';
$msg_type    = 'success';

// Handle Accept / Reject
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['app_id'])) {
    $app_id = intval($_POST['app_id']);
    $action = $_POST['action'];

    $allowed_actions = ['Accepted', 'Rejected', 'Pending'];
    if (in_array($action, $allowed_actions) && $app_id > 0) {

        $check = mysqli_prepare($conn,
            "SELECT a.id FROM applications a
             JOIN jobs j ON a.job_id = j.id
             WHERE a.id = ? AND j.employer_id = ?"
        );
        mysqli_stmt_bind_param($check, 'ii', $app_id, $employer_id);
        mysqli_stmt_execute($check);
        mysqli_stmt_store_result($check);

        if (mysqli_stmt_num_rows($check) > 0) {
            mysqli_stmt_close($check);

            $stmt = mysqli_prepare($conn,
                "UPDATE applications SET status = ? WHERE id = ?"
            );
            mysqli_stmt_bind_param($stmt, 'si', $action, $app_id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            $msg = "Application status updated to {$action}.";
        } else {
            mysqli_stmt_close($check);
        }
    }
}

// Fetch applications
$stmt = mysqli_prepare($conn,
    "SELECT a.id, a.status, a.applied_at, a.cover_note,
            j.title AS job_title,
            u.name  AS student_name, u.email AS student_email
     FROM applications a
     JOIN jobs j  ON a.job_id    = j.id
     JOIN users u ON a.student_id = u.id
     WHERE j.employer_id = ?
     ORDER BY a.applied_at DESC"
);
mysqli_stmt_bind_param($stmt, 'i', $employer_id);
mysqli_stmt_execute($stmt);
$result       = mysqli_stmt_get_result($stmt);
$applications = mysqli_fetch_all($result, MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

function status_badge($status) {
    $map = [
        'Pending'  => 'badge-pending',
        'Accepted' => 'badge-accepted',
        'Rejected' => 'badge-rejected'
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
<title>Applications — Job Portal</title>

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
    <h1 class="page-title">Applications Received</h1>
</div>

<?php if ($msg): ?>
<div class="alert-portal alert-success" data-auto-dismiss>
    <?= htmlspecialchars($msg) ?>
</div>
<?php endif; ?>

<div class="card-panel">
<h5>All Applicants (<?= count($applications) ?>)</h5>

<?php if (empty($applications)): ?>

<div class="empty-state">
    <p>No applications received yet.</p>
</div>

<?php else: ?>

<?php foreach ($applications as $app): ?>

<div class="job-card">
<div class="d-flex justify-content-between align-items-start flex-wrap gap-2">

<div>
    <h6><?= htmlspecialchars($app['student_name']) ?></h6>

    <div class="job-meta">
        <span>Email: <?= htmlspecialchars($app['student_email']) ?></span>
        <span>Applied For: <strong><?= htmlspecialchars($app['job_title']) ?></strong></span>
        <span>Date: <?= date('M d, Y', strtotime($app['applied_at'])) ?></span>
    </div>

    <?php if ($app['cover_note']): ?>
    <p style="font-size:13px;color:#555;margin-bottom:10px;font-style:italic;">
        "<?= htmlspecialchars(substr($app['cover_note'],0,160)) ?>
        <?= strlen($app['cover_note']) > 160 ? '...' : '' ?>"
    </p>
    <?php endif; ?>

    <?= status_badge($app['status']) ?>
</div>

<div class="d-flex gap-2 flex-wrap align-items-center">

<form method="POST">
<input type="hidden" name="app_id" value="<?= $app['id'] ?>"/>
<input type="hidden" name="action" value="Accepted"/>
<button type="submit" class="btn btn-sm btn-success"
<?= $app['status']==='Accepted'?'disabled':'' ?>>
Accept
</button>
</form>

<form method="POST">
<input type="hidden" name="app_id" value="<?= $app['id'] ?>"/>
<input type="hidden" name="action" value="Rejected"/>
<button type="submit" class="btn btn-sm btn-danger"
<?= $app['status']==='Rejected'?'disabled':'' ?>>
Reject
</button>
</form>

<?php if ($app['status'] !== 'Pending'): ?>
<form method="POST">
<input type="hidden" name="app_id" value="<?= $app['id'] ?>"/>
<input type="hidden" name="action" value="Pending"/>
<button type="submit" class="btn btn-sm btn-outline-secondary">
Reset Status
</button>
</form>
<?php endif; ?>

</div>
</div>
</div>

<?php endforeach; ?>
<?php endif; ?>
</div>

</div>
</main>

<footer>&copy; 2025 Student Job Portal</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/script.js"></script>

</body>
</html>