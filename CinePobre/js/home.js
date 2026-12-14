// CinePobre — comportamento da página inicial.

document.querySelectorAll('[data-eye]').forEach(b => b.addEventListener('click', () => {
  const i = b.parentElement.querySelector('input');
  i.type = i.type === 'password' ? 'text' : 'password';
}));
const loginModal = document.getElementById('login');
if (loginModal) {
  loginModal.addEventListener('shown.bs.modal', () => loginModal.querySelector('input[type=email]').focus());
  if (CP.openLogin) bootstrap.Modal.getOrCreateInstance(loginModal).show();
}

const detail = document.getElementById('detail');
const $d = id => document.getElementById(id);
detail.addEventListener('show.bs.modal', ev => {
  const d = ev.relatedTarget.dataset;
  $d('d-banner').style.background =
    'linear-gradient(90deg,#10141bd9 0%,#10141b55 42%,transparent), url("' + d.poster + '") center 18% / cover';
  $d('d-banner-title').textContent = d.title;
  $d('d-genre').textContent = d.type + ' · ' + d.genre;
  $d('d-title').textContent = d.title;
  $d('d-meta').textContent = d.meta;
  $d('d-desc').textContent = d.desc;
  $d('d-trailer').href = 'https://www.youtube.com/results?search_query=' + encodeURIComponent(d.title + ' trailer oficial');
  $d('d-list').dataset.fav = d.title; syncFavs();
});
document.querySelectorAll('.hit').forEach(c => c.addEventListener('keydown', e => {
  if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); c.click(); }
}));
// ----- Avisos -----
const toastEl = document.getElementById('toast');
let toastTimer;
function toast(msg) {
  toastEl.textContent = msg;
  toastEl.style.display = 'block';
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => toastEl.style.display = 'none', 2600);
}

// ----- Favoritos (guardados na base de dados) -----
const LOGGED = CP.logged;
const CSRF = CP.csrf;
const FAVS = new Set(CP.favs);

function syncFavs() {
  document.querySelectorAll('[data-fav]').forEach(b => {
    b.textContent = FAVS.has(b.dataset.fav) ? '♥ Guardado' : '+ ' + (b.dataset.label || 'Lista');
  });
}
async function toggleFav(title) {
  if (!LOGGED) {
    toast('Inicia sessão para guardares títulos.');
    bootstrap.Modal.getOrCreateInstance(loginModal).show();
    return;
  }
  try {
    const r = await fetch('favoritos.php', { method: 'POST', body: new URLSearchParams({ csrf: CSRF, title }) });
    if (!r.ok) throw new Error();
    const { fav } = await r.json();
    fav ? FAVS.add(title) : FAVS.delete(title);
    syncFavs();
    applyFilter();
    toast(fav ? 'Adicionado à tua lista.' : 'Removido da tua lista.');
  } catch { toast('Não foi possível guardar. Tenta outra vez.'); }
}
document.addEventListener('click', e => {
  const b = e.target.closest('[data-fav]');
  if (b && b.dataset.fav) toggleFav(b.dataset.fav);
});

// ----- Filtros e pesquisa -----
let filter = 'Todos';
const types = { 'Filmes': 'Filme', 'Séries': 'Série' };
const titles = { 'Todos': 'Em destaque', 'Categorias': 'Aventura e fantasia', 'Filmes': 'Filmes', 'Séries': 'Séries', 'Lista': 'Minha lista' };
const search = document.getElementById('search');

function applyFilter() {
  const q = search.value.trim().toLowerCase();
  let shown = 0;
  document.querySelectorAll('.tcard').forEach(c => {
    const d = c.dataset;
    const okFilter = filter === 'Todos' || (filter === 'Categorias' ? d.cat === '1' : filter === 'Lista' ? FAVS.has(d.name) : d.type === types[filter]);
    const ok = okFilter && d.text.includes(q);
    c.hidden = !ok;
    if (ok) shown++;
  });
  const empty = document.getElementById('empty');
  empty.hidden = shown > 0;
  empty.textContent = filter === 'Lista' && !q
    ? 'Ainda não guardaste nenhum título. Clica em "+ Lista" num cartão.'
    : 'Não foram encontrados títulos.';
  document.getElementById('sectionTitle').textContent = titles[filter];
  document.querySelectorAll('[data-filter]').forEach(a => a.classList.toggle('active', a.dataset.filter === filter));
}
document.querySelectorAll('[data-filter]').forEach(a => a.addEventListener('click', e => {
  e.preventDefault();
  if (a.dataset.filter === 'Lista' && !LOGGED) {
    toast('Inicia sessão para veres a tua lista.');
    bootstrap.Modal.getOrCreateInstance(loginModal).show();
    return;
  }
  filter = a.dataset.filter;
  applyFilter();
}));
search.addEventListener('input', applyFilter);
document.getElementById('clearFilter').addEventListener('click', e => {
  e.preventDefault();
  filter = 'Todos'; search.value = '';
  applyFilter();
});
syncFavs();