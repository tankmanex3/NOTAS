<?php
declare(strict_types=1);

session_start();

header('Content-Type: application/json; charset=utf-8');

function json_ok(array $data = []): void {
  echo json_encode(["ok" => true] + $data);
  exit;
}

function json_err(string $msg, int $code = 400): void {
  http_response_code($code);
  echo json_encode(["ok" => false, "error" => $msg]);
  exit;
}

function read_json_body(): array {
  $raw = file_get_contents('php://input');
  if ($raw === false || trim($raw) === '') return [];
  $data = json_decode($raw, true);
  if (!is_array($data)) json_err("JSON inválido");
  return $data;
}

function require_login(): array {
  if (!isset($_SESSION["auth"]) || !is_array($_SESSION["auth"])) json_err("No autenticado", 401);
  return $_SESSION["auth"];
}

function require_role(string $role): array {
  $auth = require_login();
  if (($auth["role"] ?? "") !== $role) json_err("No autorizado", 403);
  return $auth;
}

function normalize_whitespace(string $s): string {
  $s = trim($s);
  $s = preg_replace('/\s+/u', ' ', $s) ?? $s;
  return $s;
}

function generate_username_from_fullname(string $fullName): string {
  $fullName = normalize_whitespace($fullName);
  $parts = preg_split('/\s+/u', $fullName) ?: [];
  if (count($parts) < 2) json_err("El nombre debe tener al menos nombre y apellido.");
  $first = $parts[0];
  $surname = $parts[count($parts) - 1];
  $firstLetter = mb_substr($first, 0, 1, 'UTF-8');
  $surnameClean = preg_replace('/[^A-Za-zÁÉÍÓÚÜÑáéíóúüñ]/u', '', $surname) ?? $surname;
  $digits = str_pad((string)random_int(0, 99999), 5, "0", STR_PAD_LEFT);
  // Ej: H + Herrera + -70578 => HHerrera-70578 (similar al ejemplo dado)
  return $firstLetter . $surnameClean . "-" . $digits;
}

function generate_password_plain(): string {
  $alphabet = "ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789";
  $len = 10;
  $out = "";
  for ($i = 0; $i < $len; $i++) {
    $out .= $alphabet[random_int(0, strlen($alphabet) - 1)];
  }
  return $out;
}

function require_subject_code(string $code): string {
  $allowed = [
    "math", "language", "natural", "pe",
    "eco_pol", "rel_ind",
    "computacion", "estructura_datos", "insercion_laboral", "org_empresas",
    "artistica", "quimica", "c_sociales", "fisica",
    "estadistica", "contabilidad"
  ];
  if (!in_array($code, $allowed, true)) json_err("Materia inválida");
  return $code;
}

function require_bimester($value): int {
  $b = (int)$value;
  if ($b < 1 || $b > 4) json_err("Bimestre inválido");
  return $b;
}
