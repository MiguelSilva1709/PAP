<?php
require __DIR__ . '/db.php';

$error     = '';                       // mensagem de erro do login
$email     = '';                       // e-mail escrito no login (para não se perder)
$openLogin = isset($_GET['login']);    // abrir o modal de login logo ao carregar?
$user      = $_SESSION['user'] ?? null;

// ===== 1. ENTRAR / SAIR =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok()) {
    $error = 'Sessão expirada. Tenta outra vez.';
    $openLogin = true;
  } elseif (($_POST['action'] ?? '') === 'logout') {
    $_SESSION = [];
    session_destroy();
    header('Location: index.php');
    exit;
  } elseif (($_POST['action'] ?? '') === 'login') {
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['pass'] ?? '';
    $openLogin = true;
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
      $error = 'Introduz um e-mail válido.';
    } elseif ($pass === '') {
      $error = 'Introduz a palavra-passe.';
    } else {
      $st = $db->prepare('SELECT * FROM users WHERE email = ?');
      $st->execute([strtolower($email)]);
      $row = $st->fetch(PDO::FETCH_ASSOC);
      if ($row && password_verify($pass, $row['password_hash'])) {
        login_user($row);
        header('Location: index.php');
        exit;
      }
      $error = 'E-mail ou palavra-passe incorretos.';
    }
  }
}

// ===== 2. TÍTULOS GUARDADOS PELO UTILIZADOR =====
$favs = [];
if ($user) {
  $st = $db->prepare('SELECT titulo FROM favorites WHERE user_id = ?');
  $st->execute([$user['id']]);
  $favs = $st->fetchAll(PDO::FETCH_COLUMN);
}

// ===== 3. FILMES E SÉRIES (para adicionar um, acrescenta uma linha) =====
// nome, tipo, género, ano, duração, sinopse, cor 1, cor 2, poster
$titulos = [
  ['Dune: Parte Dois','Filme','Ficção científica','2024','2h 46min','Paul Atreides reúne-se com os Fremen e inicia uma guerra para defender o seu futuro e o destino do universo.','#a96d45','#241816','https://image.tmdb.org/t/p/w500/1pdfLvkbY9ohJlCjQH2CZjjYVvJ.jpg'],
  ['Oppenheimer','Filme','Drama','2023','3h','A história de J. Robert Oppenheimer e o projeto secreto que mudou o curso da história mundial.','#c05a35','#1e1a17','https://image.tmdb.org/t/p/w500/8Gxv8gSFCU0XGDykEGv7zR1n2ua.jpg'],
  ['Top Gun: Maverick','Filme','Ação','2022','2h 11min','Maverick regressa para treinar uma nova geração de pilotos numa missão considerada impossível.','#315c7d','#181d27','https://image.tmdb.org/t/p/w500/62HCnUTziyWcpDaBO2i1DX17ljH.jpg'],
  ['Tudo em Todo o Lado','Filme','Ficção científica','2022','2h 20min','Uma dona de uma lavandaria descobre que precisa ligar-se a versões alternativas de si própria para salvar o multiverso.','#7b3f91','#171a3d','https://image.tmdb.org/t/p/w500/w3LxiVYdWWRvEVdn5RYq6jIqkb1.jpg'],
  ['Homem-Aranha: Através do Aranhaverso','Filme','Animação','2023','2h 20min','Miles Morales atravessa o multiverso e encontra uma equipa de pessoas-Aranha que protegem a existência.','#4d36ad','#d23c74','https://image.tmdb.org/t/p/w500/8Vt6mWEReuy4Of61Lnj5Xj704m8.jpg'],
  ['O Último de Nós','Série','Drama','2023','Temporada 1 · 9 episódios','Vinte anos depois de uma pandemia, Joel escolta Ellie numa viagem perigosa pelos Estados Unidos.','#3f4c35','#141916','https://image.tmdb.org/t/p/w500/uKvVjHNqB5VmOrdxqAt2F7J78ED.jpg'],
  ['Wednesday','Série','Mistério','2022','Temporada 1 · 8 episódios','Wednesday Addams investiga uma série de crimes sobrenaturais enquanto aprende a controlar os seus poderes.','#36364a','#101014','https://image.tmdb.org/t/p/w500/9PFonBhy4cQy7Jz20NpMygczOkv.jpg'],
  ['House of the Dragon','Série','Fantasia','2022','Temporada 1 · 10 episódios','A rivalidade entre membros da Casa Targaryen desencadeia uma guerra pelo Trono de Ferro.','#8c2f22','#1c1716','https://image.tmdb.org/t/p/w500/z2yahl2uefxDCl0nogcRBstwruJ.jpg'],
  ['Shōgun','Série','Drama histórico','2024','Temporada 1 · 10 episódios','Um navegador inglês torna-se peça central numa luta pelo poder no Japão feudal.','#2f5f57','#17191a','https://image.tmdb.org/t/p/w500/7O4iVfOMQmdCSxhOg1WnzG1AgYT.jpg'],
  ['Stranger Things','Série','Ficção científica','2016','Temporada 1 · 8 episódios','Um grupo de amigos enfrenta forças sobrenaturais após o desaparecimento de um deles numa pequena cidade.','#a52f32','#10152d','https://image.tmdb.org/t/p/w500/uOOtwVbSr4QDjAGIifLDwpb2Pdl.jpg'],
];
?>
<!DOCTYPE html>
<html lang="pt-PT" data-bs-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>CinePobre</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="css/style.css">
</head>
<body>
<!-- SVGs reutilizáveis -->
<svg width="0" height="0" style="position:absolute">
  <symbol id="i-logo" viewBox="0 0 32 32"><path d="M4 4 L28 16 L4 28 Z" fill="#f2561d"/><path d="M4 4 L16 10 L4 16 Z" fill="#dc2626"/></symbol>
  <symbol id="i-mail" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></symbol>
  <symbol id="i-lock" viewBox="0 0 24 24"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 018 0v3"/></symbol>
  <symbol id="i-user" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></symbol>
  <symbol id="i-eye" viewBox="0 0 24 24"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></symbol>
