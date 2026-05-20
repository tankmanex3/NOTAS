<?php
// Conexión para la app (sin echo/close, para poder reutilizar $conn).
$Servidor = "localhost";
$Usuario = "root";
$password = "";
$BaseDeDatos = "bd_usuarios";

$conn = new mysqli($Servidor, $Usuario, $password, $BaseDeDatos);
if ($conn->connect_error) {
  http_response_code(500);
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode(["ok" => false, "error" => "Conexion fallida: " . $conn->connect_error]);
  exit;
}
$conn->set_charset("utf8mb4");
