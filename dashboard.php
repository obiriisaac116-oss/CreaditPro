<?php
session_start();
if (!isset($_SESSION['user'])) {
    header('Location: login.html');
    exit;
}
$user = $_SESSION['user'];
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Dashboard</title>
<style>
body { font-family: Arial, sans-serif; background: #f7fbff; color: #111; padding: 40px; }
.card { max-width: 720px; margin: 40px auto; background: #fff; padding: 24px; border-radius: 8px; box-shadow: 0 10px 30px rgba(0,0,0,0.06); }
.logout { float: right; }
</style>
</head>
<body>
<div class="card">
    <a class="logout" href="logout.php">Logout</a>
    <h1>Welcome, <?php echo htmlspecialchars($user['username']); ?></h1>
    <p>Your email: <?php echo htmlspecialchars($user['email']); ?></p>
    <p>This is a simple protected dashboard. Implement your real app here.</p>
</div>
</body>
</html>
