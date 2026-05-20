<?php
require_once __DIR__ . "/../init.php";
$auth = require_role("teacher");

$data = read_json_body();
$subjectCode = require_subject_code((string)($data["subject_code"] ?? ""));
$bimester = require_bimester($data["bimester"] ?? 1);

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

$stmt = $conn->prepare("
  SELECT
    u.id,
    u.full_name,
    u.username,
    g.grade
  FROM notas_users u
  LEFT JOIN subjects s ON s.code=?
  LEFT JOIN career_subjects cs ON cs.career_id=u.career_id AND cs.subject_id=s.id
  LEFT JOIN notas_grades g ON g.student_id=u.id AND g.subject_id=s.id AND g.bimester=?
  WHERE u.role='student' AND u.deleted_at IS NULL
    AND (u.career_id IS NULL OR cs.id IS NOT NULL)
  ORDER BY u.full_name
");
if (!$stmt) json_err("Error BD", 500);
$stmt->bind_param("si", $subjectCode, $bimester);
$stmt->execute();
$res = $stmt->get_result();
$students = [];
while ($row = $res->fetch_assoc()) {
  $students[] = [
    "id" => (int)$row["id"],
    "full_name" => $row["full_name"],
    "username" => $row["username"],
    "grade" => $row["grade"] !== null ? (int)$row["grade"] : null,
  ];
}
$stmt->close();
json_ok(["students" => $students]);
