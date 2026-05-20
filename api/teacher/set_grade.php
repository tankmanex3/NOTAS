<?php
require_once __DIR__ . "/../init.php";
$auth = require_role("teacher");

$data = read_json_body();
$subjectCode = require_subject_code((string)($data["subject_code"] ?? ""));
$bimester = require_bimester($data["bimester"] ?? 1);
$studentId = (int)($data["student_id"] ?? 0);
$grade = (int)($data["grade"] ?? 0);

if ($studentId <= 0) json_err("Alumno inválido");
if ($grade < 1 || $grade > 100) json_err("La nota debe ser 1 a 100");

require_once __DIR__ . "/../db.php";

$teacherId = (int)$auth["user_id"];

// Verify teacher is assigned to this subject
$stmt = $conn->prepare("
  SELECT 1
  FROM teacher_subjects ts
  INNER JOIN subjects s ON s.id=ts.subject_id
  WHERE ts.teacher_id=? AND s.code=?
  LIMIT 1
");
if (!$stmt) json_err("Error BD", 500);
$stmt->bind_param("is", $teacherId, $subjectCode);
$stmt->execute();
$ok = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$ok) json_err("No tienes asignada esta materia", 403);

// Ensure student exists and is not deleted
$stmt = $conn->prepare("SELECT id FROM notas_users WHERE id=? AND role='student' AND deleted_at IS NULL LIMIT 1");
$stmt->bind_param("i", $studentId);
$stmt->execute();
$st = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$st) json_err("El alumno no existe o fue eliminado", 400);

// Get subject id
$stmt = $conn->prepare("SELECT id FROM subjects WHERE code=? LIMIT 1");
$stmt->bind_param("s", $subjectCode);
$stmt->execute();
$sub = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$sub) json_err("Materia no existe en BD", 500);
$subjectId = (int)$sub["id"];

// Upsert grade
$stmt = $conn->prepare("
  INSERT INTO notas_grades (student_id, subject_id, bimester, grade, updated_by)
  VALUES (?,?,?,?,?)
  ON DUPLICATE KEY UPDATE grade=VALUES(grade), updated_by=VALUES(updated_by), updated_at=NOW()
");
if (!$stmt) json_err("Error BD", 500);
$stmt->bind_param("iiiii", $studentId, $subjectId, $bimester, $grade, $teacherId);
if (!$stmt->execute()) {
  $stmt->close();
  json_err("No se pudo guardar la nota", 500);
}
$stmt->close();
json_ok();
