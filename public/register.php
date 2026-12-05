<?php
declare(strict_types=1);

require __DIR__ . '/../src/users.php';
require __DIR__ . '/../src/csrf.php';

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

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
    } elseif ($username === '' || strlen($username) > 50) {
        $error = 'Username is required (max 50 characters).';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif (!user_create($username, $password)) {
        $error = 'That username is already taken.';
    } else {
        header('Location: /login.php?registered=1', true, 302);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Register</title>
</head>
<body>
    <h1>Register</h1>
    <?php if ($error !== ''): ?>
        <p style="color:red"><?= e($error) ?></p>
    <?php endif; ?>
    <form method="post" action="/register.php">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <label>Username <input type="text" name="username" maxlength="50" required></label><br>
        <label>Password <input type="password" name="password" required></label><br>
        <button type="submit">Register</button>
    </form>
    <p><a href="/login.php">Already have an account? Log in</a></p>
</body>
</html>