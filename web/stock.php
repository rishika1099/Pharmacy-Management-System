<?php
require __DIR__ . '/../app/lib.php';
$user = require_role();
$edits = $user['role'] === 'pharmacist';

on_post(function () use ($user, $edits) {
    if (!$edits) {
        throw new RuleError('Only a pharmacist can change stock.');
    }
    [$made, $supplied, $expires] = [day('man_date', 'Manufacturing date'), day('date_supplied', 'Date supplied'), day('exp_date', 'Expiry date')];
    if ($made > $supplied || $expires <= $supplied) {
        throw new RuleError('Dates must run in order: manufactured, supplied, expires.');
    }
    $batch = next_id('medicines', 'batch_no');
    run('INSERT INTO medicines (batch_no, drug_id, company_id, supplier_id, phar_id, quantity, cost_per_unit, status,
        date_supplied, man_date, exp_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [$batch, chosen('drug_id', 'drug', 'drug', 'drug_id'), chosen('company_id', 'company', 'company', 'company_id'),
         chosen('supplier_id', 'supplier', 'supplier', 'supplier_id'), $user['id'], whole('quantity', 'Quantity'),
         price('cost', 'Cost per unit') / 100, 'Available', $supplied, $made, $expires]);
    return "Batch $batch was added.";
});

$search = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$all = isset($_GET['all']);
$drugs = rows("SELECT * FROM drug_stock WHERE instr(lower(drug_name), lower(?)) > 0 OR ? = '' ORDER BY drug_name, strength, form", [$search, $search]);
$batches = [];
foreach (rows("SELECT m.*, c.company_name, p.supplier_name, s.f_name || ' ' || s.l_name AS managed_by
    FROM medicines m JOIN company c USING (company_id) JOIN supplier p USING (supplier_id) JOIN staff s ON s.staff_id = m.phar_id"
    . ($all ? '' : ' WHERE m.quantity > 0') . ' ORDER BY m.exp_date, m.batch_no') as $batch) {
    $batches[$batch['drug_id']][] = $batch;
}

page_start('Stock');
?>
<form class="search"><label>Is a drug in stock?<input type="search" name="q" value="<?= e($search) ?>" placeholder="Drug name"></label>
<label class="check"><input type="checkbox" name="all" value="1"<?= $all ? ' checked' : '' ?>> Include sold out</label><button>Search</button></form>
<?php if (!$drugs): ?><p class="empty">No drug matches that name.</p><?php else: ?>
<div class="scroll"><table>
<thead><tr><th>Batch</th><th>Quantity</th><th>Cost per unit</th><th>Status</th><th>Expires</th>
<th>Company</th><th>Supplier</th><th>Managed by</th></tr></thead>
<?php foreach ($drugs as $d): $list = $batches[$d['drug_id']] ?? []; ?>
<tbody>
<tr class="group"><th colspan="8" scope="rowgroup"><?= e("{$d['drug_name']} {$d['strength']} {$d['form']}") ?>:
  <?= e($d['in_stock']) ?> can be sold <small>(<?= count($list) ?> <?= count($list) === 1 ? 'batch' : 'batches' ?>)</small>
  <?= $d['in_stock'] <= $d['reorder_level'] ? tag('Reorder') : '' ?></th></tr>
<?php foreach ($list as $m): ?>
<tr>
  <td><?php if ($user['role'] === 'cashier'): echo e($m['batch_no']); else: ?><a href="batch.php?no=<?= e($m['batch_no']) ?>">Open <?= e($m['batch_no']) ?></a><?php endif ?></td>
  <td><?= e($m['quantity']) ?></td><td><?= money($m['cost_per_unit']) ?></td>
  <td><?= tag(match (true) { $m['quantity'] == 0 => 'Sold out', $m['exp_date'] <= date('Y-m-d') => 'Expired', default => $m['status'] }) ?></td>
  <td><?= e($m['exp_date']) ?></td><td><?= e($m['company_name']) ?></td><td><?= e($m['supplier_name']) ?></td><td><?= e($m['managed_by']) ?></td>
</tr>
<?php endforeach ?>
</tbody>
<?php endforeach ?>
</table></div>
<?php endif ?>
<?php if ($edits): ?>
<form method="post" class="card grid">
  <h2>Add a batch</h2>
  <?= token_field()
    . choice('drug_id', 'Drug', rows("SELECT drug_id AS id, drug_name || ' ' || strength || ' ' || form AS label FROM drug ORDER BY label"))
    . choice('company_id', 'Made by', rows('SELECT company_id AS id, company_name AS label FROM company ORDER BY label'))
    . choice('supplier_id', 'Supplied by', rows('SELECT supplier_id AS id, supplier_name AS label FROM supplier ORDER BY label'))
    . field('quantity', 'Quantity', 'number', 'min="1" required') . field('cost', 'Cost per unit (₹)', 'number', 'min="0.01" step="0.01" required')
    . field('man_date', 'Manufactured', 'date') . field('date_supplied', 'Supplied', 'date') . field('exp_date', 'Expires', 'date') ?>
  <button>Add batch</button>
  <p class="hint">Not in a list? Add it under <a href="catalogue.php">Drugs and suppliers</a>.</p>
</form>
<?php endif ?>
<?php page_end();
