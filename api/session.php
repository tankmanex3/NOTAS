<?php
require_once __DIR__ . "/init.php";

$auth = $_SESSION["auth"] ?? null;
if (!is_array($auth)) {
  json_ok(["session" => ["logged_in" => false]]);
}
json_ok([
  "session" => [
    "logged_in" => true,
    "role" => $auth["role"],
    "display" => $auth["display"],
    "user_id" => $auth["user_id"] ?? null,
  ]
]);

