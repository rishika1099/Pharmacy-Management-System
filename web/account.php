<?php
require __DIR__ . '/../app/lib.php';
$user = require_role();

on_post(function () use ($user) {
    $saved = row('SELECT password FROM staff WHERE staff_id = ?', [$user['id']])['password'];
    if (!password_verify(text('current', 'Current password', 70), $saved)) {
        throw new RuleError('Your current password is not right.');
    }
    $password = new_password(false) ?: $saved;
    run('UPDATE staff SET username = ?, password = ? WHERE staff_id = ?', [free_username((int) $user['id']), $password, $user['id']]);
    $_SESSION['login']['password'] = $password;
    return 'Your login was updated.';
});

page_start('My login');
?>
<form method="post" class="card narrow">
  <?= token_field() ?>
  <label>Username<input name="username" value="<?= e($user['username']) ?>" required autocomplete="username"></label>
  <?= field('current', 'Current password', 'password', 'required autocomplete="current-password"')
    . field('password', 'New password (blank keeps the old one)', 'password', 'autocomplete="new-password"') ?>
  <button>Save</button>
</form>
<?php page_end();