</svg>

<!-- ========== CABEÇALHO ========== -->
<header class="navbar navbar-expand-lg" data-bs-theme="dark">
  <div class="container-fluid wrap gap-2">
    <a class="logo" href="index.php"><svg><use href="#i-logo"/></svg>Cine<b>Pobre</b></a>

    <div class="d-flex align-items-center ms-auto order-lg-3">
      <?php if ($user): ?>
      <div class="user-box">
        <span>Olá, <?= e($user['username']) ?></span>
        <form method="post" action="index.php">
          <?= csrf_field() ?><input type="hidden" name="action" value="logout">
          <button class="btn-enter" type="submit">Sair</button>
        </form>
      </div>
      <?php else: ?>
      <button class="btn-enter" data-bs-toggle="modal" data-bs-target="#login"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><use href="#i-user"/></svg>Entrar</button>
      <?php endif; ?>
    </div>

    <button class="navbar-toggler order-lg-2" type="button" data-bs-toggle="collapse" data-bs-target="#menu" aria-controls="menu" aria-expanded="false" aria-label="Abrir menu">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="menu">
      <nav class="navbar-nav ms-lg-3">
        <a class="active" href="#" data-filter="Todos">Início</a>
        <a href="#" data-filter="Filmes">Filmes</a>
        <a href="#" data-filter="Séries">Séries</a>
        <a href="#" data-filter="Categorias">Categorias</a>
        <a href="#" data-filter="Lista">Minha lista</a>
      </nav>
      <label class="search">
        <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>
        <input id="search" type="search" placeholder="Pesquisar títulos..." aria-label="Pesquisar títulos">
      </label>
    </div>
  </div>
</header>

