<?php
require __DIR__ . '/../app/lib.php';

if (user()) {
    go('dashboard.php');
}
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_token();
    try {
        $role = text('position', 'Position', 10);
        [$table, $key] = staff_table($role);
        $found = row("SELECT s.staff_id, s.password FROM staff s JOIN $table t ON t.$key = s.staff_id
            WHERE lower(s.username) = lower(?) AND s.left_on IS NULL", [text('username', 'Username', 20)]);
        // Checking a dummy hash keeps the timing the same for unknown usernames.
        $hash = $found['password'] ?? '$2y$10$4JwaX1f2E1hr9DD483AzlOioW82Pi9gvjmSQwI3Z9oVndy0frx/Ve';
        if (!password_verify(text('password', 'Password', 70), $hash) || !$found) {
            throw new RuleError('Invalid login. Try again.');
        }
        session_regenerate_id(true);
        // Keeping the hash means a password change ends every other session.
        $_SESSION['login'] = ['role' => $role, 'id' => $found['staff_id'], 'password' => $found['password']];
        go('dashboard.php');
    } catch (RuleError $error) {
        $message = $error->getMessage();
    }
}
head('Log in');
?>
<body class="login">
<main class="window">
<?= title_bar('Log On to Pharmacy') ?>
<div class="banner"><span class="cross" aria-hidden="true">+</span><h1>Pharmacy <small>Management System</small></h1></div>
<form method="post">
  <?php if ($message): ?><p class="flash bad" role="alert"><?= e($message) ?></p><?php endif ?>
  <?= token_field() ?>
  <?= field('username', 'Username', 'text', 'required autocomplete="username" autofocus') ?>
  <?= field('password', 'Password', 'password', 'required autocomplete="current-password"') ?>
  <?= choice('position', 'Position', array_map(fn($r) => ['id' => $r, 'label' => ucfirst($r)], ROLES), 'Select position') ?>
  <button>Log in</button>
  <p class="hint">Demo logins are in <code>data.sql</code>.</p>
</form>
</main>
</body>
</html>
