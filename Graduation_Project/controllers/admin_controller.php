<?php
require_once "../config/db.php";

$sql = "SELECT id, name, department, company, role FROM users";
$result = $conn->query($sql);
$users = $result->fetch_all(MYSQLI_ASSOC);
?>
