<?php
declare(strict_types=1);
// ITCS333 A6 starter — login page. See README rubric.

require __DIR__ . '/../src/users.php';
require __DIR__ . '/../src/csrf.php';

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

// TODO: on POST validate CSRF, verify credentials (password_verify),
//       REGENERATE the session id, store the user id in the session,
//       then redirect to dashboard.php. On GET render the form (CSRF field).
function e(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $token    = isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : null;

    if (!csrf_validate($token)) {
        http_response_code(403);
        $error = 'Invalid or missing CSRF token.';
    } else {
        $user = user_find($username);
        // same generic message for wrong username or wrong password
        if ($user !== null && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);          // prevent session fixation
            unset($_SESSION['csrf_token']);       // fresh CSRF token after login
            $_SESSION['user_id']  = (int) $user['id'];
            $_SESSION['username'] = $user['username'];
            header('Location: /dashboard.php', true, 302);
            exit;
        }
        http_response_code(401);
        $error = 'Invalid username or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login</title>
</head>
<body>
    <h1>Login</h1>
    <?php if (isset($_GET['registered'])): ?>
        <p style="color:green">Registration successful. Please log in.</p>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
        <p style="color:red"><?= e($error) ?></p>
    <?php endif; ?>
    <form method="post" action="/login.php">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <label>Username <input type="text" name="username" maxlength="50" required></label><br>
        <label>Password <input type="password" name="password" required></label><br>
        <button type="submit">Login</button>
    </form>
    <p><a href="/register.php">Create an account</a></p>
</body>
</html>