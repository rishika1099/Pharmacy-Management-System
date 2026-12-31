<?php
// See the design and the live contents of every table.
require __DIR__ . '/../app/lib.php';
require_role('admin');

$diagrams = ['people' => 'People', 'stock-and-sales' => 'Stock and sales'];
if (isset($diagrams[$_GET['diagram'] ?? ''])) {
    header('Content-Type: image/svg+xml');
    readfile(ROOT . "/images/er-{$_GET['diagram']}.svg");
    exit;
}
$tables = ['staff', 'admin', 'manager', 'handles', 'pharmacist', 'cashier', 'customer', 'company', 'supplier', 'drug', 'medicines',
    'stock_change', 'prescription', 'prescription_item', 'invoice', 'invoice_item', 'payment', 'drug_stock', 'invoice_total'];
$name = in_array($_GET['table'] ?? '', $tables, true) ? $_GET['table'] : 'staff';
$data = rows("SELECT * FROM $name");
foreach ($data as &$line) {
    if (isset($line['password'])) {
        $line['password'] = '(hidden)';
    }
}
unset($line);

page_start('Database');
?>
<div class="tabs">
<?php foreach ($tables as $t): ?>
  <a href="?table=<?= $t ?>"<?= $t === $name ? ' aria-current="true"' : '' ?>><?= $t ?> <small><?= row("SELECT count(*) AS n FROM $t")['n'] ?></small></a>
<?php endforeach ?>
</div>
<h2><?= e($name) ?></h2>
<?php table($data, 'This table is empty.') ?>
<?php foreach ($diagrams as $file => $label): ?>
<h2>ER diagram: <?= $label ?></h2>
<a href="?diagram=<?= $file ?>"><img class="diagram" src="?diagram=<?= $file ?>" alt="ER diagram: <?= $label ?>"></a>
<?php endforeach ?>
<?php page_end();