<!-- ========== DESTAQUE ========== -->
<section class="hero">
  <div class="wrap">
    <span class="eyebrow">Filme · Ficção científica</span>
    <h1>Dune: Parte Dois</h1>
    <p>Paul Atreides une-se aos Fremen numa luta pelo futuro de Arrakis e pelo destino do universo.</p>
    <div class="hero-actions">
      <a class="cbtn cbtn-primary" href="https://www.youtube.com/results?search_query=<?= urlencode('Dune Parte Dois trailer oficial') ?>" target="_blank" rel="noopener">▶ Ver trailer</a>
      <button type="button" class="cbtn cbtn-ghost" data-fav="Dune: Parte Dois" data-label="Minha lista">+ Minha lista</button>
    </div>
  </div>
  <span class="free">100% gratuito</span>
</section>

<!-- ========== LISTA DE FILMES E SÉRIES ========== -->
<main class="wrap">
  <section class="sec" id="destaque">
    <div class="row-head"><h2 id="sectionTitle">Em destaque</h2><a href="#" id="clearFilter">Ver todos →</a></div>
    <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 row-cols-xl-5 g-3">
      <?php foreach ($titulos as [$nome, $tipo, $genero, $ano, $dur, $desc, $c1, $c2, $poster]): ?>
      <article class="col tcard" data-name="<?= e($nome) ?>" data-type="<?= e($tipo) ?>" data-cat="<?= preg_match('/Aventura|Fantasia/', $genero) ? 1 : 0 ?>" data-text="<?= e(mb_strtolower($nome . ' ' . $genero)) ?>">
        <div class="hit" role="button" tabindex="0" data-bs-toggle="modal" data-bs-target="#detail"
             data-title="<?= e($nome) ?>" data-type="<?= e($tipo) ?>" data-genre="<?= e($genero) ?>"
             data-meta="<?= e($ano . ' · ' . $dur) ?>" data-desc="<?= e($desc) ?>"
             data-bg="linear-gradient(120deg, <?= e($c1) ?>, <?= e($c2) ?>)" data-poster="<?= e($poster) ?>">
          <div class="poster" style="--c1:<?= e($c1) ?>;--c2:<?= e($c2) ?>">
            <img src="<?= e($poster) ?>" alt="Poster de <?= e($nome) ?>" loading="lazy">
            <strong><?= e($nome) ?></strong>
          </div>
          <h3><?= e($nome) ?></h3>
          <span><?= e($ano) ?> · <?= e($tipo) ?></span>
        </div>
        <div class="mini">
          <a class="pill" href="https://www.youtube.com/results?search_query=<?= urlencode($nome . ' trailer oficial') ?>" target="_blank" rel="noopener">▶ Trailer</a>
          <button type="button" class="pill" data-fav="<?= e($nome) ?>">+ Lista</button>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
    <p class="empty" id="empty" hidden>Não foram encontrados títulos.</p>
  </section>
</main>

<!-- ========== RODAPÉ ========== -->
<footer class="foot">
  <div class="wrap d-flex flex-wrap justify-content-between gap-2">
    <span>© <?= date('Y') ?> CinePobre · Projeto escolar / protótipo</span>
    <span>Uma plataforma gratuita de trailers de filmes e séries.</span>
  </div>
</footer>

<!-- DETALHES -->
<div class="modal fade" id="detail" tabindex="-1" aria-labelledby="d-title" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered detail">
    <div class="modal-content dbox">
      <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
      <div class="d-banner" id="d-banner"><span id="d-banner-title"></span></div>
      <p class="d-genre" id="d-genre"></p>
      <h2 id="d-title"></h2>
      <p class="d-meta" id="d-meta"></p>
      <p class="d-desc" id="d-desc"></p>
      <div class="d-actions">
        <a class="cbtn cbtn-primary" id="d-trailer" href="#" target="_blank" rel="noopener">▶ Ver trailer</a>
        <button type="button" class="cbtn cbtn-ghost" id="d-list" data-fav="" data-label="Minha lista">+ Minha lista</button>
      </div>
    </div>
  </div>
