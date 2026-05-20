<?php
require_once __DIR__ . "/../init.php";
require_role("admin");
require_once __DIR__ . "/../db.php";

$res = $conn->query("SELECT id, role, full_name, username FROM notas_users WHERE deleted_at IS NULL ORDER BY role, full_name");
if (!$res) json_err("Error BD", 500);

$users = [];
while ($row = $res->fetch_assoc()) {
  $users[] = [
    "id" => (int)$row["id"],
    "role" => $row["role"],
    "full_name" => $row["full_name"],
    "username" => $row["username"],
  ];
}
json_ok(["users" => $users]);
