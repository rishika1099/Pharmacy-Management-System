<?php
require __DIR__ . '/../app/lib.php';
$user = require_role('pharmacist', 'cashier');

function verify_prescription(array $user): string
{
    if (($_POST['customer_id'] ?? '') !== '') {
        $customer = chosen('customer_id', 'customer', 'customer', 'customer_id');
    } else {
        $customer = next_id('customer', 'customer_id');
        run('INSERT INTO customer VALUES (?, ?, ?, ?)', [$customer, text('f_name', 'Customer first name', 40), text('l_name', 'Customer last name', 40), phone()]);
    }
    $id = max(1001, next_id('prescription', 'prescription_id'));
    run('INSERT INTO prescription VALUES (?, ?, ?, ?, ?)', [$id, $customer, $user['id'], text('doctor_name', 'Doctor', 60), date('Y-m-d')]);
    $lines = is_array($_POST['items'] ?? null) ? $_POST['items'] : [];
    $seen = [];
    foreach ($lines as $line) {
        if (!is_array($line) || ($line['drug_id'] ?? '') === '') {
            continue;
        }
        // Each line goes through the same checks as a normal form field.
        $_POST = ['drug_id' => $line['drug_id'], 'dose' => $line['dose'] ?? '', 'quantity' => $line['quantity'] ?? ''] + $_POST;
        $drug = chosen('drug_id', 'drug', 'drug', 'drug_id');
        if (isset($seen[$drug])) {
            throw new RuleError('List each drug once, with its full quantity.');
        }
        $seen[$drug] = true;
        run('INSERT INTO prescription_item VALUES (?, ?, ?, ?)', [$id, $drug, text('dose', 'Dose', 30), whole('quantity', 'Quantity')]);
    }
    if (!$seen) {
        throw new RuleError('Add at least one drug.');
    }
    return "Prescription $id was verified and saved.";
}

