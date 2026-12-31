<?php
// Database, sessions and form handling. This folder is outside the web root.
declare(strict_types=1);

const ROOT = __DIR__ . '/..';
const ROLES = ['admin', 'manager', 'pharmacist', 'cashier'];
const MAX_DEMOS = 500;

// Set DEMO=1 on a public site: each visitor gets their own copy of the sample data.
define('DEMO', getenv('DEMO') === '1');

/** A broken business rule. The message is shown to the user. */
class RuleError extends Exception {}

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

/** Where this visitor's database is. Demo copies are temporary, and the least recently used are deleted. */
function db_file(): string
{
    if (!DEMO) {
        return ROOT . '/pharmacy.sqlite';
    }
    $folder = sys_get_temp_dir() . '/pharmacy-demo';
    if (!is_dir($folder)) {
        @mkdir($folder, 0700);
    }
    $file = $folder . '/' . ($_SESSION['demo'] ??= bin2hex(random_bytes(16))) . '.sqlite';
    $new = !file_exists($file);
    touch($file);
    if ($new) {
        $used = [];
        foreach (glob($folder . '/*.sqlite') as $copy) {
            $used[$copy] = (int) @filemtime($copy);
        }
        arsort($used);
        foreach (array_slice(array_keys($used), MAX_DEMOS) as $old) {
            @unlink($old);
        }
    }
    return $file;
}

/** Opens the database, building it from schema.sql and data.sql the first time. */
function db(): PDO
{
    static $db = null;
    if ($db) {
        return $db;
    }
    $db = new PDO('sqlite:' . db_file(), null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $db->exec('PRAGMA foreign_keys = ON');
    $empty = fn() => !$db->query("SELECT 1 FROM sqlite_master WHERE name = 'staff'")->fetchColumn();
    if ($empty()) {
        $db->exec('BEGIN IMMEDIATE');
        // Checked again with the lock held, in case another visitor just built it.
        if ($empty()) {
            $db->exec(file_get_contents(ROOT . '/schema.sql') . file_get_contents(ROOT . '/data.sql'));
        }
        $db->exec('COMMIT');
    }
    return $db;
}

function run(string $sql, array $args = []): PDOStatement
{
    $statement = db()->prepare($sql);
    foreach (array_values($args) as $i => $value) {
        // Without the type, SQLite can treat 4 and '4' as different values.
        $statement->bindValue($i + 1, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    $statement->execute();
    return $statement;
}

function rows(string $sql, array $args = []): array
{
    return run($sql, $args)->fetchAll();
}

function row(string $sql, array $args = []): ?array
{
    return run($sql, $args)->fetch() ?: null;
}

/** Next free number. Called inside a transaction, so two people cannot get the same one. */
function next_id(string $table, string $key): int
{
    return (int) run("SELECT coalesce(max($key), 0) + 1 FROM $table")->fetchColumn();
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES);
}

function money(mixed $amount): string
{
    return '₹' . number_format((float) $amount, 2);
}

/** Whole number from the address bar, or null. */
function get_id(string $name): ?int
{
    return filter_var($_GET[$name] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
}

function go(string $url): never
{
    header("Location: $url");
    exit;
}

// Who is signed in

/** Table and id column for a role. Only names from ROLES reach the SQL text. */
function staff_table(string $role): array
{
    if (!in_array($role, ROLES, true)) {
        throw new RuleError('Unknown position.');
    }
    return [$role, $role . '_id'];
}

/** Signed-in person, checked on every request so someone who has left is locked out at once. */
function user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = null;
        if ($login = $_SESSION['login'] ?? null) {
            [$table, $key] = staff_table($login['role']);
            $found = row("SELECT s.staff_id AS id, s.f_name, s.l_name, s.username FROM staff s JOIN $table t ON t.$key = s.staff_id
                WHERE s.staff_id = ? AND s.password = ? AND s.left_on IS NULL", [$login['id'], $login['password']]);
            $user = $found ? $found + ['role' => $login['role']] : null;
        }
    }
    return $user;
}

/** Current staff of one type, for lists and dropdowns. */
function current_staff(string $role): array
{
    [$table, $key] = staff_table($role);
    return rows("SELECT s.staff_id AS id, s.f_name || ' ' || s.l_name AS label FROM staff s
        JOIN $table t ON t.$key = s.staff_id WHERE s.left_on IS NULL ORDER BY label");
}

function require_role(string ...$roles): array
{
    $user = user();
    if (!$user) {
        go('index.php');
    }
    if ($roles && !in_array($user['role'], $roles, true)) {
        http_response_code(403);
        exit('You do not have access to this page.');
    }
    return $user;
}

// Forms

function token(): string
{
    return $_SESSION['token'] ??= bin2hex(random_bytes(16));
}

function token_field(): string
{
    return '<input type="hidden" name="token" value="' . token() . '">';
}

function check_token(): void
{
    if (!is_string($_POST['token'] ?? null) || !hash_equals(token(), $_POST['token'])) {
        http_response_code(400);
        exit('This form has expired. Go back, reload the page and try again.');
    }
}

/** Runs a form's changes as one transaction, then returns to the page with a message. */
function on_post(callable $action): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return;
    }
    check_token();
    db()->exec('BEGIN IMMEDIATE');
    try {
        $message = $action();
        db()->exec('COMMIT');
        $_SESSION['flash'] = ['good', $message];
    } catch (RuleError $error) {
        db()->exec('ROLLBACK');
        $_SESSION['flash'] = ['bad', $error->getMessage()];
    } catch (Throwable $error) {
        db()->exec('ROLLBACK');
        throw $error;
    }
    go($_SERVER['REQUEST_URI']);
}

function text(string $name, string $label, int $limit, bool $required = true): string
{
    $value = $_POST[$name] ?? '';
    $value = is_string($value) ? trim($value) : '';
    if ($required && $value === '') {
        throw new RuleError("$label is required.");
    }
    if (preg_match_all('/./us', $value) > $limit) {
        throw new RuleError("$label must be $limit characters or fewer.");
    }
    return $value;
}

function whole(string $name, string $label, int $min = 1): int
{
    $value = filter_var($_POST[$name] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => 999999999]]);
    if ($value === false) {
        throw new RuleError("$label must be a whole number of at least $min.");
    }
    return $value;
}

