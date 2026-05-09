<?php
// admin/users.php — Manage All Users
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

require_once '../config/db.php';

$admin_id = $_SESSION['user_id'];
$msg      = '';

// Handle Ban / Unban
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['user_id'])) {
    $target_id = intval($_POST['user_id']);
    $action    = $_POST['action'];

    // Cannot ban self
    if ($target_id === $admin_id) {
        $msg = 'You cannot ban your own account.';
    } elseif (in_array($action, ['ban', 'unban']) && $target_id > 0) {
        $new_status = $action === 'ban' ? 'banned' : 'active';
        $stmt = mysqli_prepare($conn, "UPDATE users SET status = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, 'si', $new_status, $target_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $msg = 'User status updated successfully.';
    }
}

// Handle Delete
if (isset($_GET['delete'])) {
    $del_id = intval($_GET['delete']);
    if ($del_id !== $admin_id && $del_id > 0) {
        $stmt = mysqli_prepare($conn, "DELETE FROM users WHERE id = ? AND role != 'admin'");
        mysqli_stmt_bind_param($stmt, 'i', $del_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $msg = 'User deleted.';
    }
}

// Filters
$role_filter   = $_GET['role']   ?? '';
$status_filter = $_GET['status'] ?? '';

$where_parts = [];
$params      = [];
$types       = '';

if (in_array($role_filter, ['student', 'employer', 'admin'])) {
    $where_parts[] = "role = ?";
    $params[]      = $role_filter;
    $types        .= 's';
}
if (in_array($status_filter, ['active', 'banned'])) {
    $where_parts[] = "status = ?";
    $params[]      = $status_filter;
    $types        .= 's';
}

$where_sql = $where_parts ? 'WHERE ' . implode(' AND ', $where_parts) : '';
$sql       = "SELECT * FROM users {$where_sql} ORDER BY created_at DESC";
$stmt      = mysqli_prepare($conn, $sql);

if ($params) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$users  = mysqli_fetch_all($result, MYSQLI_ASSOC);
mysqli_stmt_close($stmt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Manage Users — Admin</title>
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
        <h1 class="page-title">Manage Users</h1>
    </div>

    <?php if ($msg): ?>
        <div class="alert-portal alert-success" data-auto-dismiss><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>

    <!-- Filter Bar -->
    <div class="card-panel" style="padding:16px 20px;">
        <form method="GET" action="" class="row g-2 align-items-end">
            <div class="col-auto">
                <label class="form-label">Filter by Role</label>
                <select name="role" class="form-select form-select-sm">
                    <option value="">All Roles</option>
                    <option value="student"  <?= $role_filter==='student'  ? 'selected':'' ?>>Student</option>
                    <option value="employer" <?= $role_filter==='employer' ? 'selected':'' ?>>Employer</option>
                    <option value="admin"    <?= $role_filter==='admin'    ? 'selected':'' ?>>Admin</option>
                </select>
            </div>
            <div class="col-auto">
                <label class="form-label">Filter by Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Status</option>
                    <option value="active" <?= $status_filter==='active' ? 'selected':'' ?>>Active</option>
                    <option value="banned" <?= $status_filter==='banned' ? 'selected':'' ?>>Banned</option>
                </select>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn-purple btn-purple-sm">Filter</button>
                <a href="users.php" class="btn-outline-purple btn-purple-sm ms-2">Reset</a>
            </div>
        </form>
    </div>

    <div class="card-panel">
        <h5>All Users (<?= count($users) ?>)</h5>
        <div class="table-wrapper">
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Joined</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($users)): ?>
                <tr><td colspan="7" class="text-center" style="color:#999;padding:30px;">No users found.</td></tr>
                <?php endif; ?>
                <?php foreach ($users as $i => $u): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><strong><?= htmlspecialchars($u['name']) ?></strong></td>
                    <td><?= htmlspecialchars($u['email']) ?></td>
                    <td><span class="badge-type"><?= ucfirst($u['role']) ?></span></td>
                    <td><?= date('M d, Y', strtotime($u['created_at'])) ?></td>
                    <td>
                        <span class="badge-status <?= $u['status']==='active' ? 'badge-active' : 'badge-banned' ?>">
                            <?= ucfirst($u['status']) ?>
                        </span>
                    </td>
                    <td>
                        <?php if ($u['id'] !== $admin_id && $u['role'] !== 'admin'): ?>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="user_id" value="<?= $u['id'] ?>"/>
                            <?php if ($u['status'] === 'active'): ?>
                                <input type="hidden" name="action" value="ban"/>
                                <button type="submit" class="btn btn-sm btn-outline-danger"
                                    data-confirm="Ban this user?">Ban</button>
                            <?php else: ?>
                                <input type="hidden" name="action" value="unban"/>
                                <button type="submit" class="btn btn-sm btn-outline-success">Unban</button>
                            <?php endif; ?>
                        </form>
                        <a href="users.php?delete=<?= $u['id'] ?>"
                           class="btn btn-sm btn-outline-secondary ms-1"
                           data-confirm="Permanently delete this user? This cannot be undone.">Delete</a>
                        <?php else: ?>
                        <span style="font-size:12px;color:#999;">—</span>
                        <?php endif; ?>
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