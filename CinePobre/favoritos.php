<?php
require __DIR__ . '/db.php';
header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['user'])) { http_response_code(401); exit('{"error":"login"}'); }
$titulo = trim($_POST['title'] ?? '');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_ok() || $titulo === '' || mb_strlen($titulo) > 100) {
  http_response_code(400); exit('{"error":"pedido inválido"}');
}

$uid = $_SESSION['user']['id'];
$st = $db->prepare('SELECT 1 FROM favorites WHERE user_id = ? AND titulo = ?');
$st->execute([$uid, $titulo]);

if ($st->fetch()) {
  $db->prepare('DELETE FROM favorites WHERE user_id = ? AND titulo = ?')->execute([$uid, $titulo]);
  $fav = false;
} else {
  $db->prepare('INSERT INTO favorites (user_id, titulo) VALUES (?, ?)')->execute([$uid, $titulo]);
  $fav = true;
}
echo json_encode(['fav' => $fav]);