<?php
session_start();
require_once __DIR__ . "/core.php";

$config = get_config();
$site_status = $config["site"]["site_status"];
$mode = $config["site"]["mode"];

if ($mode == "product") {
    ini_set('display_errors', 0);
    ini_set('display_startup_errors', 0);
    error_reporting(E_ERROR | E_PARSE);
} else {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
}

if ($site_status == "construction" || $site_status == "maintance") {
    redirect(__FILE__, "err/503.php");
    // header("HTTP/1.1 503 Service Unavailable");
    // header("Retry-After: 3600");
    // header("Location: http://localhost/err/503.php", true, 301);
    exit();
}

?>