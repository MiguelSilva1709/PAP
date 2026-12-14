<?php
require __DIR__ . '/db.php';

if (!empty($_SESSION['user'])) { header('Location: index.php'); exit; }

$error = '';
$username = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $username = trim($_POST['user'] ?? '');
  $email    = strtolower(trim($_POST['email'] ?? ''));
  $pass     = $_POST['pass'] ?? '';
  $pass2    = $_POST['pass2'] ?? '';

  if (!csrf_ok()) {
    $error = 'Sessão expirada. Tenta outra vez.';
  } elseif (!preg_match('/^[A-Za-z0-9_]{3,20}$/', $username)) {
    $error = 'O nome de utilizador deve ter 3 a 20 caracteres (letras, números ou _).';
  } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $error = 'Introduz um e-mail válido.';
  } elseif (strlen($pass) < 6) {
    $error = 'A palavra-passe deve ter pelo menos 6 caracteres.';
  } elseif ($pass !== $pass2) {
    $error = 'As palavras-passe não coincidem.';
  } else {
    $st = $db->prepare('SELECT 1 FROM users WHERE email = ? OR username = ?');
    $st->execute([$email, $username]);
    if ($st->fetch()) {
      $error = 'Esse e-mail ou nome de utilizador já está registado.';
    } else {
      $st = $db->prepare('INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)');
      $st->execute([$username, $email, password_hash($pass, PASSWORD_DEFAULT)]);
      login_user(['id' => $db->lastInsertId(), 'username' => $username]);
      header('Location: index.php');
      exit;
    }
  }
}
?>
<!DOCTYPE html>
<html lang="pt-PT" data-bs-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Registo · CinePobre</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="css/style.css">
</head>
<body>
<svg width="0" height="0" style="position:absolute">
  <symbol id="i-logo" viewBox="0 0 32 32"><path d="M4 4 L28 16 L4 28 Z" fill="#f2561d"/><path d="M4 4 L16 10 L4 16 Z" fill="#dc2626"/></symbol>
  <symbol id="i-mail" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></symbol>
  <symbol id="i-lock" viewBox="0 0 24 24"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 018 0v3"/></symbol>
  <symbol id="i-user" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></symbol>
  <symbol id="i-eye" viewBox="0 0 24 24"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></symbol>
</svg>

<div id="register">
  <a class="close" href="index.php" aria-label="Fechar" style="z-index:2">×</a>
  <div class="row g-0 min-vh-100">
    <div class="col-lg-6 d-none d-lg-flex reg-left">
      <div class="logo"><svg><use href="#i-logo"/></svg>Cine<b>Pobre</b></div>
      <h2>Cria a tua conta<br>e começa a ver<br>os <b>trailers</b> agora!</h2>
      <ul class="perks">
        <li><svg viewBox="0 0 24 24"><path d="M6 4l14 8-14 8z"/></svg>Acesso gratuito<br>a trailers de filmes e séries</li>
        <li><svg viewBox="0 0 24 24"><path d="M12 21s-8-5-8-11a4.500 4.500 0 018-2.500A4.500 4.500 0 0120 10c0 6-8 11-8 11z"/></svg>Guarda os teus favoritos</li>
        <li><svg viewBox="0 0 24 24"><path d="M13 2L4 14h7l-1 8 9-12h-7z"/></svg>Uma experiência simples<br>e intuitiva</li>
      </ul>
      <div class="chars" aria-hidden="true"><i></i><i></i><i></i></div>
    </div>
    <div class="col-12 col-lg-6 reg-right">
      <a class="logo d-lg-none mb-4" href="index.php"><svg><use href="#i-logo"/></svg>Cine<b>Pobre</b></a>
      <h2 id="reg-t">Registo</h2>
      <p class="sub">Preenche os campos abaixo para criar a tua conta.</p>
      <form method="post" action="login.php" novalidate>
        <?= csrf_field() ?>
        <label class="field"><svg viewBox="0 0 24 24"><use href="#i-user"/></svg><input type="text" name="user" value="<?= e($username) ?>" placeholder="Nome de utilizador" autocomplete="username" required></label>
        <label class="field"><svg viewBox="0 0 24 24"><use href="#i-mail"/></svg><input type="email" name="email" value="<?= e($email) ?>" placeholder="E-mail" autocomplete="email" required></label>
        <label class="field"><svg viewBox="0 0 24 24"><use href="#i-lock"/></svg><input type="password" name="pass" placeholder="Palavra-passe" autocomplete="new-password" required>
          <button type="button" class="eye" data-eye aria-label="Mostrar palavra-passe"><svg viewBox="0 0 24 24" fill="none" stroke="#a1a1aa" stroke-width="2"><use href="#i-eye"/></svg></button></label>
        <label class="field"><svg viewBox="0 0 24 24"><use href="#i-lock"/></svg><input type="password" name="pass2" placeholder="Confirmar palavra-passe" autocomplete="new-password" required>
          <button type="button" class="eye" data-eye aria-label="Mostrar palavra-passe"><svg viewBox="0 0 24 24" fill="none" stroke="#a1a1aa" stroke-width="2"><use href="#i-eye"/></svg></button></label>
        <button class="submit" type="submit">Registar</button>
        <p class="msg" role="alert"><?= e($error) ?></p>
      </form>
      <div class="or">ou</div>
      <div class="social">
        <button type="button">Registar com Google</button>
        <button type="button">Registar com Apple</button>
      </div>
      <p class="switch">Já tens uma conta? <a href="index.php?login=1">Inicia sessão</a></p>
    </div>
  </div>
</div>

<script>
document.querySelectorAll('[data-eye]').forEach(b=>b.addEventListener('click',()=>{ const i=b.parentElement.querySelector('input'); i.type = i.type==='password'?'text':'password'; }));
</script>
</body>
</html>