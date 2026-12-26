/* Vidéos de briefing et de prévention.
   Le serveur dit laquelle doit passer (S.video) et met le chrono en pause pendant sa lecture.
   Tant que le fichier n'est pas tourné, on affiche à la place les points à retenir. */
const VIDEO_ATTENTE = 10;   // secondes avant de pouvoir continuer une vidéo de prévention
let videoActive = null, videoMinuteur = null;

function afficherVideo(v, { libelle = 'Continuer', attente = VIDEO_ATTENTE, continuer }) {
  fermerVideo();
  videoActive = v.id;
  const fond = el('div'); fond.id = 'video';
  const boite = el('div', 'video-boite');
  boite.appendChild(el('h2', '', v.titre));

  let lecteur = null;
  if (v.src) {
    lecteur = el('video'); lecteur.src = v.src; lecteur.controls = true; lecteur.playsInline = true;
    if (v.sous_titres) {
      const piste = el('track'); piste.kind = 'subtitles'; piste.srclang = 'fr'; piste.src = v.sous_titres; piste.default = true;
      lecteur.appendChild(piste);
    }
    boite.appendChild(lecteur);
  } else {
    const carte = el('div', 'video-carte');
    carte.appendChild(el('p', 'video-bientot', 'Vidéo à venir. À retenir :'));
    const liste = el('ul');
    for (const point of v.points) liste.appendChild(el('li', '', point));
    carte.appendChild(liste);
    boite.appendChild(carte);
  }

  const bouton = el('button', 'video-bouton');
  let reste = attente;
  const activer = () => { clearInterval(videoMinuteur); bouton.disabled = false; bouton.textContent = libelle; bouton.focus(); };
  if (reste > 0) {
    bouton.disabled = true; bouton.textContent = libelle + ' (' + reste + ')';
    videoMinuteur = setInterval(() => { if (--reste <= 0) activer(); else bouton.textContent = libelle + ' (' + reste + ')'; }, 1000);
    lecteur?.addEventListener('ended', activer);
  } else bouton.textContent = libelle;
  bouton.onclick = continuer;
  boite.appendChild(bouton);

  fond.appendChild(boite);
  document.body.appendChild(fond);
  document.activeElement?.blur();
  lecteur?.play().catch(() => { /* lecture automatique refusée : le joueur clique sur lecture */ });
}

function fermerVideo() {
  clearInterval(videoMinuteur);
  videoActive = null;
  $('video')?.remove();
}

/* Pendant une vidéo, le clavier ne doit rien taper dans le terminal caché derrière. */
window.addEventListener('keydown', e => {
  if (videoActive && e.target.className !== 'video-bouton' && e.key !== 'Tab') { e.preventDefault(); e.stopPropagation(); }
}, true);

/** Appelée à chaque nouvel état reçu du serveur. */
function majVideo(v) {
  if (videoActive === 'intro') return;
  if (!v) { if (videoActive) fermerVideo(); return; }
  if (videoActive === v.id) return;
  afficherVideo(v, {
    continuer: async () => {
      try {
        const d = await action('video_fin', { id: v.id });
        fermerVideo();
        appliquerEtat(d);
      } catch (e) { toast('Erreur', 'Serveur injoignable.', 'alerte'); }
    },
  });
  action('video_debut', { id: v.id }).then(appliquerEtat).catch(() => { });
}

/** Le bouton « Voir le briefing » de l'écran de connexion (le chrono n'a pas encore démarré). */
function majIntro(v) {
  const b = $('btn-briefing');
  if (!b || !v) return;
  b.style.display = 'inline-block';
  b.onclick = () => afficherVideo(v, { libelle: v.src ? 'Passer' : 'Fermer', attente: 0, continuer: () => { fermerVideo(); $('win-password').focus(); } });
}
