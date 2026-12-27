/* ROBOT DES GAINES : la mission bonus
   Les 4 boutons serveurs de la baie, ou les flèches du clavier, dirigent le robot. Le serveur garde le plan.
   Application du bureau. Utilise les outils de app.js (el, action, toast, creerFenetre, zMax...). */

let robotBoucleActive = false, robotPresent = false, robotTrouves = null, robotVersion = null, robotListe = '';
const ROBOT_PIXELS = 34;
const ROBOT_TOUCHES = { ArrowUp: 'haut', ArrowDown: 'bas', ArrowLeft: 'gauche', ArrowRight: 'droite' };

function construireRobot(geo) {
  const corps = el('div', 'robot');
  corps.innerHTML = `<div class="robot-carte"><canvas id="robot-canvas" width="578" height="374"></canvas><div id="robot-raison" hidden></div></div>
    <div class="robot-cote">
      <div class="robot-titre">Signal</div><div id="robot-signal">${'<i></i>'.repeat(10)}</div>
      <div class="robot-titre">Retrouvé <span id="robot-compte">0/3</span></div><div id="robot-trouves"></div>
      <div id="robot-offerts"></div>
      <div id="robot-aide"><div class="robot-titre">Boutons de la baie</div>
      <table><tr><td>1</td><td>haut</td></tr><tr><td>2</td><td>bas</td></tr><tr><td>3</td><td>gauche</td></tr><tr><td>4</td><td>droite</td></tr></table>
      <p>Un joueur par bouton. Un autre guide avec le plan papier des gaines. Au clavier : les flèches.</p></div>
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
      try { robotAfficher(await action('robot', { v: robotVersion })); } catch (e) { /* serveur momentanément injoignable */ }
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
  if (!d || !d.vues) return;   // rien de neuf
  robotVersion = d.v;
  $('robot-raison').hidden = d.dispo;
  $('robot-raison').textContent = d.raison || '';
  $('robot-signal').querySelectorAll('i').forEach((i, n) => i.classList.toggle('on', n < d.signal));
  $('robot-compte').textContent = d.trouves.length + '/' + d.total;
  $('robot-aide').hidden = d.trouves.length === d.total;
  robotMessages(d.trouves);
  $('robot-offerts').textContent = d.indices_offerts ? 'Indices gratuits : ' + d.indices_offerts : '';
  if (robotTrouves !== null && d.trouves.length > robotTrouves) toast('Le robot a trouvé ' + d.trouves[d.trouves.length - 1].nom, 'Un message codé est dessus. Décodez-le pour gagner un indice gratuit.', 'ok');
  robotTrouves = d.trouves.length;
  robotDessiner(d);
}

/** Les objets retrouvés : un message à décoder, puis ce qu'il apprend. Redessiné seulement quand la liste change, pour ne pas effacer la saisie. */
function robotMessages(trouves) {
  const cle = JSON.stringify(trouves);
  if (cle === robotListe) return;
  robotListe = cle;
  $('robot-trouves').replaceChildren(...trouves.map((t, n) => {
    const bloc = el('div', 'robot-objet');
    bloc.append(el('b', '', t.nom));
    if (t.lu) { bloc.append(el('code', '', t.reponse), el('span', '', t.recit)); return bloc; }
    const f = el('form'), champ = el('input'), ok = el('button', '', 'OK'), retour = el('span', 'robot-retour');
    champ.type = 'text'; champ.maxLength = 12; champ.placeholder = 'Réponse'; ok.type = 'submit';
    f.append(champ, ok);
    f.onsubmit = async e => {
      e.preventDefault();
      try {
        const r = await action('robot', { objet: n, reponse: champ.value });
        if (r.juste) { toast('Message décodé', 'Vous gagnez un indice gratuit (bouton Indice).', 'ok'); robotAfficher(r); }
        else retour.textContent = 'Ce n\'est pas ça. Aucune pénalité, réessayez.';
      } catch (err) { retour.textContent = 'Serveur injoignable, réessayez.'; }
    };
    bloc.append(el('span', '', t.consigne), el('code', '', t.code), el('small', '', t.aide), f, retour);
    return bloc;
  }));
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
