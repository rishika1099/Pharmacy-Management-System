<?php
// One batch: correct its quantity, put it on hold, and see who bought it (for a recall).
require __DIR__ . '/../app/lib.php';
$user = require_role('admin', 'manager', 'pharmacist');
$no = get_id('no');
$find = fn() => row("SELECT m.*, d.drug_name || ' ' || d.strength || ' ' || d.form AS drug FROM medicines m JOIN drug d USING (drug_id) WHERE m.batch_no = ?", [$no]);
if (!$find()) {
    go('stock.php');
}

on_post(function () use ($user, $no, $find) {
    if ($user['role'] !== 'pharmacist') {
        throw new RuleError('Only a pharmacist can change stock.');
    }
    $batch = $find();
    $action = $_POST['action'] ?? '';
    if ($action === 'hold') {
        $status = $batch['status'] === 'Available' ? 'On hold' : 'Available';
        run('UPDATE medicines SET status = ? WHERE batch_no = ?', [$status, $no]);
        return $status === 'On hold' ? 'This batch is on hold and cannot be sold.' : 'This batch can be sold again.';
    }
    if (!in_array($action, ['more', 'less'], true)) {
        throw new RuleError('Unknown action.');
    }
    $change = whole('change', 'Quantity') * ($action === 'less' ? -1 : 1);
    $left = $batch['quantity'] + $change;
    if ($left < 0) {
        throw new RuleError("This batch only has {$batch['quantity']} left.");
    }
    run('UPDATE medicines SET quantity = ? WHERE batch_no = ?', [$left, $no]);
    run('INSERT INTO stock_change VALUES (?, ?, ?, ?, ?, ?)', [next_id('stock_change', 'change_id'), $no, $user['id'], $change,
        text('reason', 'Reason', 60), date('Y-m-d')]);
    return "This batch now has $left.";
});

$batch = $find();
page_start("Batch $no");
?>
<div class="cards">
  <div class="card"><b><?= e($batch['quantity']) ?></b><span><?= e($batch['drug']) ?></span></div>
  <div class="card"><b><?= e($batch['status']) ?></b><span>Status</span></div>
  <div class="card"><b><?= e($batch['exp_date']) ?></b><span>Expires</span></div>
</div>
<?php if ($user['role'] === 'pharmacist'): ?>
<form method="post" class="card grid"><h2>Change the quantity</h2>
  <?= token_field() . field('change', 'Units', 'number', 'min="1" required') . field('reason', 'Reason, such as Extra delivery or Damaged', 'text', 'required maxlength="60"') ?>
  <div class="inline"><button name="action" value="more">Add units</button><button name="action" value="less">Take units</button></div></form>
<form method="post" class="card"><h2>Recall or safety check</h2><?= token_field() ?>
  <button name="action" value="hold"><?= $batch['status'] === 'Available' ? 'Put on hold' : 'Allow sales again' ?></button></form>
<?php endif ?>
<section class="card"><h2>Who bought this batch</h2>
<?php table(rows("SELECT c.f_name || ' ' || c.l_name AS Customer, c.phone AS Phone, x.invoice_id AS Invoice, i.issued_on AS Date, x.quantity AS Quantity
    FROM invoice_item x JOIN invoice i USING (invoice_id) JOIN prescription p USING (prescription_id) JOIN customer c USING (customer_id)
    WHERE x.batch_no = ? ORDER BY i.invoice_id DESC", [$no]), 'Nobody has bought from this batch.') ?></section>
<section class="card"><h2>Changes made by hand</h2>
<?php table(rows("SELECT h.changed_on AS Date, h.quantity_change AS Units, h.reason AS Reason, s.f_name || ' ' || s.l_name AS Pharmacist
    FROM stock_change h JOIN staff s ON s.staff_id = h.phar_id WHERE h.batch_no = ? ORDER BY h.change_id DESC", [$no]), 'No changes yet.') ?></section>
<?php page_end();
