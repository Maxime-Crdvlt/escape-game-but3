/* icones.js - les icônes du poste de Kovac, dessinées à la main en SVG : même grille de 48, mêmes aplats, même trait.
   dessin('nom') renvoie un élément prêt à placer. */
const TRAIT = 'stroke="#15202b" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"';
const DESSINS = {
  terminal: `<rect x="4" y="8" width="40" height="32" rx="2" fill="#1d252d" ${TRAIT}/><path d="M4 15h40" ${TRAIT}/><rect x="4" y="8" width="40" height="7" fill="#c9d1d9" ${TRAIT}/><path d="M11 22l6 5-6 5M22 33h10" stroke="#5ee07a" stroke-width="3" fill="none"/>`,
  mail: `<rect x="4" y="11" width="40" height="28" fill="#f4f1ea" ${TRAIT}/><path d="M4 12l20 16 20-16" fill="none" ${TRAIT}/><path d="M4 38l15-14M44 38l-15-14" fill="none" ${TRAIT}/>`,
  dossier: `<path d="M4 10h14l4 5h22v25H4z" fill="#d9a132" ${TRAIT}/><path d="M4 19h40v21H4z" fill="#f2c14e" ${TRAIT}/>`,
  reseau: `<path d="M24 17v10M11 33v-6h26v6" fill="none" stroke="#dfe7ef" stroke-width="2.5"/><rect x="16" y="6" width="16" height="12" fill="#4a90d9" ${TRAIT}/><rect x="4" y="31" width="14" height="11" fill="#4a90d9" ${TRAIT}/><rect x="30" y="31" width="14" height="11" fill="#4a90d9" ${TRAIT}/>`,
  baie: `<rect x="9" y="4" width="30" height="40" fill="#4a5663" ${TRAIT}/><path d="M13 10h22v8H13zM13 20h22v8H13zM13 30h22v8H13z" fill="#c9d1d9" ${TRAIT}/><path d="M17 14h9M17 24h9M17 34h9" stroke="#15202b" stroke-width="2"/><circle cx="31" cy="14" r="1.8" fill="#1f9d45"/><circle cx="31" cy="24" r="1.8" fill="#1f9d45"/><circle cx="31" cy="34" r="1.8" fill="#d23b2f"/>`,
  coffre: `<rect x="6" y="7" width="36" height="32" fill="#8c99a6" ${TRAIT}/><path d="M11 39v4M37 39v4" ${TRAIT}/><rect x="11" y="12" width="26" height="22" fill="#b9c3cd" ${TRAIT}/><circle cx="22" cy="23" r="7" fill="#f4f1ea" ${TRAIT}/><path d="M22 23l4-4M32 19v8" ${TRAIT}/>`,
  script: `<path d="M10 4h20l9 9v31H10z" fill="#f4f1ea" ${TRAIT}/><path d="M30 4v9h9" fill="none" ${TRAIT}/><path d="M20 21l-5 6 5 6M28 21l5 6-5 6" fill="none" stroke="#c2452d" stroke-width="3"/>`,
  photos: `<rect x="5" y="9" width="38" height="30" fill="#f4f1ea" ${TRAIT}/><rect x="9" y="13" width="30" height="22" fill="#8ecae6"/><circle cx="31" cy="19" r="3.5" fill="#f2c14e"/><path d="M9 35l10-12 8 9 5-5 7 8z" fill="#3c7a52"/><rect x="9" y="13" width="30" height="22" fill="none" ${TRAIT}/>`,
  web: `<circle cx="24" cy="24" r="19" fill="#4a90d9" ${TRAIT}/><ellipse cx="24" cy="24" rx="8.5" ry="19" fill="none" stroke="#f4f1ea" stroke-width="2"/><path d="M6 18h36M6 30h36M24 5v38" stroke="#f4f1ea" stroke-width="2"/><circle cx="24" cy="24" r="19" fill="none" ${TRAIT}/>`,
  corbeille: `<path d="M11 14h26l-3 29H14z" fill="#c9d1d9" ${TRAIT}/><path d="M8 14h32M18 14V8h12v6M19 20l1 17M29 20l-1 17" fill="none" ${TRAIT}/>`,
  pdf: `<path d="M10 4h20l9 9v31H10z" fill="#f4f1ea" ${TRAIT}/><path d="M30 4v9h9" fill="none" ${TRAIT}/><rect x="7" y="24" width="27" height="13" fill="#c2452d" ${TRAIT}/><text x="20.5" y="34" text-anchor="middle" font-family="Arial,sans-serif" font-weight="bold" font-size="10" fill="#fff">PDF</text>`,
  calc: `<rect x="10" y="4" width="28" height="40" rx="2" fill="#4a5663" ${TRAIT}/><rect x="14" y="9" width="20" height="9" fill="#cfe8d2" ${TRAIT}/><path d="M15 24h4M22 24h4M29 24h4M15 31h4M22 31h4M29 31h4M15 38h4M22 38h4M29 38h4" stroke="#f4f1ea" stroke-width="3"/>`,
  fichier: `<path d="M10 4h20l9 9v31H10z" fill="#f4f1ea" ${TRAIT}/><path d="M30 4v9h9M16 22h16M16 28h16M16 34h10" fill="none" ${TRAIT}/>`,
  alerte: `<path d="M24 6l20 36H4z" fill="#f2c14e" ${TRAIT}/><path d="M24 19v11M24 35v1" stroke="#15202b" stroke-width="4" stroke-linecap="round"/>`,
  usb: `<rect x="17" y="4" width="14" height="11" fill="#c9d1d9" ${TRAIT}/><path d="M21 8v3M27 8v3" ${TRAIT}/><rect x="12" y="15" width="24" height="29" rx="3" fill="#4a5663" ${TRAIT}/>`,
  robot: `<rect x="10" y="16" width="28" height="20" rx="3" fill="#c9d1d9" ${TRAIT}/><circle cx="19" cy="25" r="3.5" fill="#f2a03d" ${TRAIT}/><circle cx="29" cy="25" r="3.5" fill="#f2a03d" ${TRAIT}/><path d="M24 16V9M16 36v6M32 36v6M11 42h10M27 42h10" fill="none" ${TRAIT}/><circle cx="24" cy="8" r="2.5" fill="#e5534b" ${TRAIT}/>`,
  cadenas: `<path d="M16 22v-7a8 8 0 0 1 16 0v7" fill="none" stroke="#f4f1ea" stroke-width="5"/><rect x="10" y="21" width="28" height="22" fill="#f2c14e" ${TRAIT}/><path d="M24 29v6" ${TRAIT}/>`,
};

function dessin(nom, classe = 'dessin') {
  const boite = document.createElement('span');
  boite.className = classe;
  boite.innerHTML = `<svg viewBox="0 0 48 48" aria-hidden="true">${DESSINS[nom] || DESSINS.fichier}</svg>`;
  return boite;
}
