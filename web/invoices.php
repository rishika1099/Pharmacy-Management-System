<?php
require __DIR__ . '/../app/lib.php';
$user = require_role('admin', 'manager', 'cashier');
$cashier = $user['role'] === 'cashier';

$pick = fn(string $name) => is_string($_GET[$name] ?? null) ? $_GET[$name] : '';
[$from, $to, $status] = [$pick('from'), $pick('to'), $pick('status')];
$who = $cashier ? (string) $user['id'] : $pick('cashier');
$where = ['1 = 1'];
$args = [];
foreach (['i.cashier_id = ?' => $who, 'i.issued_on >= ?' => $from, 'i.issued_on <= ?' => $to, 't.status = ?' => $status] as $clause => $value) {
    if ($value !== '') {
        $where[] = $clause;
        $args[] = $value;
    }
}
$list = rows("SELECT i.invoice_id, i.issued_on, t.*, c.f_name || ' ' || c.l_name AS customer, s.f_name || ' ' || s.l_name AS served_by
    FROM invoice i JOIN invoice_total t USING (invoice_id) JOIN prescription p USING (prescription_id)
    JOIN customer c USING (customer_id) JOIN staff s ON s.staff_id = i.cashier_id
    WHERE " . implode(' AND ', $where) . ' ORDER BY i.invoice_id DESC', $args);
// Former cashiers stay in the list, because their invoices do.
$cashiers = rows("SELECT s.staff_id AS id, s.f_name || ' ' || s.l_name AS label FROM staff s JOIN cashier c ON c.cashier_id = s.staff_id ORDER BY label");

page_start($cashier ? 'My invoices' : 'Invoices');
?>
<form class="search">
<?php if (!$cashier): ?><label>Cashier<select name="cashier"><option value="">Everyone</option>
  <?php foreach ($cashiers as $c): ?><option value="<?= e($c['id']) ?>"<?= (string) $c['id'] === $who ? ' selected' : '' ?>><?= e($c['label']) ?></option><?php endforeach ?></select></label><?php endif ?>
  <label>From<input type="date" name="from" value="<?= e($from) ?>"></label>
  <label>To<input type="date" name="to" value="<?= e($to) ?>"></label>
  <label>Status<select name="status"><option value="">Any</option><?php foreach (['Unpaid', 'Part paid', 'Paid'] as $s): ?><option<?= $s === $status ? ' selected' : '' ?>><?= $s ?></option><?php endforeach ?></select></label>
  <button>Show</button><button type="button" class="second" onclick="print()">Print</button>
</form>
<?php if (!$list): ?><p class="empty">No invoices match.</p><?php else: ?>
<div class="scroll"><table>
<thead><tr><th>Invoice</th><th>Date</th><th>Customer</th><th>Served by</th><th>Total</th><th>Paid</th><th>Due</th><th>Status</th></tr></thead><tbody>
<?php foreach ($list as $i): ?>
<tr><td><a href="invoice.php?id=<?= e($i['invoice_id']) ?>">Open <?= e($i['invoice_id']) ?></a></td><td><?= e($i['issued_on']) ?></td><td><?= e($i['customer']) ?></td>
<td><?= e($i['served_by']) ?></td><td><?= money($i['total']) ?></td><td><?= money($i['paid']) ?></td><td><?= money($i['due']) ?></td><td><?= tag($i['status']) ?></td></tr>
<?php endforeach ?>
</tbody><tfoot><tr><th colspan="4">Total</th><?php foreach (['total', 'paid', 'due'] as $c): ?><th><?= money(array_sum(array_column($list, $c))) ?></th><?php endforeach ?><th></th></tr></tfoot>
</table></div>
<?php endif ?>
<?php page_end();
