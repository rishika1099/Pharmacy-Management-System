<?php
require __DIR__ . '/../app/lib.php';
$user = require_role();
$boss = in_array($user['role'], ['admin', 'manager'], true);
$count = fn(string $sql, array $args = []) => run($sql, $args)->fetchColumn();

$cards = [];
if ($boss) {
    $cards['Current staff'] = $count('SELECT count(*) FROM staff WHERE left_on IS NULL');
    $cards['Payments collected'] = money($count('SELECT coalesce(sum(amount), 0) FROM payment'));
    $cards['Still owed'] = money($count('SELECT coalesce(sum(due), 0) FROM invoice_total'));
}
if ($user['role'] === 'cashier') {
    $cards['My invoices'] = $count('SELECT count(*) FROM invoice WHERE cashier_id = ?', [$user['id']]);
    $cards['Mine still owed'] = money($count('SELECT coalesce(sum(t.due), 0) FROM invoice i
        JOIN invoice_total t USING (invoice_id) WHERE i.cashier_id = ?', [$user['id']]));
}
$cards['Prescriptions to bill'] = $count('SELECT count(*) FROM prescription
    WHERE prescription_id NOT IN (SELECT prescription_id FROM invoice)');
$cards['Drugs to reorder'] = $count('SELECT count(*) FROM drug_stock WHERE in_stock <= reorder_level');

$stock = rows("SELECT drug_name || ' ' || strength AS label, in_stock AS value,
    in_stock || CASE WHEN in_stock <= reorder_level THEN ' (reorder)' ELSE '' END AS shown FROM drug_stock ORDER BY in_stock");
$expiring = rows("SELECT m.batch_no AS Batch, d.drug_name || ' ' || d.strength AS Drug, m.quantity AS Quantity, m.exp_date AS Expires
    FROM medicines m JOIN drug d USING (drug_id) WHERE m.quantity > 0 AND m.exp_date <= ? ORDER BY m.exp_date",
    [date('Y-m-d', strtotime('+90 days'))]);

page_start('Dashboard');
?>
<div class="cards">
<?php foreach ($cards as $label => $value): ?>
  <div class="card"><b><?= e($value) ?></b><span><?= e($label) ?></span></div>
<?php endforeach ?>
</div>
<section class="card">
  <h2>Units that can be sold, lowest first</h2>
  <?php bars($stock) ?>
</section>
<section class="card">
  <h2>Expired or expiring within 90 days</h2>
  <?php table($expiring, 'No batches expire in the next 90 days.') ?>
</section>
<?php if ($boss): ?>
<section class="card">
  <h2>Amount billed by cashier</h2>
  <?php bars(array_map(fn($r) => $r + ['shown' => money($r['value'])], rows("SELECT s.f_name || ' ' || s.l_name AS label, sum(t.total) AS value
      FROM invoice i JOIN invoice_total t USING (invoice_id) JOIN staff s ON s.staff_id = i.cashier_id
      GROUP BY s.staff_id ORDER BY value DESC"))) ?>
</section>
<?php endif ?>
<?php page_end();
