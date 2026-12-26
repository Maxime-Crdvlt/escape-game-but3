/* debrief.js - sous l'écran de fin : ce que chaque épreuve apprend, puis un questionnaire anonyme pour les joueurs.
   Les réponses arrivent sur la page Game Master (moyennes, export CSV). Appelé par ecranDeFin() dans app.js. */
function ajouterDebrief(boite, d) {
  const boutons = el('div', 'debrief-boutons');
  const bLecons = el('button', '', 'Ce que vous avez appris');
  const bAvis = el('button', '', 'Donner votre avis');
  boutons.append(bLecons, bAvis);

  const lecons = el('div', 'debrief-lecons');
  for (const l of d.lecons || []) {
    const ligne = el('div', 'lecon');
    ligne.append(el('b', '', l.titre), el('span', '', l.texte));
    lecons.appendChild(ligne);
  }
  if (!lecons.children.length) bLecons.style.display = 'none';

  const avis = formulaireAvis(d.epreuves || {});
  const montrer = (panneau) => {
    const ouvrir = panneau.style.display !== 'block';
    lecons.style.display = 'none'; avis.style.display = 'none';
    if (ouvrir) panneau.style.display = 'block';
  };
  bLecons.onclick = () => montrer(lecons);
  bAvis.onclick = () => montrer(avis);
  if (d.phase === 'victoire') boite.appendChild(formulaireEquipe());
  boite.append(boutons, lecons, avis);
}

function formulaireEquipe() {
  const f = el('form', 'debrief-equipe');
  const nom = el('input'); nom.type = 'text'; nom.maxLength = 30; nom.placeholder = 'Nom de votre équipe';
  const ok = el('button', '', 'Entrer au palmarès'); ok.type = 'submit';
  const retour = el('div', 'retour');
  f.append(nom, ok, retour);
  f.onsubmit = async (e) => {
    e.preventDefault();
    try {
      const r = await action('equipe', { nom: nom.value });
      if (r.erreur) { retour.textContent = r.erreur; return; }
      retour.textContent = 'Votre équipe est au palmarès (visible sur l\'écran d\'équipe).';
      nom.disabled = ok.disabled = true;
    } catch (err) { retour.textContent = 'Serveur injoignable, réessayez.'; }
  };
  return f;
}

function formulaireAvis(epreuves) {
  const f = el('form', 'debrief-avis');
  f.appendChild(el('p', '', 'Anonyme, 20 secondes. Chaque joueur peut répondre à son tour.'));
  const choix = {};
  for (const [cle, question, bas, haut] of [
    ['plaisir', 'Vous êtes-vous amusé ?', 'pas du tout', 'beaucoup'],
    ['difficulte', 'La difficulté ?', 'trop facile', 'trop dure'],
    ['appris', 'Avez-vous appris quelque chose ?', 'rien', 'beaucoup'],
  ]) {
    const ligne = el('div', 'question');
    ligne.appendChild(el('span', 'q', question));
    const notes = el('span', 'notes');
    notes.appendChild(el('small', '', bas));
    for (let n = 1; n <= 5; n++) {
      const b = el('button', '', String(n));
      b.type = 'button';
      b.onclick = () => { choix[cle] = n; [...notes.querySelectorAll('button')].forEach(x => x.classList.toggle('choisi', x === b)); };
      notes.appendChild(b);
    }
    notes.appendChild(el('small', '', haut));
    ligne.appendChild(notes);
    f.appendChild(ligne);
  }
  const bloque = el('select');
  for (const [valeur, texte] of [[-1, 'Aucune en particulier'], ...Object.entries(epreuves)]) {
    const o = el('option', '', texte); o.value = valeur; bloque.appendChild(o);
  }
  const ligneBloque = el('label', 'question'); ligneBloque.append(el('span', 'q', 'L\'épreuve qui vous a le plus bloqué ?'), bloque);
  const texte = el('input'); texte.type = 'text'; texte.maxLength = 200; texte.placeholder = 'Une remarque ? (facultatif, sans votre nom)';
  const envoyer = el('button', 'envoyer', 'Envoyer mon avis'); envoyer.type = 'submit';
  const retour = el('div', 'retour');
  f.append(ligneBloque, texte, envoyer, retour);

  f.onsubmit = async (e) => {
    e.preventDefault();
    if (!choix.plaisir || !choix.difficulte || !choix.appris) { retour.textContent = 'Répondez aux trois notes avant d\'envoyer.'; return; }
    envoyer.disabled = true;
    try {
      const r = await action('avis', { ...choix, bloque: Number(bloque.value), commentaire: texte.value });
      if (r.erreur) { retour.textContent = r.erreur; return; }
      retour.textContent = 'Merci ! Joueur suivant, à vous.';
      for (const k in choix) delete choix[k];
      f.querySelectorAll('.choisi').forEach(b => b.classList.remove('choisi'));
      texte.value = ''; bloque.value = '-1';
    } catch (err) {
      retour.textContent = 'Serveur injoignable, réessayez.';
    } finally {
      envoyer.disabled = false;
    }
  };
  return f;
}
