<?php
require __DIR__ . '/../app/lib.php';
$user = require_role('admin', 'manager');

$role = $_GET['role'] ?? '';
$allowed = $user['role'] === 'admin' ? ['manager', 'pharmacist', 'cashier'] : ['pharmacist', 'cashier'];
if (!in_array($role, $allowed, true)) {
    go('dashboard.php');
}
[$table, $key] = staff_table($role);
$mine = $user['role'] === 'manager';   // managers see and change only their own staff

on_post(function () use ($user, $role, $table, $key, $mine) {
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $manager = $role === 'manager' ? null : ($mine ? $user['id'] : whole('mgr_id', 'Manager'));
        if ($manager && !in_array($manager, array_column(current_staff('manager'), 'id'))) {
            throw new RuleError('Choose a manager.');
        }
        $id = next_id('staff', 'staff_id');
        $name = [text('f_name', 'First name', 40), text('l_name', 'Last name', 40)];
        run('INSERT INTO staff VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NULL)', [$id, ...$name, free_username(), new_password(),
            text('address', 'Address', 100, false), phone(), text('email', 'Email', 100, false), date('Y-m-d')]);
        if ($role === 'manager') {
            run('INSERT INTO manager VALUES (?)', [$id]);
            run('INSERT INTO handles VALUES (?, ?)', [$user['id'], $id]);
        } else {
            run("INSERT INTO $table VALUES (?, ?)", [$id, $manager]);
        }
        return implode(' ', $name) . ' was added.';
    }

    $id = whole('id', 'Staff member');
    $person = row("SELECT s.*, t.* FROM staff s JOIN $table t ON t.$key = s.staff_id WHERE s.staff_id = ? AND s.left_on IS NULL", [$id]);
    if (!$person || ($mine && $person['mgr_id'] != $user['id'])) {
        throw new RuleError('No such staff member.');
    }
    $name = "{$person['f_name']} {$person['l_name']}";
    if ($action === 'login') {
        run('UPDATE staff SET username = ?, password = ? WHERE staff_id = ?',
            [free_username($id), new_password(false) ?: $person['password'], $id]);
        return "The login for $name was updated.";
    }
    if ($action === 'leave') {
        // Open work is handed over. Past sales, checks and payments keep the original name.
        $work = [
            'manager' => ["SELECT 1 FROM staff s LEFT JOIN pharmacist p ON p.pharmacist_id = s.staff_id
                LEFT JOIN cashier c ON c.cashier_id = s.staff_id WHERE s.left_on IS NULL AND ? IN (p.mgr_id, c.mgr_id)",
                ['UPDATE pharmacist SET mgr_id = ? WHERE mgr_id = ?', 'UPDATE cashier SET mgr_id = ? WHERE mgr_id = ?']],
            'pharmacist' => ['SELECT 1 FROM medicines WHERE phar_id = ? AND quantity > 0',
                ['UPDATE medicines SET phar_id = ? WHERE phar_id = ? AND quantity > 0']],
        ][$role] ?? null;
        if ($work && row($work[0], [$id])) {
            $to = filter_var($_POST['to'] ?? null, FILTER_VALIDATE_INT);
            if (!$to || $to === $id || !in_array($to, array_column(current_staff($role), 'id'))) {
                throw new RuleError("Choose who takes over from $name.");
            }
            foreach ($work[1] as $sql) {
                run($sql, [$to, $id]);
            }
        }
        run('UPDATE staff SET left_on = ? WHERE staff_id = ?', [date('Y-m-d'), $id]);
        return "$name was removed and can no longer log in.";
    }
    throw new RuleError('Unknown action.');
});

$people = $role === 'manager'
    ? rows("SELECT s.*, (SELECT group_concat(a.f_name, ', ') FROM handles h JOIN staff a ON a.staff_id = h.admin_id
              WHERE h.mgr_id = s.staff_id) AS boss FROM staff s JOIN manager t ON t.manager_id = s.staff_id
              WHERE s.left_on IS NULL ORDER BY s.staff_id")
    : rows("SELECT s.*, m.f_name || ' ' || m.l_name AS boss FROM staff s JOIN $table t ON t.$key = s.staff_id
              JOIN staff m ON m.staff_id = t.mgr_id WHERE s.left_on IS NULL" . ($mine ? ' AND t.mgr_id = ?' : '')
              . ' ORDER BY s.staff_id', $mine ? [$user['id']] : []);
$former = rows("SELECT s.staff_id AS ID, s.f_name || ' ' || s.l_name AS Name, s.joined_on AS Joined, s.left_on AS \"Left\"
    FROM staff s JOIN $table t ON t.$key = s.staff_id WHERE s.left_on IS NOT NULL" . ($mine ? ' AND t.mgr_id = ?' : '')
    . ' ORDER BY s.left_on DESC', $mine ? [$user['id']] : []);
$everyone = current_staff($role);

page_start(ucfirst($role) . 's');
if (!$people): ?><p class="empty">No <?= e($role) ?>s yet.</p><?php else: ?>
<div class="scroll"><table>
<thead><tr><th>ID</th><th>Name</th><th>Username</th><th>Phone</th><th>Email</th><th>Address</th>
<th><?= $role === 'manager' ? 'Handled by' : 'Manager' ?></th><th>Actions</th></tr></thead>
<tbody>
<?php foreach ($people as $p): ?>
<tr>
  <td><?= e($p['staff_id']) ?></td><td><?= e($p['f_name'] . ' ' . $p['l_name']) ?></td><td><?= e($p['username']) ?></td>
  <td><?= e($p['phone']) ?></td><td><?= e($p['email']) ?></td><td><?= e($p['address']) ?></td><td><?= e($p['boss']) ?></td>
  <td>
    <details><summary>Change login</summary>
      <form method="post"><?= token_field() ?><input type="hidden" name="id" value="<?= e($p['staff_id']) ?>">
        <label>Username<input name="username" value="<?= e($p['username']) ?>" required></label>
        <?= field('password', 'New password (blank keeps the old one)', 'password', 'autocomplete="new-password"') ?>
        <button name="action" value="login">Save</button></form>
    </details>
    <details><summary>Remove</summary>
      <form method="post"><?= token_field() ?><input type="hidden" name="id" value="<?= e($p['staff_id']) ?>">
        <?php if ($role !== 'cashier') {
            echo choice('to', 'Hand over ' . ($role === 'manager' ? 'staff' : 'stock') . ' to',
                array_filter($everyone, fn($o) => $o['id'] != $p['staff_id']), 'Nobody', '');
        } ?>
        <button class="danger" name="action" value="leave">Remove <?= e($p['f_name']) ?></button></form>
    </details>
  </td>
</tr>
<?php endforeach ?>
</tbody></table></div>
<?php endif ?>

<form method="post" class="card grid">
  <h2>Add a <?= e($role) ?></h2>
  <?= token_field() ?>
  <?= field('f_name', 'First name') . field('l_name', 'Last name') . field('phone', 'Phone', 'tel', '')
    . field('email', 'Email', 'email', '') . field('address', 'Address', 'text', '')
    . field('username', 'Username', 'text', 'required maxlength="20" autocomplete="off"')
    . field('password', 'Password (8 or more characters)', 'password', 'required minlength="8" autocomplete="new-password"') ?>
  <?= $role !== 'manager' && !$mine ? choice('mgr_id', 'Manager', current_staff('manager')) : '' ?>
  <button name="action" value="add">Add <?= e($role) ?></button>
</form>
<?php if ($former): ?><section class="card"><h2>Former <?= e($role) ?>s</h2><?php table($former) ?></section><?php endif ?>
<?php page_end();
