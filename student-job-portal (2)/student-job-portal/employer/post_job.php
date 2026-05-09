<?php
// employer/post_job.php — Post a New Job
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'employer') {
    header('Location: ../auth/login.php');
    exit;
}

require_once '../config/db.php';

$employer_id = $_SESSION['user_id'];
$error       = '';
$success     = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title       = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $type        = trim($_POST['type'] ?? '');
    $location    = trim($_POST['location'] ?? '');
    $deadline    = trim($_POST['deadline'] ?? '');

    $allowed_types = ['Full-Time','Part-Time','Internship','Contract'];

    if ($title === '' || $description === '' || $type === '' || $location === '' || $deadline === '') {
        $error = 'All fields are required.';
    } elseif (!in_array($type, $allowed_types)) {
        $error = 'Invalid job type.';
    } elseif (strtotime($deadline) <= strtotime('today')) {
        $error = 'Deadline must be a future date.';
    } else {
        $stmt = mysqli_prepare($conn,
            "INSERT INTO jobs (employer_id, title, description, type, location, deadline)
             VALUES (?, ?, ?, ?, ?, ?)"
        );

        mysqli_stmt_bind_param($stmt, 'isssss',
            $employer_id, $title, $description, $type, $location, $deadline
        );

        if (mysqli_stmt_execute($stmt)) {
            $success = 'Job posted successfully.';
        } else {
            $error = 'Failed to post job. Please try again.';
        }

        mysqli_stmt_close($stmt);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Post Job — Job Portal</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
<link href="../assets/style.css" rel="stylesheet"/>
</head>

<body>

<nav class="navbar navbar-expand-lg">
<div class="container">
    <a class="navbar-brand" href="dashboard.php">
        Job Portal <span>/ Employer</span>
    </a>

    <div class="collapse navbar-collapse">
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
    <h1 class="page-title">Post a New Job</h1>
</div>

<?php if ($error): ?>
<div class="alert-portal alert-error" data-auto-dismiss>
    <?= htmlspecialchars($error) ?>
</div>
<?php endif; ?>

<?php if ($success): ?>
<div class="alert-portal alert-success">
    <?= htmlspecialchars($success) ?>
    <a href="dashboard.php" style="color:var(--purple-dark);font-weight:600;">
        View Listings
    </a>
</div>
<?php endif; ?>

<div class="card-panel">
<h5>Job Details</h5>

<form method="POST" action="">
<div class="row g-3">

<div class="col-md-6">
<label class="form-label">Job Title *</label>
<input type="text"
       name="title"
       class="form-control"
       placeholder="e.g. Junior Web Developer"
       value="<?= htmlspecialchars($_POST['title'] ?? '') ?>"
       required/>
</div>

<div class="col-md-6">
<label class="form-label">Location *</label>
<input type="text"
       name="location"
       class="form-control"
       placeholder="e.g. Karachi or Remote"
       value="<?= htmlspecialchars($_POST['location'] ?? '') ?>"
       required/>
</div>

<div class="col-md-6">
<label class="form-label">Job Type *</label>
<select name="type" class="form-select" required>
<option value="">-- Select Type --</option>
<?php foreach (['Full-Time','Part-Time','Internship','Contract'] as $t): ?>
<option value="<?= $t ?>" <?= (($_POST['type'] ?? '') === $t) ? 'selected' : '' ?>>
<?= $t ?>
</option>
<?php endforeach; ?>
</select>
</div>

<div class="col-md-6">
<label class="form-label">Application Deadline *</label>
<input type="date"
       name="deadline"
       class="form-control"
       min="<?= date('Y-m-d', strtotime('+1 day')) ?>"
       value="<?= htmlspecialchars($_POST['deadline'] ?? '') ?>"
       required/>
</div>

<div class="col-12">
<label class="form-label">Job Description *</label>
<textarea name="description"
          class="form-control"
          rows="6"
          placeholder="Describe responsibilities, requirements, and other details..."
          required><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
</div>

<div class="col-12 d-flex gap-2">
<button type="submit" class="btn-purple">Post Job</button>
<a href="dashboard.php" class="btn-outline-purple">Cancel</a>
</div>

</div>
</form>

</div>
</div>
</main>

<footer>&copy; 2025 Student Job Portal</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/script.js"></script>

</body>
</html>