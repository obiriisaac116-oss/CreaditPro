<?php
// Simple login handler using a file-backed user store.
// Creates a default user (admin / Password123) if no users.json exists.

session_start();

function sanitize($s) {
    return htmlspecialchars(trim($s), ENT_QUOTES, 'UTF-8');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.html');
    exit;
}

$username = isset($_POST['username']) ? sanitize($_POST['username']) : '';
$password = isset($_POST['password']) ? $_POST['password'] : '';

$errors = [];
if ($username === '') $errors[] = 'Username or email is required.';
if ($password === '') $errors[] = 'Password is required.';

$usersFile = __DIR__ . DIRECTORY_SEPARATOR . 'users.json';

// Initialize default user if file missing
if (!file_exists($usersFile)) {
    $default = [
        [
            'username' => 'admin',
            'email' => 'admin@example.com',
            'password' => password_hash('Password123', PASSWORD_DEFAULT)
        ]
    ];
    file_put_contents($usersFile, json_encode($default, JSON_PRETTY_PRINT));
}

$users = json_decode(file_get_contents($usersFile), true);
if (!is_array($users)) $users = [];

if (empty($errors)) {
    $found = null;
    foreach ($users as $u) {
        if (!empty($u['username']) && strcasecmp($u['username'], $username) === 0) { $found = $u; break; }
        if (!empty($u['email']) && strcasecmp($u['email'], $username) === 0) { $found = $u; break; }
    }

    if (!$found || !isset($found['password']) || !password_verify($password, $found['password'])) {
        $errors[] = 'Invalid username or password.';
    } else {
        // Success
        $_SESSION['user'] = [
            'username' => $found['username'],
            'email' => $found['email'] ?? ''
        ];
        header('Location: dashboard.php');
        exit;
    }
}

// If we reach here, show errors and a link back
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Login Error</title>
<style>
body { font-family: Arial, sans-serif; background: #f8fafc; padding: 40px; color: #111 }
.container { max-width: 640px; margin: 40px auto; background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 8px 24px rgba(0,0,0,0.06); }
ul { color: #b91c1c; }
a.button { display:inline-block; margin-top:12px; padding:10px 14px; background:#3b82f6; color:#fff; border-radius:6px; text-decoration:none }
</style>
</head>
<body>
<div class="container">
    <h2>Login Error</h2>
    <p>The following errors occurred:</p>
    <ul>
        <?php foreach ($errors as $err): ?>
            <li><?php echo sanitize($err); ?></li>
        <?php endforeach; ?>
    </ul>
    <p>
        <a class="button" href="login.html">Back to Login</a>
    </p>
</div>
</body>
</html>
