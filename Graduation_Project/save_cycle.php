<?php
session_start();
$conn = new mysqli("sql204.infinityfree.com", "if0_40327771", "kreisler1130", "if0_40327771_cadets");
$conn->set_charset("utf8");

$date = $_GET['date'];
$company = $_GET['company'];
$role = $_GET['role'];
$id = $_GET['id'];

$column = ($role=="officer") ? "officer_id" : "nco_id";

$conn->query("
INSERT INTO duty_cycle (duty_date, company, officer_id, nco_id)
VALUES ('$date', '$company', '', '')
ON DUPLICATE KEY UPDATE $column='$id'
");

header("Location: cycle.php?date=$date&company=$company");
exit;
?>
