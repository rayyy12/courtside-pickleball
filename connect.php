<?php
session_start();

$servername = "DESKTOP-I9LLCAD\\SQLEXPRESS";
$connectionOptions = [
    "Database" => "PICKLEBALL_DB",
    "UID" => "",
    "PWD" => "",
    "TrustServerCertificate" => true,
    "ReturnDatesAsStrings" => true
];
$conn = sqlsrv_connect($servername, $connectionOptions);

if ($conn === false) {
    die(print_r(sqlsrv_errors(), true));
}
?>
