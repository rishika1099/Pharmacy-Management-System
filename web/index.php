<?php
require __DIR__ . '/../app/lib.php';

if (user()) {
    go('dashboard.php');
}
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_token();
    try {
        $found = row("SELECT staff_id, password, CASE
                WHEN staff_id IN (SELECT admin_id FROM admin) THEN 'admin'
                WHEN staff_id IN (SELECT manager_id FROM manager) THEN 'manager'
                WHEN staff_id IN (SELECT pharmacist_id FROM pharmacist) THEN 'pharmacist'
                WHEN staff_id IN (SELECT cashier_id FROM cashier) THEN 'cashier' END AS role
            FROM staff WHERE lower(username) = lower(?) AND left_on IS NULL", [text('username', 'Username', 20)]);
        // Checking a dummy hash keeps the timing the same for unknown usernames.
        $hash = $found['password'] ?? '$2y$10$4JwaX1f2E1hr9DD483AzlOioW82Pi9gvjmSQwI3Z9oVndy0frx/Ve';
        if (!password_verify(text('password', 'Password', 70), $hash) || !$found || !$found['role']) {
            throw new RuleError('Invalid login. Try again.');
        }
        session_regenerate_id(true);
        // Keeping the hash means a password change ends every other session.
        $_SESSION['login'] = ['role' => $found['role'], 'id' => $found['staff_id'], 'password' => $found['password']];
        go('dashboard.php');
    } catch (RuleError $error) {
        $message = $error->getMessage();
    }
}
// Shown only on the public demo. These match data.sql.
$demo = DEMO ? ['admin' => ['asha', 'demo-admin-1'], 'manager' => ['neha', 'demo-mgr-1'],
    'pharmacist' => ['meera', 'demo-ph-1'], 'cashier' => ['ravi', 'demo-cash-1']] : [];
head('Log in');
?>
<body class="login">
<main class="window">
<?= title_bar('Log On to Pharmacy') ?>
<div class="banner"><img src="favicon.svg" alt="" width="44" height="44"><h1>Pharmacy <small>Management System</small></h1></div>
<form method="post">
  <?php if ($message): ?><p class="flash bad" role="alert"><?= e($message) ?></p><?php endif ?>
  <?= token_field() ?>
  <?= field('username', 'Username', 'text', 'required autocomplete="username" autofocus') ?>
  <?= field('password', 'Password', 'password', 'required autocomplete="current-password"') ?>
  <button>Log in</button>
<?php if (!$demo): ?>
  <p class="hint">Demo logins are in <code>data.sql</code>.</p>
<?php else: ?>
  <fieldset class="demo"><legend>Try the demo</legend>
  <?php foreach ($demo as $role => [$name, $password]): ?>
    <button type="button" data-role="<?= $role ?>" data-name="<?= $name ?>" data-password="<?= $password ?>"><b><?= ucfirst($role) ?></b> <?= $name ?> / <?= $password ?></button>
  <?php endforeach ?>
    <p class="hint">You get your own copy of the sample data, so change anything you like. It is deleted after a while.</p>
  </fieldset>
<?php endif ?>
</form>
<?php if ($demo): ?>
<script>
document.querySelectorAll('.demo button').forEach(button => button.onclick = () => {
  const { form, dataset } = button;
  form.username.value = dataset.name;
  form.password.value = dataset.password;
  form.requestSubmit();
});
</script>
<?php endif ?>
</main>
</body>
</html>
