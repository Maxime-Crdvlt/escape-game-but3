/* L'ambiance sonore : un bourdonnement grave et un battement qui accélère avec la jauge.
   Tout est fabriqué par le navigateur (Web Audio), sans aucun fichier son. Le bouton de la barre des tâches règle le volume. */
const SON_NOMS = ['coupé', 'faible', 'normal'];
const SON_VOLUMES = [0, 0.3, 1];
let sonNiveau = 1, sonCtx = null, sonFond = null, sonMinuteur = null;

/** Appelée à l'ouverture du bureau. */
function sonInit() {
  sonNiveau = SON_VOLUMES[memo.lire('lerna_son', 1)] === undefined ? 1 : memo.lire('lerna_son', 1);
  const b = $('btn-son');
  const nommer = () => { b.textContent = 'Son : ' + SON_NOMS[sonNiveau]; };
  nommer();
  b.onclick = () => {
    sonNiveau = (sonNiveau + 1) % SON_NOMS.length;
    memo.ecrire('lerna_son', sonNiveau);
    nommer(); sonReveiller(); sonRegler(); sonNote(660, 0, .15);
  };
  /* Un navigateur n'autorise le son qu'après un geste de l'utilisateur. */
  for (const e of ['pointerdown', 'keydown']) document.addEventListener(e, sonReveiller, { once: true });
}

function sonReveiller() {
  if (sonCtx) { sonCtx.resume(); return; }
  if (!window.AudioContext) return;
  sonCtx = new AudioContext();
  sonFond = sonCtx.createGain(); sonFond.gain.value = 0;
  const filtre = sonCtx.createBiquadFilter(); filtre.type = 'lowpass'; filtre.frequency.value = 260;
  for (const f of [82, 82.6, 123]) {   // deux notes presque égales : le son ondule lentement
    const o = sonCtx.createOscillator(); o.type = 'sawtooth'; o.frequency.value = f;
    o.connect(filtre); o.start();
  }
  filtre.connect(sonFond).connect(sonCtx.destination);
  sonRegler(); sonBattre();
}

/** L'ambiance ne joue que pendant une partie, et se tait pendant les vidéos. */
const sonActif = () => bureauOuvert && !S.pause && (S.phase === 'jeu' || S.phase === 'alarme');

function sonRegler() {
  if (sonCtx) sonFond.gain.setTargetAtTime(sonActif() ? 0.05 * SON_VOLUMES[sonNiveau] : 0, sonCtx.currentTime, 0.5);
}

/** Une note courte qui s'éteint. */
function sonNote(frequence, dans = 0, duree = 0.2, volume = 0.12, type = 'triangle') {
  if (!sonCtx || !SON_VOLUMES[sonNiveau]) return;
  const t = sonCtx.currentTime + dans, o = sonCtx.createOscillator(), g = sonCtx.createGain();
  o.type = type; o.frequency.value = frequence;
  g.gain.setValueAtTime(volume * SON_VOLUMES[sonNiveau], t);
  g.gain.exponentialRampToValueAtTime(0.0001, t + duree);
  o.connect(g).connect(sonCtx.destination);
  o.start(t); o.stop(t + duree);
}

/** Le battement : toutes les 1,8 s au début, deux fois plus vite quand la jauge est presque pleine. */
function sonBattre() {
  clearTimeout(sonMinuteur);
  if (sonActif()) { sonNote(95, 0, .16, .3, 'sine'); sonNote(75, .2, .2, .22, 'sine'); }
  sonMinuteur = setTimeout(sonBattre, S.phase === 'alarme' ? 800 : 1800 - 9 * (S.leak || 0));
}

/** Appelée à chaque nouvel état : une réussite monte, une erreur descend. */
function sonEtat(avant, d) {
  sonRegler();
  if (avant.step >= 0 && d.step > avant.step) { sonNote(523, 0, .2); sonNote(784, .14, .35); }
  else if (d.step === avant.step && d.leak - avant.leak >= 3) { sonNote(196, 0, .2); sonNote(147, .16, .35); }
}
