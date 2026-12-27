/* L'épilogue : après la victoire, l'équipe décide ce que devient L.E.R.N.A., avec les 4 boutons de la baie ou à la souris.
   Un premier appui vise, un second confirme. Appelé par ecranDeFin() dans app.js. */
let epilogueTermine = false;   // l'équipe a lu la suite, ou a passé le choix

function epilogueAFaire(d) {
  return !!d.epilogue && !epilogueTermine && (d.epilogue.ouvert || !!d.epilogue.choix);
}

function epilogueFermer() {
  epilogueTermine = true;
  ecranDeFin(S);
}

function dessinerEpilogue(boite, e) {
  boite.classList.add('epilogue');
  if (e.choix) { dessinerSuite(boite, e); return; }
  boite.append(el('h2', '', 'Que faire de L.E.R.N.A. ?'), el('p', 'ep-intro', e.intro));
  e.options.forEach((o, i) => {
    const vise = e.vise === o.id;
    const b = el('button', 'ep-option' + (vise ? ' vise' : '')); b.type = 'button';
    const texte = el('span', 'ep-texte');
    texte.append(el('b', '', o.titre), el('span', '', 'Pour : ' + o.pour), el('span', '', 'Contre : ' + o.contre));
    if (vise) texte.append(el('span', 'ep-confirmer', 'Appuyez encore sur le bouton ' + (i + 1) + ' pour confirmer'));
    b.append(el('span', 'ep-num', String(i + 1)), texte);
    b.onclick = async () => { try { appliquerEtat(await action('choix', { id: o.id })); } catch (err) { /* serveur momentanément injoignable */ } };
    boite.appendChild(b);
  });
  boite.append(el('p', 'ep-aide', 'Il n\'y a pas de bonne réponse. Votez avec les boutons 1 à 4 de la baie : deux appuis sur le même bouton.'));
  const passer = el('button', 'ep-passer', 'Passer'); passer.onclick = epilogueFermer;
  boite.appendChild(passer);
}

function dessinerSuite(boite, e) {
  const total = Object.values(e.repartition).reduce((a, b) => a + b, 0);
  const memes = e.repartition[e.choix] || 0;
  boite.append(el('h2', '', e.titre), el('p', 'ep-suite', e.suite), el('p', 'ep-repere', 'Dans la vraie vie : ' + e.repere));
  if (total > 1) {
    boite.append(el('p', '', memes === 1 ? 'Vous êtes la première équipe à faire ce choix. Les autres :' : memes + ' équipes sur ' + total + ' ont fait ce choix.'));
    const t = el('table');
    for (const o of e.options) {
      const l = t.insertRow(); if (o.id === e.choix) l.className = 'vise';
      l.insertCell().textContent = o.titre;
      l.insertCell().textContent = Math.round(100 * (e.repartition[o.id] || 0) / total) + ' %';
    }
    boite.appendChild(t);
  }
  const suite = el('button', '', 'Voir votre résultat'); suite.onclick = epilogueFermer;
  boite.appendChild(suite);
}