</div>

<!-- LOGIN -->
<div class="modal fade" id="login" tabindex="-1" aria-labelledby="login-t" aria-hidden="true">
<div class="modal-dialog modal-dialog-centered">
  <div class="modal-content box">
    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
    <div class="logo"><svg><use href="#i-logo"/></svg>Cine<b>Pobre</b></div>
    <h2 id="login-t">Iniciar Sessão</h2>
    <p class="sub">Acede à tua conta para continuar a ver<br>os teus filmes e séries favoritos.</p>
    <form method="post" action="index.php" novalidate>
      <?= csrf_field() ?><input type="hidden" name="action" value="login">
      <label class="field"><svg viewBox="0 0 24 24"><use href="#i-mail"/></svg><input type="email" name="email" value="<?= e($email) ?>" placeholder="E-mail" autocomplete="email" required></label>
      <label class="field"><svg viewBox="0 0 24 24"><use href="#i-lock"/></svg><input type="password" name="pass" placeholder="Palavra-passe" autocomplete="current-password" required>
        <button type="button" class="eye" data-eye aria-label="Mostrar palavra-passe"><svg viewBox="0 0 24 24" fill="none" stroke="#a1a1aa" stroke-width="2"><use href="#i-eye"/></svg></button></label>
      <button class="submit" type="submit">Entrar</button>
      <p class="msg" role="alert"><?= e($error) ?></p>
    </form>
    <div class="or">ou</div>
    <div class="social">
      <button type="button"><svg viewBox="0 0 24 24"><path fill="#4285F4" d="M22 12.2c0-.7-.1-1.4-.2-2H12v3.8h5.600a4.800 4.800 0 01-2.100 3.200v2.600h3.400c2-1.800 3.100-4.500 3.100-7.600z"/><path fill="#34A853" d="M12 22c2.800 0 5.200-.9 6.900-2.500l-3.400-2.600c-.9.600-2.100 1-3.500 1-2.700 0-5-1.800-5.800-4.300H2.700v2.700A10 10 0 0012 22z"/><path fill="#FBBC05" d="M6.200 13.600a6 6 0 010-3.800V7.100H2.700a10 10 0 000 9.200z"/><path fill="#EA4335" d="M12 6c1.500 0 2.900.5 4 1.600l3-3A10 10 0 002.700 7.100l3.500 2.700C7 7.800 9.300 6 12 6z"/></svg>Entrar com Google</button>
      <button type="button"><svg viewBox="0 0 24 24" fill="#fff"><path d="M16.400 12.600c0-2.500 2-3.600 2.100-3.700-1.200-1.700-3-1.900-3.600-1.900-1.500-.2-3 .9-3.800.9s-2-.9-3.200-.8a4.800 4.800 0 00-4 2.400c-1.700 3-.4 7.400 1.200 9.800.8 1.200 1.800 2.500 3 2.400 1.200 0 1.700-.8 3.100-.8s1.900.8 3.200.8 2.100-1.200 2.900-2.400a10 10 0 001.300-2.700 4.200 4.200 0 01-2.200-3.900zM14.100 5.300A4.300 4.300 0 0015 2a4.400 4.400 0 00-2.900 1.500 4.100 4.100 0 00-1 3.200 3.700 3.700 0 003-1.400z"/></svg>Entrar com Apple</button>
    </div>
    <p class="switch">Não tens uma conta? <a href="login.php">Regista-te</a></p>
    <p class="switch" style="margin-top:8px"><a href="#" style="font-size:11px">Esqueceu-se da palavra-passe?</a></p>
  </div>
</div>
</div>

<div id="toast" role="status"></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
  window.CP = <?= json_encode([
    'logged'    => (bool)$user,
    'csrf'      => csrf_token(),
    'favs'      => array_values($favs),
    'openLogin' => $openLogin,
  ], JSON_HEX_TAG | JSON_HEX_AMP) ?>;
</script>
<script src="js/home.js"></script>
</body>
</html>