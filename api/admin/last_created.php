<?php
require_once __DIR__ . "/../init.php";
require_role("admin");

require_once __DIR__ . "/../db.php";

// Devuelve todas las credenciales conocidas (última por usuario).
$res = $conn->query("
  SELECT
    u.id AS user_id,
    u.role,
    u.full_name,
    u.username,
    ca.name AS career_name,
    c.password_plain,
    c.created_at
  FROM notas_users u
  LEFT JOIN careers ca ON ca.id=u.career_id
  LEFT JOIN (
    SELECT c1.user_id, c1.password_plain, c1.created_at
    FROM notas_credentials c1
    INNER JOIN (
      SELECT user_id, MAX(id) AS max_id
      FROM notas_credentials
      GROUP BY user_id
    ) x ON x.user_id=c1.user_id AND x.max_id=c1.id
  ) c ON c.user_id=u.id
  WHERE u.deleted_at IS NULL
  ORDER BY u.role, u.full_name
");
if (!$res) json_err("Error BD", 500);

$items = [];
while ($row = $res->fetch_assoc()) {
  $items[] = [
    "id" => (int)$row["user_id"],
    "role" => $row["role"],
    "full_name" => $row["full_name"],
    "username" => $row["username"],
    "career" => $row["career_name"] ?? null,
    "password_plain" => $row["password_plain"] ?? "No disponible",
    "created_at" => $row["created_at"] ?? null,
  ];
}

json_ok(["credentials" => $items]);
