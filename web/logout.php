<?php
require __DIR__ . '/../app/lib.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_token();
    // A demo visitor keeps their copy, so they can log in as someone else and carry on.
    $_SESSION = array_intersect_key($_SESSION, ['demo' => true]);
    session_regenerate_id(true);
}
go('index.php');