function bill_prescription(array $user): string
{
    $pres = chosen('pres_id', 'prescription', 'prescription', 'prescription_id');
    if (row('SELECT 1 FROM invoice WHERE prescription_id = ?', [$pres])) {
        throw new RuleError('That prescription is already billed.');
    }
    $today = date('Y-m-d');
    $invoice = next_id('invoice', 'invoice_id');
    run('INSERT INTO invoice VALUES (?, ?, ?, ?)', [$invoice, $pres, $user['id'], $today]);
    $items = rows("SELECT i.*, d.drug_name || ' ' || d.strength AS drug FROM prescription_item i JOIN drug d USING (drug_id) WHERE i.prescription_id = ?", [$pres]);
    foreach ($items as $item) {
        // Sell the batch that expires first, and move to the next one if it runs out.
        $batches = rows("SELECT batch_no, quantity, cost_per_unit FROM medicines WHERE drug_id = ? AND status = 'Available'
            AND exp_date > ? AND quantity > 0 ORDER BY exp_date, batch_no", [$item['drug_id'], $today]);
        $have = array_sum(array_column($batches, 'quantity'));
        $need = (int) $item['quantity'];
        if ($have < $need) {
            throw new RuleError("Not enough {$item['drug']}: $need needed, $have in stock. Nothing was billed.");
        }
        foreach ($batches as $batch) {
            $take = min($need, (int) $batch['quantity']);
            run('INSERT INTO invoice_item VALUES (?, ?, ?, ?)', [$invoice, $batch['batch_no'], $take, $batch['cost_per_unit']]);
            run('UPDATE medicines SET quantity = quantity - ? WHERE batch_no = ?', [$take, $batch['batch_no']]);
            if (!($need -= $take)) {
                break;
            }
        }
    }
    $total = run('SELECT total FROM invoice_total WHERE invoice_id = ?', [$invoice])->fetchColumn();
    return "Invoice $invoice was issued for " . money($total) . '. Open it under My invoices to collect payment.';
}

on_post(fn() => match ([$user['role'], $_POST['action'] ?? '']) {
    ['pharmacist', 'verify'] => verify_prescription($user),
    ['cashier', 'bill'] => bill_prescription($user),
    default => throw new RuleError('You cannot do that.'),
});

$id = get_id('id');
$list = rows("SELECT p.*, c.f_name || ' ' || c.l_name AS customer, s.f_name || ' ' || s.l_name AS verified_by, i.invoice_id
    FROM prescription p JOIN customer c USING (customer_id) JOIN staff s ON s.staff_id = p.phar_id
    LEFT JOIN invoice i USING (prescription_id)" . ($id ? ' WHERE p.prescription_id = ?' : '') . ' ORDER BY p.prescription_id DESC', $id ? [$id] : []);
$items = [];
foreach (rows("SELECT i.*, d.drug_name || ' ' || d.strength AS drug FROM prescription_item i JOIN drug d USING (drug_id) ORDER BY drug") as $item) {
    $items[$item['prescription_id']][] = "{$item['drug']}, {$item['dose']}, quantity {$item['quantity']}";
}

page_start('Prescriptions');
?>
<form class="search"><label>Find by ID<input type="number" name="id" min="1" value="<?= e($id) ?>"></label><button>Find</button></form>
<?php if (!$list): ?><p class="empty">No prescription has that ID.</p><?php else: ?>
<div class="scroll"><table>
<thead><tr><th>ID</th><th>Customer</th><th>Drugs</th><th>Doctor</th><th>Verified by</th><th>Billing</th></tr></thead><tbody>
<?php foreach ($list as $p): ?>
<tr>
  <td><?= e($p['prescription_id']) ?></td><td><?= e($p['customer']) ?></td>
  <td><?php foreach ($items[$p['prescription_id']] ?? [] as $line): ?><div><?= e($line) ?></div><?php endforeach ?></td>
  <td><?= e($p['doctor_name']) ?></td><td><?= e($p['verified_by']) ?><br><small><?= e($p['verified_on']) ?></small></td>
  <td><?php if ($p['invoice_id']): ?>Invoice <?= e($p['invoice_id']) ?>
  <?php elseif ($user['role'] === 'cashier'): ?><form method="post"><?= token_field() ?>
    <input type="hidden" name="pres_id" value="<?= e($p['prescription_id']) ?>"><button name="action" value="bill">Issue invoice</button></form>
  <?php else: echo tag('Not billed'); endif ?></td>
</tr>
<?php endforeach ?>
</tbody></table></div>
<?php endif ?>

<?php if ($user['role'] === 'pharmacist'):
    $drugs = rows("SELECT drug_id AS id, drug_name || ' ' || strength || ' ' || form AS label FROM drug ORDER BY label");
    $line = fn(int $n) => '<div class="line">' . choice("items[$n][drug_id]", 'Drug', $drugs, 'None', '')
        . field("items[$n][dose]", 'Dose, such as 1x2', 'text', 'maxlength="30"') . field("items[$n][quantity]", 'Quantity', 'number', 'min="1"') . '</div>'; ?>
<form method="post" class="card">
  <h2>Verify a new prescription</h2>
  <?= token_field() ?>
  <div class="grid">
    <?= choice('customer_id', 'Customer', rows("SELECT customer_id AS id, f_name || ' ' || l_name || coalesce(', ' || nullif(phone, ''), '') AS label FROM customer ORDER BY label"), 'New customer', '')
      . field('f_name', 'New customer: first name', 'text', 'maxlength="40"') . field('l_name', 'New customer: last name', 'text', 'maxlength="40"')
      . field('phone', 'New customer: phone', 'tel', '') . field('doctor_name', 'Doctor', 'text', 'required maxlength="60"') ?>
  </div>
  <fieldset id="lines"><legend>Drugs</legend><?= $line(0) . $line(1) . $line(2) ?></fieldset>
  <button type="button" class="second" id="more">Add another drug</button>
  <button name="action" value="verify">Save prescription</button>
</form>
<script>
document.getElementById('more').onclick = () => {
  const lines = document.getElementById('lines');
  const copy = lines.lastElementChild.cloneNode(true);
  const n = lines.querySelectorAll('.line').length;
  copy.querySelectorAll('input, select').forEach(input => { input.name = input.name.replace(/\d+/, n); input.value = ''; });
  lines.append(copy);
};
</script>
<?php endif ?>
<?php page_end();
