<?php
require_once __DIR__ . "/../init.php";
require_role("admin");

require_once __DIR__ . "/../db.php";
$conn->query("DELETE FROM notas_credentials");
$_SESSION["created_credentials"] = [];
json_ok();
