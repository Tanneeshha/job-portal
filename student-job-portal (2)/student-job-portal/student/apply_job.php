<?php
// student/apply_job.php — Apply for a Job
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header('Location: ../auth/login.php');
    exit;
}

require_once '../config/db.php';

$student_id = $_SESSION['user_id'];
$job_id     = intval($_GET['id'] ?? 0);
$error      = '';
$success    = '';

if ($job_id <= 0) {
    header('Location: dashboard.php');
    exit;
}

// Fetch job details (must be active and not expired)
$stmt = mysqli_prepare($conn,
    "SELECT j.*, u.name AS employer_name
     FROM jobs j JOIN users u ON j.employer_id = u.id
     WHERE j.id = ? AND j.deadline >= CURDATE()"
);
mysqli_stmt_bind_param($stmt, 'i', $job_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$job    = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$job) {
    header('Location: dashboard.php');
    exit;
}

// Check if already applied
$stmt2 = mysqli_prepare($conn,
    "SELECT id FROM applications WHERE job_id = ? AND student_id = ?"
);
mysqli_stmt_bind_param($stmt2, 'ii', $job_id, $student_id);
mysqli_stmt_execute($stmt2);
mysqli_stmt_store_result($stmt2);
$already_applied = mysqli_stmt_num_rows($stmt2) > 0;
mysqli_stmt_close($stmt2);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$already_applied) {
    $cover_note = trim($_POST['cover_note'] ?? '');

    if ($cover_note === '') {
        $error = 'Please write a cover note before applying.';
    } else {
        $stmt3 = mysqli_prepare($conn,
            "INSERT INTO applications (job_id, student_id, cover_note) VALUES (?, ?, ?)"
        );
        mysqli_stmt_bind_param($stmt3, 'iis', $job_id, $student_id, $cover_note);

        if (mysqli_stmt_execute($stmt3)) {
            $success = 'Application submitted successfully!';
            $already_applied = true;
        } else {
            // Could be duplicate (unique key), catch gracefully
            $error = 'You may have already applied for this job.';
        }
        mysqli_stmt_close($stmt3);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Apply — <?= htmlspecialchars($job['title']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
    <link href="../assets/style.css" rel="stylesheet"/>
</head>
<body>

<nav class="navbar navbar-expand-lg">
    <div class="container">
        <a class="navbar-brand" href="dashboard.php">🎓 Job Portal <span>/ Student</span></a>
        <div class="collapse navbar-collapse">
            <ul class="navbar-nav ms-auto align-items-lg-center">
                <li class="nav-item"><a class="nav-link" href="dashboard.php">🏠 Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="my_applications.php">📋 My Applications</a></li>
                <li class="nav-item"><a class="nav-link btn-logout" href="../auth/logout.php">🚪 Logout</a></li>
            </ul>
        </div>
    </div>
</nav>

<main>
<div class="container page-wrapper">

    <div class="page-header">
        <p class="page-label">Apply for Job</p>
        <h1 class="page-title"><?= htmlspecialchars($job['title']) ?></h1>
    </div>

    <?php if ($error): ?>
        <div class="alert-portal alert-error" data-auto-dismiss>⚠️ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert-portal alert-success">
            ✅ <?= htmlspecialchars($success) ?>
            <a href="my_applications.php" style="color:var(--purple-dark);font-weight:600;"> View my applications →</a>
        </div>
    <?php endif; ?>

    <!-- Job Details -->
    <div class="card-panel">
        <h5>📋 Job Details</h5>
        <div class="row g-2" style="font-size:14px;">
            <div class="col-md-6">
                <p><strong>Company:</strong> <?= htmlspecialchars($job['employer_name']) ?></p>
                <p><strong>Location:</strong> <?= htmlspecialchars($job['location']) ?></p>
            </div>
            <div class="col-md-6">
                <p><strong>Type:</strong> <span class="badge-type"><?= htmlspecialchars($job['type']) ?></span></p>
                <p><strong>Deadline:</strong> <?= date('F d, Y', strtotime($job['deadline'])) ?></p>
            </div>
            <div class="col-12">
                <p><strong>Description:</strong></p>
                <p style="color:#555;"><?= nl2br(htmlspecialchars($job['description'])) ?></p>
            </div>
        </div>
    </div>

    <!-- Application Form -->
    <?php if ($already_applied && !$success): ?>
        <div class="alert-portal alert-info">
            ℹ️ You have already applied for this job.
            <a href="my_applications.php" style="color:var(--purple-dark);font-weight:600;"> View status →</a>
        </div>
    <?php elseif (!$success): ?>
    <div class="card-panel">
        <h5>✍️ Write Your Cover Note</h5>
        <form method="POST" action="">
            <div class="mb-3">
                <label class="form-label">Cover Note <span style="color:#999;font-weight:400;">(Tell us why you're a great fit)</span></label>
                <textarea name="cover_note" class="form-control" rows="6"
                    placeholder="e.g. I am a final-year CS student with experience in..."
                    required><?= htmlspecialchars($_POST['cover_note'] ?? '') ?></textarea>
            </div>
            <div class="d-flex gap-2">
                <button type="submit" class="btn-purple">Submit Application</button>
                <a href="dashboard.php" class="btn-outline-purple">Cancel</a>
            </div>
        </form>
    </div>
    <?php endif; ?>

</div>
</main>

<footer>&copy; 2025 Student Job Portal</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/script.js"></script>
</body>
</html>
