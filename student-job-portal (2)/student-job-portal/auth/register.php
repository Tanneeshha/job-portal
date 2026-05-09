<?php
// auth/register.php — Registration Page
session_start();

if (isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}

require_once '../config/db.php';

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name']     ?? '');
    $email    = trim($_POST['email']    ?? '');
    $password = trim($_POST['password'] ?? '');
    $role     = trim($_POST['role']     ?? '');
    $confirm  = trim($_POST['confirm']  ?? '');

    $allowed_roles = ['student', 'employer'];

    if ($name === '' || $email === '' || $password === '' || $role === '') {
        $error = 'Please fill in all fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } elseif (!in_array($role, $allowed_roles)) {
        $error = 'Invalid role selected.';
    } else {
        // Check if email already exists
        $stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ?");
        mysqli_stmt_bind_param($stmt, 's', $email);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);

        if (mysqli_stmt_num_rows($stmt) > 0) {
            $error = 'This email is already registered. Please login.';
            mysqli_stmt_close($stmt);
        } else {
            mysqli_stmt_close($stmt);

            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt2  = mysqli_prepare($conn, "INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt2, 'ssss', $name, $email, $hashed, $role);

            if (mysqli_stmt_execute($stmt2)) {
                $success = 'Registration successful! You can now log in.';
            } else {
                $error = 'Something went wrong. Please try again.';
            }
            mysqli_stmt_close($stmt2);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Register — Student Job Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
    <link href="../assets/style.css" rel="stylesheet"/>
    <style>
        body { display:flex; align-items:center; justify-content:center; min-height:100vh; padding: 30px 0; }
        .register-box {
            background: #fff;
            border: 1px solid var(--purple-border);
            border-radius: 16px;
            padding: 40px 36px;
            width: 100%;
            max-width: 460px;
            box-shadow: 0 8px 32px rgba(111,66,193,0.10);
        }
        .register-logo {
            text-align: center;
            margin-bottom: 26px;
        }
        .register-logo h2 {
            font-weight: 800;
            color: var(--purple-dark);
            font-size: 22px;
        }
        .register-logo p { font-size:13px; color: var(--text-muted); margin:0; }
    </style>
</head>
<body>
    <div class="register-box">
        <div class="register-logo">
            <h2>Create an Account</h2>
            <p>Join the Student Job Portal</p>
        </div>

        <?php if ($error): ?>
            <div class="alert-portal alert-error" data-auto-dismiss>⚠️ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert-portal alert-success">
                ✅ <?= htmlspecialchars($success) ?>
                <a href="login.php" style="color:var(--purple-dark);font-weight:600;">Login now →</a>
            </div>
        <?php endif; ?>

        <?php if (!$success): ?>
        <form method="POST" action="">
            <div class="mb-3">
                <label class="form-label">Full Name</label>
                <input type="text" name="name" class="form-control"
                       placeholder="e.g. Ali Memon"
                       value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required/>
            </div>
            <div class="mb-3">
                <label class="form-label">Email Address</label>
                <input type="email" name="email" class="form-control"
                       placeholder="you@example.com"
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required/>
            </div>
            <div class="mb-3">
                <label class="form-label">Register As</label>
                <select name="role" class="form-select" required>
                    <option value="">-- Select Role --</option>
                    <option value="student"  <?= (($_POST['role'] ?? '') === 'student')  ? 'selected' : '' ?>>Student</option>
                    <option value="employer" <?= (($_POST['role'] ?? '') === 'employer') ? 'selected' : '' ?>>Employer</option>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control"
                       placeholder="Minimum 6 characters" required/>
            </div>
            <div class="mb-4">
                <label class="form-label">Confirm Password</label>
                <input type="password" name="confirm" class="form-control"
                       placeholder="Re-enter password" required/>
            </div>
            <button type="submit" class="btn-purple" style="width:100%;text-align:center;">
                Create Account
            </button>
        </form>
        <?php endif; ?>

        <p style="text-align:center; font-size:13px; margin-top:18px; color: var(--text-muted);">
            Already have an account?
            <a href="login.php" style="color:var(--purple-main);font-weight:600;">Login here</a>
        </p>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/script.js"></script>
</body>
</html>
