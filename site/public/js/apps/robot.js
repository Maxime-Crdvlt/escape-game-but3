/* ROBOT DES GAINES : la mission bonus
   Les 4 boutons serveurs de la baie, ou les flèches du clavier, dirigent le robot. Le serveur garde le plan.
   Application du bureau. Utilise les outils de app.js (el, action, toast, creerFenetre, zMax...). */

let robotBoucleActive = false, robotPresent = false, robotTrouves = null;
const ROBOT_PIXELS = 34;
const ROBOT_TOUCHES = { ArrowUp: 'haut', ArrowDown: 'bas', ArrowLeft: 'gauche', ArrowRight: 'droite' };

function construireRobot(geo) {
  const corps = el('div', 'robot');
  corps.innerHTML = `<div class="robot-carte"><canvas id="robot-canvas" width="578" height="374"></canvas><div id="robot-raison" hidden></div></div>
    <div class="robot-cote">
      <div class="robot-titre">Signal</div><div id="robot-signal">${'<i></i>'.repeat(10)}</div>
      <div class="robot-titre">Retrouvé <span id="robot-compte">0/3</span></div><ul id="robot-trouves"></ul>
      <div id="robot-offerts"></div>
      <div class="robot-titre">Boutons de la baie</div>
      <table><tr><td>1</td><td>haut</td></tr><tr><td>2</td><td>bas</td></tr><tr><td>3</td><td>gauche</td></tr><tr><td>4</td><td>droite</td></tr></table>
      <p>Un joueur par bouton. Un autre guide avec le plan papier des gaines. Au clavier : les flèches.</p>
    </div>`;
  const f = creerFenetre('robot', 'Robot des gaines', geo, corps);
  f.auOuvrir = () => { document.activeElement?.blur(); if (!robotBoucleActive) robotBoucle(f); };
  document.addEventListener('keydown', async e => {
    const sens = ROBOT_TOUCHES[e.key];
    if (!sens || !f.ouverte || f.reduite || +f.win.style.zIndex !== zMax || /INPUT|TEXTAREA|SELECT/.test(e.target.tagName)) return;
    e.preventDefault();
    if (e.repeat) return;
    try { robotAfficher(await action('robot', { sens })); } catch (err) { /* la boucle réessaiera */ }
  });
}

/* Tant que la fenêtre est ouverte, on redemande la vue : c'est aussi ce qui dit au serveur que les boutons pilotent le robot. */
async function robotBoucle(f) {
  robotBoucleActive = true;
  while (f.ouverte) {
    if (!f.reduite) {
      robotPresent = true;
      try { robotAfficher(await action('robot')); } catch (e) { /* serveur momentanément injoignable */ }
    } else robotQuitter();
    await new Promise(r => setTimeout(r, 200));
  }
  robotBoucleActive = false;
  robotQuitter();
}

function robotQuitter() {
  if (!robotPresent) return;
  robotPresent = false;
  action('robot', { quitter: true }).catch(() => {});
}

function robotAfficher(d) {
  if (!d || !d.vues) return;
  $('robot-raison').hidden = d.dispo;
  $('robot-raison').textContent = d.raison || '';
  $('robot-signal').querySelectorAll('i').forEach((i, n) => i.classList.toggle('on', n < d.signal));
  $('robot-compte').textContent = d.trouves.length + '/' + d.total;
  $('robot-trouves').replaceChildren(...d.trouves.map(t => el('li', '', t)));
  $('robot-offerts').textContent = d.indices_offerts ? 'Indices gratuits : ' + d.indices_offerts : '';
  if (robotTrouves !== null && d.trouves.length > robotTrouves) toast('Le robot a trouvé ' + d.trouves[d.trouves.length - 1], 'Un indice gratuit vous attend (bouton Indice).', 'ok');
  robotTrouves = d.trouves.length;
  robotDessiner(d);
}

function robotDessiner(d) {
  const c = $('robot-canvas'), g = c.getContext('2d'), t = ROBOT_PIXELS;
  c.width = d.largeur * t; c.height = d.hauteur * t;
  g.fillStyle = '#07090a'; g.fillRect(0, 0, c.width, c.height);
  for (const [x, y, type] of d.vues) {
    g.globalAlpha = 1 - 0.25 * Math.max(Math.abs(x - d.x), Math.abs(y - d.y));   // la lumière faiblit avec la distance
    g.fillStyle = type === '#' ? '#5b6b73' : '#232d32';
    g.fillRect(x * t, y * t, t, t);
    g.strokeStyle = type === '#' ? '#3a474e' : '#2b383e';
    g.strokeRect(x * t + .5, y * t + .5, t - 1, t - 1);
    if (type === 'o') { g.fillStyle = '#f2c14e'; g.fillRect(x * t + 10, y * t + 10, t - 20, t - 20); }
    if (type === 'S') { g.fillStyle = '#9fb0b8'; g.font = '10px sans-serif'; g.textAlign = 'center'; g.fillText('départ', x * t + t / 2, y * t + t / 2 + 3); }
  }
  g.globalAlpha = 1;
  if (!d.dispo) return;
  const x = d.x * t, y = d.y * t;
  g.fillStyle = '#e8edf0'; g.fillRect(x + 7, y + 10, t - 14, t - 17);
  g.fillStyle = '#e8862e'; g.fillRect(x + 11, y + 15, 4, 4); g.fillRect(x + t - 15, y + 15, 4, 4);
  g.fillStyle = '#e8edf0'; g.fillRect(x + t / 2 - 1, y + 4, 2, 6);
  g.fillStyle = '#111'; g.fillRect(x + 7, y + t - 7, 6, 3); g.fillRect(x + t - 13, y + t - 7, 6, 3);
}
