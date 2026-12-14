<?php
session_start();

// --- Configuração da base de dados (XAMPP / WAMP / Laragon) ---
const DB_HOST = 'localhost';
const DB_NAME = 'cinepobre';
const DB_USER = 'root';
const DB_PASS = '';   // XAMPP/WAMP: vazio. MAMP: 'root'.

try {
  $db = new PDO(
    'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
    DB_USER, DB_PASS,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
  );
} catch (PDOException $ex) {
  http_response_code(500);
  exit('Erro ao ligar à base de dados. Confirma que o MySQL está ligado e que importaste o ficheiro database.sql.');
}

$db->exec('CREATE TABLE IF NOT EXISTS favorites (
  user_id INT UNSIGNED NOT NULL,
  titulo  VARCHAR(100) NOT NULL,
  PRIMARY KEY (user_id, titulo),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB');

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function csrf_token() {
  if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
  return $_SESSION['csrf'];
}
function csrf_field() { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_ok() {
  return isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']);
}
function login_user($row) {
  session_regenerate_id(true);
  $_SESSION['user'] = ['id' => $row['id'], 'username' => $row['username']];
}