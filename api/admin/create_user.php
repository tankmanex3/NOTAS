<?php
require_once __DIR__ . "/../init.php";
require_role("admin");

$data = read_json_body();
$role = (string)($data["role"] ?? "");
if ($role !== "teacher" && $role !== "student") json_err("Rol inválido");

$fullName = normalize_whitespace((string)($data["full_name"] ?? ""));
if ($fullName === "") json_err("Nombre completo requerido");

require_once __DIR__ . "/../db.php";

$careerId = null;
if ($role === "student") {
  $careerCode = normalize_whitespace((string)($data["career_code"] ?? ""));
  if ($careerCode === "") json_err("Carrera requerida");
  $stmt = $conn->prepare("SELECT id FROM careers WHERE code=? LIMIT 1");
  if (!$stmt) json_err("Error BD", 500);
  $stmt->bind_param("s", $careerCode);
  $stmt->execute();
  $crow = $stmt->get_result()->fetch_assoc();
  $stmt->close();
  if (!$crow) json_err("Carrera inválida");
  $careerId = (int)$crow["id"];
}

$username = generate_username_from_fullname($fullName);
$passwordPlain = generate_password_plain();
$hash = password_hash($passwordPlain, PASSWORD_DEFAULT);

// Ensure username is unique; retry a few times if collision
$tries = 0;
while ($tries < 5) {
$stmt = $conn->prepare("SELECT id FROM notas_users WHERE username=? LIMIT 1");
  $stmt->bind_param("s", $username);
  $stmt->execute();
  $exists = $stmt->get_result()->fetch_assoc();
  $stmt->close();
  if (!$exists) break;
  $username = generate_username_from_fullname($fullName);
  $tries++;
}
if ($tries >= 5) json_err("No se pudo generar usuario único, intenta de nuevo", 500);

$stmt = $conn->prepare("INSERT INTO notas_users (role, career_id, full_name, username, password_hash) VALUES (?,?,?,?,?)");
if (!$stmt) json_err("Error BD", 500);
$stmt->bind_param("sisss", $role, $careerId, $fullName, $username, $hash);
if (!$stmt->execute()) {
  $stmt->close();
  json_err("No se pudo crear usuario", 500);
}
$id = (int)$stmt->insert_id;
$stmt->close();

// Persistir credencial en BD para que el admin pueda verla siempre
$stmt = $conn->prepare("INSERT INTO notas_credentials (user_id, password_plain) VALUES (?,?)");
if ($stmt) {
  $stmt->bind_param("is", $id, $passwordPlain);
  $stmt->execute();
  $stmt->close();
}

// Guardar en sesión del admin para poder verlas en la pestaña "Credenciales"
if (!isset($_SESSION["created_credentials"]) || !is_array($_SESSION["created_credentials"])) {
  $_SESSION["created_credentials"] = [];
}
array_unshift($_SESSION["created_credentials"], [
  "id" => $id,
  "role" => $role,
  "full_name" => $fullName,
  "username" => $username,
  "password_plain" => $passwordPlain,
  "created_at" => date('c'),
]);
$_SESSION["created_credentials"] = array_slice($_SESSION["created_credentials"], 0, 30);

json_ok([
  "user" => [
    "id" => $id,
    "role" => $role,
    "full_name" => $fullName,
    "username" => $username,
    "password_plain" => $passwordPlain
  ]
]);