function day(string $name, string $label): string
{
    $value = text($name, $label, 10);
    $date = DateTime::createFromFormat('!Y-m-d', $value);
    if (!$date || $date->format('Y-m-d') !== $value) {
        throw new RuleError("$label must be a valid date.");
    }
    return $value;
}

/** An amount in whole paise, so sums stay exact. */
function paise(mixed $amount): int
{
    return (int) round((float) $amount * 100);
}

/** Username that nobody else uses. */
function free_username(int $id = 0): string
{
    $username = text('username', 'Username', 20);
    if (row('SELECT 1 FROM staff WHERE lower(username) = lower(?) AND staff_id <> ?', [$username, $id])) {
        throw new RuleError('That username is already taken.');
    }
    return $username;
}

/** An amount of money typed into a form, in paise. */
function price(string $name, string $label): int
{
    $value = text($name, $label, 10);
    if (!preg_match('/^\d{1,7}(\.\d{1,2})?$/', $value) || paise($value) < 1) {
        throw new RuleError("$label must be more than 0, with two decimals at most.");
    }
    return paise($value);
}

/** An optional phone number. */
function phone(): string
{
    $value = text('phone', 'Phone', 15, false);
    if ($value !== '' && !preg_match('/^\+?\d{7,14}$/', $value)) {
        throw new RuleError('Phone must be 7 to 14 digits.');
    }
    return $value;
}

/** An id chosen in a form, checked to exist. */
function chosen(string $name, string $label, string $table, string $key): int
{
    $id = filter_var($_POST[$name] ?? null, FILTER_VALIDATE_INT);
    if (!$id || !row("SELECT 1 FROM $table WHERE $key = ?", [$id])) {
        throw new RuleError("Choose a $label.");
    }
    return $id;
}

/** Hash of the typed password, or '' if it was left blank. */
function new_password(bool $required = true): string
{
    $password = text('password', 'Password', 70, $required);
    if ($password !== '' && strlen($password) < 8) {
        throw new RuleError('Password must be at least 8 characters.');
    }
    return $password === '' ? '' : password_hash($password, PASSWORD_BCRYPT);
}

require __DIR__ . '/layout.php';
