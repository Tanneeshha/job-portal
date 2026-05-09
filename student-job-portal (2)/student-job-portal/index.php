<?php
// index.php — Home / Landing Page
session_start();

// If already logged in, redirect to their dashboard
if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['role'];
    if ($role === 'admin')         header('Location: admin/dashboard.php');
    elseif ($role === 'employer')  header('Location: employer/dashboard.php');
    else                           header('Location: student/dashboard.php');
    exit;
}

require_once 'config/db.php';

// Fetch some stats for display
$res_jobs   = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM jobs WHERE deadline >= CURDATE()");
$total_jobs = mysqli_fetch_assoc($res_jobs)['cnt'];

$res_emp    = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM users WHERE role='employer' AND status='active'");
$total_emp  = mysqli_fetch_assoc($res_emp)['cnt'];

$res_stu    = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM users WHERE role='student' AND status='active'");
$total_stu  = mysqli_fetch_assoc($res_stu)['cnt'];

// Featured jobs (latest 4 active)
$featured = mysqli_query($conn,
    "SELECT j.id, j.title, j.type, j.location, j.deadline, u.name AS employer_name
     FROM jobs j JOIN users u ON j.employer_id = u.id
     WHERE j.deadline >= CURDATE()
     ORDER BY j.created_at DESC
     LIMIT 4"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Student Job Portal — Find Jobs & Internships</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
    <link href="assets/style.css" rel="stylesheet"/>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg">
    <div class="container">
        <a class="navbar-brand" href="index.php">Student Job Portal</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav">
            <span class="navbar-toggler-icon" style="filter:invert(1)"></span>
        </button>
        <div class="collapse navbar-collapse" id="nav">
            <ul class="navbar-nav ms-auto align-items-lg-center">
                <li class="nav-item"><a class="nav-link" href="auth/login.php">Login</a></li>
                <li class="nav-item"><a class="nav-link" href="auth/register.php">Register</a></li>
            </ul>
        </div>
    </div>
</nav>

<main>
<div class="container">

    <!-- HERO -->
    <div class="hero-section">
        <h1>Find Jobs & Internships Easily</h1>
        <p>
            A platform built for university students. Browse real job listings,
            apply online, and track your applications — all in one place.
        </p>
        <a href="auth/login.php" class="btn-purple" style="font-size:15px;padding:12px 28px;">Student Login</a>
        <a href="auth/register.php" class="btn-outline-purple" style="font-size:15px;padding:12px 28px;background:rgba(255,255,255,0.1);border-color:rgba(255,255,255,0.5);color:#fff;">Create Account</a>
    </div>

    <!-- PLATFORM STATS -->
    <div class="row g-3 mt-4">
        <div class="col-4">
            <div class="stat-card">
                <div class="stat-number"><?= $total_jobs ?></div>
                <p class="stat-label">Active Jobs</p>
            </div>
        </div>
        <div class="col-4">
            <div class="stat-card">
                <div class="stat-number"><?= $total_emp ?></div>
                <p class="stat-label">Employers</p>
            </div>
        </div>
        <div class="col-4">
            <div class="stat-card">
                <div class="stat-number"><?= $total_stu ?></div>
                <p class="stat-label">Students</p>
            </div>
        </div>
    </div>

    <!-- HOW IT WORKS -->
    <div class="row g-3 mt-2">
        <div class="col-md-4">
            <div class="card-panel text-center" style="height:100%">
                <div style="font-size:32px;margin-bottom:10px;">Browse</div>
                <h6 style="font-weight:700;color:var(--purple-dark);">Browse Jobs</h6>
                <p style="font-size:13px;color:var(--text-muted);margin:0;">
                    View hundreds of listings from verified employers. Filter by type and location.
                </p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card-panel text-center" style="height:100%">
                <div style="font-size:32px;margin-bottom:10px;">Apply</div>
                <h6 style="font-weight:700;color:var(--purple-dark);">Apply Online</h6>
                <p style="font-size:13px;color:var(--text-muted);margin:0;">
                    Submit applications with a cover note. No complex forms, no confusion.
                </p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card-panel text-center" style="height:100%">
                <div style="font-size:32px;margin-bottom:10px;">Track</div>
                <h6 style="font-weight:700;color:var(--purple-dark);">Track Status</h6>
                <p style="font-size:13px;color:var(--text-muted);margin:0;">
                    See real-time status: Pending, Accepted, or Rejected. Stay informed always.
                </p>
            </div>
        </div>
    </div>

    <!-- FEATURED JOBS -->
    <div class="card-panel mt-3">
        <div class="d-flex justify-content-between align-items-center" style="border-bottom:2px solid var(--purple-light);padding-bottom:10px;margin-bottom:16px;">
            <h5 style="margin:0;border:none;padding:0;">Featured Job Listings</h5>
            <a href="auth/register.php" class="btn-purple btn-purple-sm">Register to Apply</a>
        </div>

        <?php if (mysqli_num_rows($featured) === 0): ?>
            <div class="empty-state">
                <div class="empty-icon"></div>
                <p>No active jobs right now. Check back soon!</p>
            </div>
        <?php else: ?>
        <div class="row g-2">
        <?php while ($job = mysqli_fetch_assoc($featured)): ?>
            <div class="col-md-6">
                <div class="job-card">
                    <h6><?= htmlspecialchars($job['title']) ?></h6>
                    <div class="job-meta">
                        <span><?= htmlspecialchars($job['employer_name']) ?></span>
                        <span><?= htmlspecialchars($job['location']) ?></span>
                    </div>
                    <div>
                        <span class="badge-type"><?= htmlspecialchars($job['type']) ?></span>
                        <span style="font-size:12px;color:#999;margin-left:8px;">
                            Deadline: <?= date('M d, Y', strtotime($job['deadline'])) ?>
                        </span>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- EMPLOYER CTA -->
    <div class="card-panel mt-2 text-center" style="background:var(--purple-light);border-color:var(--purple-border);">
        <h5 style="color:var(--purple-dark);border:none;">Are you an Employer?</h5>
        <p style="color:var(--text-muted);font-size:14px;">
            Post job listings and reach thousands of talented university students.
        </p>
        <a href="auth/register.php" class="btn-purple">Post a Job — Register Free</a>
    </div>

</div>
</main>

<footer style="margin-top:40px;">&copy; 2025 Student Job Portal — Web Engineering Project</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/script.js"></script>
</body>
</html>