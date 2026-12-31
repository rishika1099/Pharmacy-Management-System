<?php
// Page frame shared by every page, drawn as a Windows XP style desktop.

function menu(string $role): array
{
    return ['dashboard.php' => 'Dashboard'] + match ($role) {
        'admin' => ['staff.php?role=manager' => 'Managers', 'staff.php?role=pharmacist' => 'Pharmacists',
                    'staff.php?role=cashier' => 'Cashiers', 'stock.php' => 'Stock', 'invoices.php' => 'Invoices',
                    'database.php' => 'Database'],
        'manager' => ['staff.php?role=pharmacist' => 'Pharmacists', 'staff.php?role=cashier' => 'Cashiers',
                      'stock.php' => 'Stock', 'invoices.php' => 'Invoices'],
        'pharmacist' => ['prescriptions.php' => 'Prescriptions', 'stock.php' => 'Stock', 'catalogue.php' => 'Drugs and suppliers'],
        'cashier' => ['prescriptions.php' => 'Prescriptions', 'invoices.php' => 'My invoices', 'stock.php' => 'Stock'],
    };
}

function head(string $title): void
{
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | Pharmacy Management System</title>
<link rel="icon" href="favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="style.css">
</head>
<?php
}

function title_bar(string $title): string
{
    return '<div class="titlebar"><img src="favicon.svg" alt="" width="20" height="20"><span>' . e($title)
        . '</span><span class="controls" aria-hidden="true"><i>_</i><i>&#9633;</i><i class="x">&times;</i></span></div>';
}

function page_start(string $title): void
{
    $user = user();
    $here = basename($_SERVER['SCRIPT_NAME']);
    if ($here === 'staff.php') {
        $here .= '?role=' . $_GET['role'];
    }
    head($title);
    ?>
<body>
<div class="window">
<?= title_bar("$title - Pharmacy Management System") ?>
<div class="frame">
<nav aria-label="Main">
  <h2>Pharmacy Tasks</h2>
  <div>
<?php foreach (menu($user['role']) as $link => $label): ?>
  <a href="<?= e($link) ?>"<?= $link === $here ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
<?php endforeach ?>
  </div>
</nav>
<main>
<h1><?= e($title) ?></h1>
<?php
    if ($flash = $_SESSION['flash'] ?? null) {
        unset($_SESSION['flash']);
        echo '<p class="flash ' . $flash[0] . '" role="status">' . e($flash[1]) . '</p>';
    }
}

function page_end(): void
{
    $user = user();
    ?>
</main>
</div>
</div>
<footer class="taskbar">
  <details class="start">
    <summary>start</summary>
    <div class="startmenu">
      <strong><?= e($user['f_name'] . ' ' . $user['l_name']) ?><small><?= ucfirst($user['role']) ?></small></strong>
      <?php foreach (menu($user['role']) as $link => $label): ?><a href="<?= e($link) ?>"><?= e($label) ?></a><?php endforeach ?>
      <a href="account.php">My login</a>
      <form method="post" action="logout.php"><?= token_field() ?><button>Log out</button></form>
    </div>
  </details>
  <span class="task">Pharmacy Management System</span>
  <span class="tray"><?= e($user['f_name']) ?> (<?= e($user['role']) ?>) <time><?= date('j M Y') ?></time></span>
</footer>
</body>
</html>
<?php
}

/** A labelled input. */
function field(string $name, string $label, string $type = 'text', string $extra = 'required'): string
{
    return '<label>' . e($label) . "<input type=\"$type\" name=\"$name\" $extra></label>";
}

/** A labelled dropdown built from rows with id and label columns. */
function choice(string $name, string $label, array $rows, string $blank = 'Choose', string $extra = 'required'): string
{
    $html = '<label>' . e($label) . "<select name=\"$name\" $extra><option value=\"\">" . e($blank) . '</option>';
    foreach ($rows as $row) {
        $html .= '<option value="' . e($row['id']) . '">' . e($row['label']) . '</option>';
    }
    return $html . '</select></label>';
}

/** A table from query rows. Column names are the headings and cells are escaped. */
function table(array $rows, string $empty = 'Nothing to show yet.'): void
{
    if (!$rows) {
        echo '<p class="empty">' . e($empty) . '</p>';
        return;
    }
    echo '<div class="scroll"><table><thead><tr>';
    foreach (array_keys($rows[0]) as $name) {
        echo '<th>' . e($name) . '</th>';
    }
    echo '</tr></thead><tbody>';
    foreach ($rows as $row) {
        echo '<tr>';
        foreach ($row as $cell) {
            echo '<td>' . e($cell) . '</td>';
        }
        echo '</tr>';
    }
    echo '</tbody></table></div>';
}

function tag(string $text): string
{
    $kind = match ($text) {
        'Paid', 'Available' => 'good',
        'Unpaid', 'Expired' => 'bad',
        default => 'warn',
    };
    return "<span class=\"tag $kind\">" . e($text) . '</span>';
}

/** Horizontal bars from rows with label, value and shown columns. */
function bars(array $rows): void
{
    if (!$rows) {
        echo '<p class="empty">Nothing to show yet.</p>';
        return;
    }
    $max = max(1, ...array_map(fn($r) => (float) $r['value'], $rows));
    echo '<div class="bars">';
    foreach ($rows as $row) {
        $width = round(100 * $row['value'] / $max, 1);
        echo '<span>' . e($row['label']) . "</span><span class=\"track\"><i style=\"width:$width%\"></i></span><b>"
            . e($row['shown']) . '</b>';
    }
    echo '</div>';
}
