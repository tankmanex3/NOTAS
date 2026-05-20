<?php
require_once __DIR__ . "/../init.php";
$auth = require_role("student");

$data = read_json_body();
$subjectCode = require_subject_code((string)($data["subject_code"] ?? ""));
$bimester = require_bimester($data["bimester"] ?? 1);

require_once __DIR__ . "/../db.php";

$studentId = (int)$auth["user_id"];

$stmt = $conn->prepare("
  SELECT g.grade
  FROM subjects s
  LEFT JOIN notas_grades g ON g.subject_id=s.id AND g.student_id=? AND g.bimester=?
  WHERE s.code=?
  LIMIT 1
");
if (!$stmt) json_err("Error BD", 500);
$stmt->bind_param("iis", $studentId, $bimester, $subjectCode);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

$grade = $row && $row["grade"] !== null ? (int)$row["grade"] : null;
json_ok(["grade" => $grade]);
