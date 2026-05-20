<?php
require_once __DIR__ . "/../init.php";
require_role("admin");
require_once __DIR__ . "/../db.php";

$res = $conn->query("SELECT code, name FROM careers ORDER BY name");
if (!$res) json_err("Error BD", 500);

$careers = [];
while ($row = $res->fetch_assoc()) {
  $careers[] = ["code" => $row["code"], "name" => $row["name"]];
}
json_ok(["careers" => $careers]);

