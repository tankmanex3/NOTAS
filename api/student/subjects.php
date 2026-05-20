<?php
require_once __DIR__ . "/../init.php";
$auth = require_role("student");
require_once __DIR__ . "/../db.php";

$studentId = (int)$auth["user_id"];

$stmt = $conn->prepare("SELECT career_id FROM notas_users WHERE id=? AND role='student' AND deleted_at IS NULL LIMIT 1");
if (!$stmt) json_err("Error BD", 500);
$stmt->bind_param("i", $studentId);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$row) json_err("Alumno no existe", 400);

$careerId = $row["career_id"] !== null ? (int)$row["career_id"] : null;

if ($careerId === null) {
  // Backward-compat: if no career assigned, show all subjects
  $res = $conn->query("SELECT code, name FROM subjects ORDER BY name");
  if (!$res) json_err("Error BD", 500);
  $subjects = [];
  while ($s = $res->fetch_assoc()) $subjects[] = ["code" => $s["code"], "name" => $s["name"]];
  json_ok(["career" => null, "subjects" => $subjects]);
}

$stmt = $conn->prepare("
  SELECT s.code, s.name
  FROM career_subjects cs
  INNER JOIN subjects s ON s.id=cs.subject_id
  WHERE cs.career_id=?
  ORDER BY s.name
");
if (!$stmt) json_err("Error BD", 500);
$stmt->bind_param("i", $careerId);
$stmt->execute();
$res = $stmt->get_result();
$subjects = [];
while ($s = $res->fetch_assoc()) $subjects[] = ["code" => $s["code"], "name" => $s["name"]];
$stmt->close();

json_ok(["career" => $careerId, "subjects" => $subjects]);

