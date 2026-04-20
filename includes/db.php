<?php
$host = 'localhost';
$user = 'iwa_2022';
$password = 'foi2022';
$database = 'iwa_2022_vz_projekt';

$mysqli = new mysqli($host, $user, $password, $database);
$mysqli->set_charset("utf8");

if ($mysqli->connect_errno) {
    die("Greška pri spajanju na bazu podataka: " . $mysqli->connect_error);
}