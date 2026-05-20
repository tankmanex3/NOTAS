<?php
require_once __DIR__ . "/../init.php";
$auth = require_role("teacher");
require_once __DIR__ . "/../db.php";

$teacherId = (int)$auth["user_id"];

$stmt = $conn->prepare("
  SELECT s.code, s.name
  FROM teacher_subjects ts
  INNER JOIN subjects s ON s.id=ts.subject_id
  WHERE ts.teacher_id=?
  ORDER BY s.name
");
if (!$stmt) json_err("Error BD", 500);
$stmt->bind_param("i", $teacherId);
$stmt->execute();
$res = $stmt->get_result();
$subjects = [];
while ($row = $res->fetch_assoc()) {
  $subjects[] = ["code" => $row["code"], "name" => $row["name"]];
}
$stmt->close();

json_ok(["subjects" => $subjects]);

