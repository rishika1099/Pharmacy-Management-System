<?php
// One bill: its items, its payments, and collecting the rest.
require __DIR__ . '/../app/lib.php';
$user = require_role('admin', 'manager', 'cashier');
const MODES = ['Cash', 'Card', 'UPI', 'Cheque'];
$id = get_id('id');
$find = fn() => row("SELECT i.*, t.total, t.paid, t.due, t.status, c.f_name, c.l_name, c.phone, p.doctor_name, s.f_name || ' ' || s.l_name AS served_by
    FROM invoice i JOIN invoice_total t USING (invoice_id) JOIN prescription p USING (prescription_id)
    JOIN customer c USING (customer_id) JOIN staff s ON s.staff_id = i.cashier_id WHERE i.invoice_id = ?", [$id]);
$invoice = $find();
if (!$invoice || ($user['role'] === 'cashier' && $invoice['cashier_id'] != $user['id'])) {
    go('invoices.php');
}

on_post(function () use ($user, $id, $find) {
    if ($user['role'] !== 'cashier') {
        throw new RuleError('Only the cashier who issued this bill can collect payment.');
    }
    $due = paise($find()['due']);
    $amount = price('amount', 'Amount');
    if ($amount > $due) {
        throw new RuleError('Only ' . money($due / 100) . ' is still owed.');
    }
    $mode = $_POST['mode'] ?? '';
    if (!in_array($mode, MODES, true)) {
        throw new RuleError('Choose a payment mode.');
    }
    run('INSERT INTO payment VALUES (?, ?, ?, ?, ?, ?, ?, ?)', [next_id('payment', 'payment_id'), $id, $user['id'], $mode, $amount / 100,
        text('f_name', 'First name', 40), text('l_name', 'Last name', 40), date('Y-m-d')]);
    return 'Collected ' . money($amount / 100) . '. ' . ($amount === $due ? 'This bill is fully paid.' : money(($due - $amount) / 100) . ' is still owed.');
});

page_start("Invoice $id");
?>
<section class="card">
  <p><b><?= e($invoice['f_name'] . ' ' . $invoice['l_name']) ?></b> <?= e($invoice['phone']) ?><br>
  <?= e($invoice['issued_on']) ?>, served by <?= e($invoice['served_by']) ?><br>Prescription <?= e($invoice['prescription_id']) ?> from <?= e($invoice['doctor_name']) ?></p>
  <div class="scroll"><table><thead><tr><th>Drug</th><th>Batch</th><th>Expires</th><th>Quantity</th><th>Price</th><th>Cost</th></tr></thead><tbody>
  <?php foreach (rows("SELECT x.*, m.exp_date, d.drug_name || ' ' || d.strength AS drug FROM invoice_item x JOIN medicines m USING (batch_no)
      JOIN drug d USING (drug_id) WHERE x.invoice_id = ? ORDER BY drug, x.batch_no", [$id]) as $x): ?>
  <tr><td><?= e($x['drug']) ?></td><td><?= e($x['batch_no']) ?></td><td><?= e($x['exp_date']) ?></td><td><?= e($x['quantity']) ?></td>
  <td><?= money($x['unit_price']) ?></td><td><?= money($x['quantity'] * $x['unit_price']) ?></td></tr>
  <?php endforeach ?></tbody>
  <tfoot><tr><th colspan="5">Total</th><th><?= money($invoice['total']) ?></th></tr><tr><th colspan="5">Still owed</th><th><?= money($invoice['due']) ?></th></tr></tfoot></table></div>
  <p><?= tag($invoice['status']) ?> <?= money($invoice['paid']) ?> of <?= money($invoice['total']) ?> paid <button type="button" class="second" onclick="print()">Print bill</button></p>
</section>
<section class="card"><h2>Payments</h2>
<?php table(array_map(fn($p) => ['Amount' => money($p['Amount'])] + $p, rows("SELECT amount AS Amount, payment_mode AS Mode, f_name || ' ' || l_name AS \"Paid by\", paid_on AS Date
    FROM payment WHERE invoice_id = ? ORDER BY payment_id", [$id])), 'Nothing paid yet.') ?></section>
<?php if ($user['role'] === 'cashier' && $invoice['due'] > 0): ?>
<form method="post" class="card grid"><h2>Collect payment</h2><?= token_field() ?>
  <label>Amount (₹)<input type="number" name="amount" min="0.01" max="<?= e($invoice['due']) ?>" step="0.01" value="<?= e($invoice['due']) ?>" required></label>
  <?= choice('mode', 'Mode', array_map(fn($m) => ['id' => $m, 'label' => $m], MODES)) ?>
  <label>Paid by: first name<input name="f_name" value="<?= e($invoice['f_name']) ?>" required maxlength="40"></label>
  <label>Last name<input name="l_name" value="<?= e($invoice['l_name']) ?>" required maxlength="40"></label>
  <button>Collect</button></form>
<?php endif ?>
<?php page_end();
