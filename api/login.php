<?php
require_once __DIR__ . "/init.php";

$data = read_json_body();
$role = $data["role"] ?? "";

if ($role === "admin") {
  $user = trim((string)($data["user"] ?? ""));
  $email = trim((string)($data["email"] ?? ""));
  $pass = (string)($data["pass"] ?? "");

  if ($user === "Harry" && $email === "tankmanex3@gmail.com" && $pass === "Bany4guilar48") {
    $_SESSION["auth"] = [
      "role" => "admin",
      "display" => "Harry (Admin)",
      "user_id" => null,
    ];
    json_ok();
  }
  json_err("Credenciales de admin incorrectas", 401);
}

if ($role !== "teacher" && $role !== "student") json_err("Rol inválido");

$user = trim((string)($data["user"] ?? ""));
$pass = (string)($data["pass"] ?? "");
if ($user === "" || $pass === "") json_err("Usuario y contraseña requeridos");

require_once __DIR__ . "/db.php";

$stmt = $conn->prepare("SELECT id, role, full_name, username, password_hash FROM notas_users WHERE username=? AND role=? AND deleted_at IS NULL LIMIT 1");
if (!$stmt) json_err("Error BD", 500);
$stmt->bind_param("ss", $user, $role);
$stmt->execute();
$res = $stmt->get_result();
$row = $res ? $res->fetch_assoc() : null;
$stmt->close();

if (!$row) json_err("Credenciales incorrectas", 401);
if (!password_verify($pass, $row["password_hash"])) json_err("Credenciales incorrectas", 401);

$_SESSION["auth"] = [
  "role" => $row["role"],
  "display" => $row["full_name"],
  "user_id" => (int)$row["id"],
];
json_ok();
