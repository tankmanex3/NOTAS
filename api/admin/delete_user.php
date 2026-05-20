<?php
require_once __DIR__ . "/../init.php";
require_role("admin");

$data = read_json_body();
$id = (int)($data["id"] ?? 0);
if ($id <= 0) json_err("ID inválido");

require_once __DIR__ . "/../db.php";

// Soft delete
$stmt = $conn->prepare("UPDATE notas_users SET deleted_at=NOW() WHERE id=? AND deleted_at IS NULL");
if (!$stmt) json_err("Error BD", 500);
$stmt->bind_param("i", $id);
$stmt->execute();
$affected = $stmt->affected_rows;
$stmt->close();

if ($affected <= 0) json_err("No se pudo eliminar (quizá ya está eliminado)", 400);
json_ok();
