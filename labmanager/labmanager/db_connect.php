<?php
$cn = new mysqli('localhost', 'root', '', 'lims_db');
if ($cn->connect_error) {
    die('Eroare conexiune: ' . $cn->connect_error);
}
$cn->set_charset('utf8mb4');
?>
