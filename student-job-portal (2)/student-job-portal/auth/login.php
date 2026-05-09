<?php
// auth/login.php — Login Page
session_start();

// If already logged in, redirect to appropriate dashboard
if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['role'];
    if ($role === 'admin')    header('Location: ../admin/dashboard.php');
    elseif ($role === 'employer') header('Location: ../employer/dashboard.php');
    else                          header('Location: ../student/dashboard.php');
    exit;
}

require_once '../config/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $error = 'Please fill in all fields.';
    } else {
        // Prepared statement — SQL injection safe
        $stmt = mysqli_prepare($conn, "SELECT id, name, password, role, status FROM users WHERE email = ?");
        mysqli_stmt_bind_param($stmt, 's', $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user   = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        if ($user && password_verify($password, $user['password'])) {
            if ($user['status'] === 'banned') {
                $error = 'Your account has been banned. Please contact the administrator.';
            } else {
                // Set session variables
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['name']    = $user['name'];
                $_SESSION['role']    = $user['role'];

                // Redirect based on role
                if ($user['role'] === 'admin')         header('Location: ../admin/dashboard.php');
                elseif ($user['role'] === 'employer')  header('Location: ../employer/dashboard.php');
                else                                   header('Location: ../student/dashboard.php');
                exit;
            }
        } else {
            $error = 'Invalid email or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Login — Student Job Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
    <link href="../assets/style.css" rel="stylesheet"/>
    <style>
        body { display:flex; align-items:center; justify-content:center; min-height:100vh; }
        .login-box {
            background: #fff;
            border: 1px solid var(--purple-border);
            border-radius: 16px;
            padding: 40px 36px;
            width: 100%;
            max-width: 420px;
            box-shadow: 0 8px 32px rgba(111,66,193,0.10);
        }
        .login-logo {
            text-align: center;
            margin-bottom: 28px;
        }
        .login-logo h2 {
            font-weight: 800;
            color: var(--purple-dark);
            font-size: 22px;
            margin-bottom: 4px;
        }
        .login-logo p { font-size:13px; color: var(--text-muted); margin:0; }
        .demo-creds {
            background: var(--purple-light);
            border-radius: 8px;
            padding: 12px 14px;
            font-size: 12px;
            color: var(--purple-dark);
            margin-top: 20px;
        }
        .demo-creds strong { display:block; margin-bottom: 4px; }
    </style>
</head>
<body>
    <div class="login-box">
        <div class="login-logo">
            <h2>Student Job Portal</h2>
            <p>Sign in to your account</p>
        </div>

        <?php if ($error): ?>
            <div class="alert-portal alert-error" data-auto-dismiss>⚠️ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="mb-3">
                <label class="form-label">Email Address</label>
                <input type="email" name="email" class="form-control"
                       placeholder="you@example.com"
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required/>
            </div>
            <div class="mb-4">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control"
                       placeholder="••••••••" required/>
            </div>
            <button type="submit" class="btn-purple w-100" style="width:100%;text-align:center;">
                Sign In
            </button>
        </form>

        <p style="text-align:center; font-size:13px; margin-top:18px; color: var(--text-muted);">
            Don't have an account?
            <a href="register.php" style="color:var(--purple-main);font-weight:600;">Register here</a>
        </p>

        <div class="demo-creds">
            <strong>Demo Credentials (password: <code>password</code>)</strong>
            Student: ayesha@uni.edu &nbsp;|&nbsp;
            Employer: hr@techsoft.com &nbsp;|&nbsp;
            Admin: admin@portal.com
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/script.js"></script>
</body>
</html>
