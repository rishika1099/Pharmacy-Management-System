<?php
// The lists that stock and prescriptions choose from: drugs, companies and suppliers.
require __DIR__ . '/../app/lib.php';
require_role('pharmacist');

on_post(function () {
    switch ($_POST['action'] ?? '') {
        case 'drug':
            $drug = [text('drug_name', 'Drug name', 60), text('strength', 'Strength', 20), text('form', 'Form', 20)];
            if (row('SELECT 1 FROM drug WHERE lower(drug_name) = lower(?) AND lower(strength) = lower(?) AND lower(form) = lower(?)', $drug)) {
                throw new RuleError('That drug is already listed.');
            }
            run('INSERT INTO drug VALUES (?, ?, ?, ?, ?)', [next_id('drug', 'drug_id'), ...$drug, whole('reorder_level', 'Reorder level', 0)]);
            return implode(' ', $drug) . ' was added.';
        case 'company':
        case 'supplier':
            $table = $_POST['action'];
            $name = text('name', 'Name', 60);
            if (row("SELECT 1 FROM $table WHERE lower({$table}_name) = lower(?)", [$name])) {
                throw new RuleError("That $table is already listed.");
            }
            $rest = $table === 'company' ? [day('reg_date', 'Registration date')] : [phone(), text('email', 'Email', 100, false)];
            run("INSERT INTO $table VALUES (?, ?, " . implode(', ', array_fill(0, count($rest), '?')) . ')',
                [next_id($table, "{$table}_id"), $name, ...$rest]);
            return "$name was added.";
        case 'level':
            run('UPDATE drug SET reorder_level = ? WHERE drug_id = ?',
                [whole('reorder_level', 'Reorder level', 0), chosen('drug_id', 'drug', 'drug', 'drug_id')]);
            return 'The reorder level was updated.';
    }
    throw new RuleError('Unknown action.');
});

page_start('Drugs and suppliers');
?>
<div class="scroll"><table>
<thead><tr><th>Drug</th><th>Strength</th><th>Form</th><th>In stock</th><th>Reorder at</th></tr></thead><tbody>
<?php foreach (rows('SELECT * FROM drug_stock ORDER BY drug_name, strength') as $d): ?>
<tr><td><?= e($d['drug_name']) ?></td><td><?= e($d['strength']) ?></td><td><?= e($d['form']) ?></td>
<td><?= e($d['in_stock']) ?> <?= $d['in_stock'] <= $d['reorder_level'] ? tag('Reorder') : '' ?></td>
<td><form method="post" class="inline"><?= token_field() ?><input type="hidden" name="drug_id" value="<?= e($d['drug_id']) ?>">
<input type="number" name="reorder_level" min="0" value="<?= e($d['reorder_level']) ?>" required aria-label="Reorder level for <?= e($d['drug_name']) ?>">
<button name="action" value="level">Save</button></form></td></tr>
<?php endforeach ?>
</tbody></table></div>
<form method="post" class="card grid"><h2>Add a drug</h2>
  <?= token_field() . field('drug_name', 'Drug name') . field('strength', 'Strength, such as 500 mg')
    . field('form', 'Form, such as Tablet') . field('reorder_level', 'Reorder when stock falls to', 'number', 'min="0" required') ?>
  <button name="action" value="drug">Add drug</button></form>
<form method="post" class="card grid"><h2>Add a company</h2>
  <?= token_field() . field('name', 'Company name') . field('reg_date', 'Registration date', 'date') ?>
  <button name="action" value="company">Add company</button></form>
<form method="post" class="card grid"><h2>Add a supplier</h2>
  <?= token_field() . field('name', 'Supplier name') . field('phone', 'Phone', 'tel', '') . field('email', 'Email', 'email', '') ?>
  <button name="action" value="supplier">Add supplier</button></form>
<section class="card"><h2>Companies</h2><?php table(rows('SELECT company_name AS Company, reg_date AS Registered FROM company ORDER BY 1')) ?></section>
<section class="card"><h2>Suppliers</h2><?php table(rows('SELECT supplier_name AS Supplier, phone AS Phone, email AS Email FROM supplier ORDER BY 1')) ?></section>
<?php page_end();
