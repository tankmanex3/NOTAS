<?php
require_once __DIR__ . "/../init.php";
require_role("admin");
require_once __DIR__ . "/../db.php";

// Teachers to ensure exist + subjects they teach
$teachers = [
  [
    "full_name" => "Bany Kelita Aguilar Maas",
    "subjects" => ["math", "estadistica", "fisica"],
  ],
  [
    "full_name" => "Byron Antonio Pacay Tzi",
    "subjects" => ["language", "c_sociales", "artistica"],
  ],
  [
    "full_name" => "Melvin Ariel Quiix Cu",
    "subjects" => ["natural", "quimica", "pe"],
  ],
  [
    "full_name" => "Moises Isaac Abac Caal",
    "subjects" => ["eco_pol", "rel_ind", "org_empresas"],
  ],
  [
    "full_name" => "Ronald Anibal Garcia",
    "subjects" => ["computacion", "estructura_datos", "insercion_laboral", "contabilidad"],
  ],
];

function get_subject_id(mysqli $conn, string $code): int {
  $stmt = $conn->prepare("SELECT id FROM subjects WHERE code=? LIMIT 1");
  if (!$stmt) json_err("Error BD", 500);
  $stmt->bind_param("s", $code);
  $stmt->execute();
  $row = $stmt->get_result()->fetch_assoc();
  $stmt->close();
  if (!$row) json_err("Materia no existe en BD: " . $code, 500);
  return (int)$row["id"];
}

function ensure_credentials_bucket(): void {
  if (!isset($_SESSION["created_credentials"]) || !is_array($_SESSION["created_credentials"])) {
    $_SESSION["created_credentials"] = [];
  }
}

$created = [];

foreach ($teachers as $t) {
  $fullName = normalize_whitespace($t["full_name"]);

  // Check existing
  $stmt = $conn->prepare("SELECT id, username FROM notas_users WHERE role='teacher' AND full_name=? AND deleted_at IS NULL LIMIT 1");
  if (!$stmt) json_err("Error BD", 500);
  $stmt->bind_param("s", $fullName);
  $stmt->execute();
  $row = $stmt->get_result()->fetch_assoc();
  $stmt->close();

  $teacherId = 0;
  $username = null;
  $passwordPlain = null;

  if ($row) {
    $teacherId = (int)$row["id"];
    $username = (string)$row["username"];
    // If teacher existed before we started persisting credentials, generate a new password once
    $stmt = $conn->prepare("SELECT id FROM notas_credentials WHERE user_id=? LIMIT 1");
    if (!$stmt) json_err("Error BD", 500);
    $stmt->bind_param("i", $teacherId);
    $stmt->execute();
    $hasCred = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$hasCred) {
      $passwordPlain = generate_password_plain();
      $hash = password_hash($passwordPlain, PASSWORD_DEFAULT);

      $stmt = $conn->prepare("UPDATE notas_users SET password_hash=? WHERE id=? LIMIT 1");
      if (!$stmt) json_err("Error BD", 500);
      $stmt->bind_param("si", $hash, $teacherId);
      $stmt->execute();
      $stmt->close();

      $stmt = $conn->prepare("INSERT INTO notas_credentials (user_id, password_plain) VALUES (?,?)");
      if ($stmt) {
        $stmt->bind_param("is", $teacherId, $passwordPlain);
        $stmt->execute();
        $stmt->close();
      }

      ensure_credentials_bucket();
      array_unshift($_SESSION["created_credentials"], [
        "id" => $teacherId,
        "role" => "teacher",
        "full_name" => $fullName,
        "username" => $username,
        "password_plain" => $passwordPlain,
        "created_at" => date('c'),
      ]);
      $_SESSION["created_credentials"] = array_slice($_SESSION["created_credentials"], 0, 30);

      $created[] = [
        "id" => $teacherId,
        "full_name" => $fullName,
        "username" => $username,
        "password_plain" => $passwordPlain,
      ];
    }
  } else {
    // Create new teacher with random password
    $username = generate_username_from_fullname($fullName);
    $passwordPlain = generate_password_plain();
    $hash = password_hash($passwordPlain, PASSWORD_DEFAULT);

    // Ensure username unique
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
    if ($tries >= 5) json_err("No se pudo generar usuario unico para: " . $fullName, 500);

    $stmt = $conn->prepare("INSERT INTO notas_users (role, full_name, username, password_hash) VALUES ('teacher',?,?,?)");
    if (!$stmt) json_err("Error BD", 500);
    $stmt->bind_param("sss", $fullName, $username, $hash);
    if (!$stmt->execute()) {
      $stmt->close();
      json_err("No se pudo crear maestro: " . $fullName, 500);
    }
    $teacherId = (int)$stmt->insert_id;
    $stmt->close();

    // Persistir credencial en BD para listarla en Admin -> Credenciales
    $stmt = $conn->prepare("INSERT INTO notas_credentials (user_id, password_plain) VALUES (?,?)");
    if ($stmt) {
      $stmt->bind_param("is", $teacherId, $passwordPlain);
      $stmt->execute();
      $stmt->close();
    }

    ensure_credentials_bucket();
    array_unshift($_SESSION["created_credentials"], [
      "id" => $teacherId,
      "role" => "teacher",
      "full_name" => $fullName,
      "username" => $username,
      "password_plain" => $passwordPlain,
      "created_at" => date('c'),
    ]);
    $_SESSION["created_credentials"] = array_slice($_SESSION["created_credentials"], 0, 30);

    $created[] = [
      "id" => $teacherId,
      "full_name" => $fullName,
      "username" => $username,
      "password_plain" => $passwordPlain,
    ];
  }

  // Ensure assignments
  $desiredSubjectIds = [];
  foreach ($t["subjects"] as $subCode) {
    $desiredSubjectIds[] = get_subject_id($conn, $subCode);
  }
  $desiredSubjectIds = array_values(array_unique($desiredSubjectIds));

  // Fetch current
  $current = [];
  $stmt = $conn->prepare("SELECT subject_id FROM teacher_subjects WHERE teacher_id=?");
  if (!$stmt) json_err("Error BD", 500);
  $stmt->bind_param("i", $teacherId);
  $stmt->execute();
  $res = $stmt->get_result();
  while ($row2 = $res->fetch_assoc()) {
    $current[] = (int)$row2["subject_id"];
  }
  $stmt->close();

  // Delete those not desired
  $toDelete = array_diff($current, $desiredSubjectIds);
  foreach ($toDelete as $sid) {
    $stmt = $conn->prepare("DELETE FROM teacher_subjects WHERE teacher_id=? AND subject_id=?");
    if (!$stmt) json_err("Error BD", 500);
    $sid = (int)$sid;
    $stmt->bind_param("ii", $teacherId, $sid);
    $stmt->execute();
    $stmt->close();
  }

  // Insert missing desired
  $toAdd = array_diff($desiredSubjectIds, $current);
  foreach ($toAdd as $sid) {
    $stmt = $conn->prepare("INSERT IGNORE INTO teacher_subjects (teacher_id, subject_id) VALUES (?,?)");
    if (!$stmt) json_err("Error BD", 500);
    $sid = (int)$sid;
    $stmt->bind_param("ii", $teacherId, $sid);
    $stmt->execute();
    $stmt->close();
  }
}

json_ok(["created" => $created]);
