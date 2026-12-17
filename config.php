<?php

require_once __DIR__ . "/helpers/response.php";

mysqli_report(MYSQLI_REPORT_OFF);

$host = "localhost";
$user = "root";
$pass = "";
$db = "pdcs_2511530021";

$koneksi = @mysqli_connect($host, $user, $pass, $db);

if(!$koneksi) {
    sendResponse(
        false,
        "koneksi database gagal" . mysqli_connect_error(),
        null,
        500
    );
}