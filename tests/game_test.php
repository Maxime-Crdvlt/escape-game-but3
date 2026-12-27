<?php
/* Test de la logique du jeu (site/src/game.php) sur une base temporaire. Aucun serveur ni broker nécessaire.
   Usage : php tests/game_test.php */

$dbFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'lerna_test_' . getmypid() . '.sqlite';
putenv('LERNA_DB=' . $dbFile);
putenv('LERNA_CODES=fixes');   // les tests connaissent les réponses ; les codes variables sont testés à part
require __DIR__ . '/../site/src/game.php';

$fails = 0;
function check(string $name, bool $ok, string $detail = ''): void {
    global $fails;
    echo ($ok ? '  OK     ' : '  ECHEC  ') . $name . ($ok ? '' : "  -> $detail") . "\n";
    if (!$ok) $fails++;
}
echo "Test de la logique du jeu\n";

/* ---- Départ ---- */
game_reset('test');
check('phase de départ : attente', game_phase() === 'attente', game_phase());
check('jauge à 0 avant la connexion', game_leak() === 0);
check('alarme éteinte au départ', game_outputs()[TOPIC_ALARME] === 'OFF');
check('pas de chrono avant la partie', game_restant() === null);

game_login();
check('phase jeu après login', game_phase() === 'jeu' && game_step() === S_LOGIN, game_phase());
check('le chrono part de 30 min', abs(game_restant() - 1800) <= 2, (string) game_restant());

/* ---- Pénalités et temps ---- */
game_penalty(5);
check('pénalité ajoutée à la jauge', game_leak() === 5, (string) game_leak());
state_set('start', time() - 900);
check('jauge à 55 % après 15 min + 5 de pénalité', game_leak() === 55, (string) game_leak());
state_set('start', time());
state_del('penalty');

/* ---- Double authentification ---- */
$code = game_2fa_code();
check('le code 2FA a 6 chiffres', preg_match('/^\d{6}$/', $code) === 1, $code);
check('le code 2FA actuel est accepté', game_2fa_valide($code));
check('le code est accepté avec des espaces', game_2fa_valide(substr($code, 0, 3) . ' ' . substr($code, 3)));
check('le code de la fenêtre précédente est encore accepté', game_2fa_valide(game_2fa_code(time() - 30)));
check('un code vieux de 2 minutes est refusé', !game_2fa_valide(game_2fa_code(time() - 120)));
check('un mauvais code est refusé', !game_2fa_valide($code === '000000' ? '111111' : '000000'));
check('le code change d\'une fenêtre à l\'autre', game_2fa_code(1000000) !== game_2fa_code(1000030));

/* ---- Indices ---- */
game_unlock(S_2FA);
$niveaux = count(indices()[S_2FA]);
$h1 = game_hint();
check('un indice coûte 5 %', $h1['texte'] !== null && $h1['niveau'] === 1 && game_leak() >= 5, json_encode($h1));
game_hint(); $h3 = game_hint();
check('le 3e indice est le dernier', $h3['niveau'] === $niveaux, json_encode($h3));
$h4 = game_hint();
check('plus d\'indice au-delà', $h4['texte'] === null);
check('les indices sont comptés', (int) state_get('indices') === $niveaux, (string) state_get('indices'));
state_del('penalty');

/* ---- Les étapes ne redescendent pas ---- */
game_unlock(S_IP);
game_unlock(S_2FA);
check('une étape ne redescend pas', game_step() === S_IP, (string) game_step());
check('boutons serveur sans effet avant le pivot', game_button('serveur4') === 'ignore');

/* ---- Redémarrage des serveurs ---- */
game_unlock(S_PIVOT);
state_set('ordre', 'routeur,bd,archives,web');   // ordre fixé pour le test (en vrai il est tiré au hasard)
check('message "Serveurs 0/4" envoyé à la carte', game_outputs()[TOPIC_MSG] === 'Serveurs 0/4', game_outputs()[TOPIC_MSG]);
check('mauvais serveur en premier : refusé', game_button('serveur1') === 'serveur-faux' && game_leak() === PENALITE_ERREUR, (string) game_leak());
check('routeur (serveur4) en premier', game_button('serveur4') === 'serveur-ok');
check('progression envoyée à la carte', game_outputs()[TOPIC_MSG] === 'Serveurs 1/4');
check('une erreur au milieu remet tout à zéro', game_button('serveur1') === 'serveur-faux' && game_serveurs_redemarres() === []);
foreach (['serveur4', 'serveur3', 'serveur2'] as $b) game_button($b);
check('3 bons serveurs de suite : pas encore fini', game_step() === S_PIVOT && count(game_serveurs_redemarres()) === 3);
check('4e serveur : étape suivante', game_button('serveur1') === 'serveurs-ok' && game_step() === S_SERVEURS, (string) game_step());
check('le message de la carte disparaît', game_outputs()[TOPIC_MSG] === '');
check('boutons serveur sans effet ensuite', game_button('serveur2') === 'ignore' && game_step() === S_SERVEURS);
state_del('penalty');

/* ---- Alarme et kill switch ---- */
check('bouton arrêt ignoré avant l\'alarme', game_button('arret') === 'ignore' && game_phase() === 'jeu');
game_unlock(S_ALARME);
check('phase alarme à l\'étape 8', game_phase() === 'alarme', game_phase());
check('alarme allumée', game_outputs()[TOPIC_ALARME] === 'ON');
check('bouton démarrage ignoré pendant la partie', game_button('demarrage') === 'ignore' && game_phase() === 'alarme');
$avant = game_leak();
check('arrêt refusé tant que le script n\'est pas réparé (+3 %)', game_button('arret') === 'refuse' && game_phase() === 'alarme' && game_leak() === $avant + PENALITE_ERREUR, (string) game_leak());
game_unlock(S_SCRIPT);
check('arrêt accepté une fois le script réparé : victoire', game_button('arret') === 'victoire' && game_phase() === 'victoire');
$figee = game_leak();
state_set('start', time() - 1700);
check('jauge figée après victoire', game_leak() === $figee, game_leak() . ' au lieu de ' . $figee);
check('alarme éteinte après victoire', game_outputs()[TOPIC_ALARME] === 'OFF');
check('état publié : victoire', game_outputs()[TOPIC_ETAT] === 'victoire');
$s = game_stats();
check('statistiques de fin cohérentes', $s['jauge'] === $figee && $s['indices'] === $niveaux && $s['grade'] !== '' && $s['temps'] >= 0, json_encode($s));
check('bouton démarrage après victoire : nouvelle partie', game_button('demarrage') === 'reset' && game_phase() === 'attente' && game_step() === 0);
state_set('tel_deverrouille', '1'); game_reset('test'); game_login(); game_set_step(S_SCRIPT); game_victory('test'); game_button('demarrage');
check('la remise à zéro efface tout', game_leak() === 0 && game_serveurs_redemarres() === [] && (int) state_get('indices', '0') === 0 && state_get('tel_deverrouille') === null);

/* ---- Défaite ---- */
game_login();
state_set('start', time() - DUREE_PARTIE - 10);
check('jauge à 100 % : défaite', game_leak() === 100 && game_phase() === 'defaite', game_phase());
check('alarme allumée en cas de défaite', game_outputs()[TOPIC_ALARME] === 'ON');
check('bouton arrêt ne sauve pas une défaite', game_button('arret') === 'ignore' && game_phase() === 'defaite');
game_tick(); game_tick();
$n = count(array_filter(events_last(100), fn($e) => $e['type'] === 'defaite'));
check('défaite notée une seule fois dans le journal', $n === 1, (string) $n);
check('grade de défaite', game_stats()['grade'] === 'Mission échouée');
check('bouton démarrage après défaite : nouvelle partie', game_button('demarrage') === 'reset' && game_phase() === 'attente');

/* ---- Game Master ---- */
game_login();
check('rab : +5 min', game_rab() && game_duree() === DUREE_PARTIE + 300);
game_rab(); game_rab();
check('rab limité à 15 min', !game_rab() && game_duree() === DUREE_PARTIE + RAB_MAX, (string) game_duree());
state_set('start', time() - 900);
check('le rab ralentit la jauge', game_leak() < 50, (string) game_leak());
game_set_step(S_SERVEURS);
check('étape forcée par le game master', game_step() === S_SERVEURS);
game_set_step(99);
check('étape forcée bornée', game_step() === S_SCRIPT);
game_victory('test');
check('victoire forcée par le game master', game_phase() === 'victoire');

/* ---- Ordre de redémarrage aléatoire et journal de la baie ---- */
$ordres = [];
for ($i = 0; $i < 60; $i++) { game_reset('test'); game_login(); $ordres[implode(',', ordre_redemarrage())] = true; }
check('l\'ordre est tiré au hasard (5 possibilités, le routeur toujours en premier)', count($ordres) >= 4 && count(array_filter(array_keys($ordres), fn($o) => !str_starts_with($o, 'routeur,'))) === 0, count($ordres) . ' ordres');
check('chaque ordre contient les 4 serveurs', count(array_filter(array_keys($ordres), fn($o) => count(array_unique(explode(',', $o))) !== 4)) === 0);
$ok = true;
foreach (array_keys($ordres) as $o) {
    state_set('ordre', $o); $pos = array_flip(explode(',', $o));
    foreach (dependances() as [$de, $vers]) if ($pos[$vers] > $pos[$de]) $ok = false;
}
check('les dépendances de la carte respectent toujours l\'ordre', $ok);
$premier = array_key_first($ordres);
state_set('ordre', 'routeur,archives,web,bd'); game_set_step(S_PIVOT);
check('dépendances : web dépend de archives, bd dépend de web', in_array(['web', 'archives'], dependances(), true) && in_array(['bd', 'web'], dependances(), true));
game_button('serveur3');   // BD avant son tour
$j = baie_journal();
check('le journal de la baie explique ce qui manque', str_contains(end($j)['texte'], 'SRV-BD dépend de') && str_contains(end($j)['texte'], 'SRV-WEB') && end($j)['type'] === 'erreur', json_encode(end($j)));
game_button('serveur4'); game_button('serveur2'); game_button('serveur1'); $r = game_button('serveur3');
check('séquence dans un ordre aléatoire valide', $r === 'serveurs-ok' && game_step() === S_SERVEURS, $r . ' / étape ' . game_step());
check('les erreurs sont comptées séparément des indices', (int) state_get('erreurs') === 1 && (int) state_get('indices', '0') === 0);
check('le bouton d\'un serveur est mémorisé', bouton_du_serveur('routeur') === '4' && bouton_du_serveur('web') === '1');
check('jamais un simple balayage des boutons de A3 à A0', (function () use ($ordres) {
    foreach (array_keys($ordres) as $o) { $b = array_map('bouton_du_serveur', explode(',', $o)); if ($b === ['4', '3', '2', '1']) return false; }
    return true;
})());

/* ---- Historique des parties ---- */
game_reset('test');
$avant = (int) db()->query('SELECT COUNT(*) FROM parties')->fetchColumn();
game_login(); game_reset('test');
check('un abandon de quelques secondes n\'entre pas dans l\'historique', (int) db()->query('SELECT COUNT(*) FROM parties')->fetchColumn() === $avant);

game_login(); state_set('start', time() - 1000);
game_unlock(S_2FA); game_penalty(PENALITE_ERREUR, 'test'); game_hint();
game_set_step(S_SCRIPT); game_victory('test');
$h = game_historique(1)[0];
check('une victoire est archivée', $h['issue'] === 'victoire' && $h['duree'] >= 1000 && $h['duree'] < 1010 && $h['indices'] === 1 && $h['erreurs'] === 1, json_encode($h));
check('le détail par objectif est conservé', isset($h['etapes'][S_2FA]) && $h['indices_detail'][S_2FA] === 1, json_encode([$h['etapes'], $h['indices_detail']]));
$n = (int) db()->query('SELECT COUNT(*) FROM parties')->fetchColumn();
game_victory('encore'); game_reset('test');
check('une partie n\'est archivée qu\'une fois', (int) db()->query('SELECT COUNT(*) FROM parties')->fetchColumn() === $n);
check('l\'historique survit à la remise à zéro', game_phase() === 'attente' && $n > $avant);

game_login(); state_set('start', time() - DUREE_PARTIE - 5); game_tick();
check('une défaite est archivée', game_historique(1)[0]['issue'] === 'defaite');
game_reset('test');
game_login(); state_set('start', time() - 300); game_set_step(S_PIVOT); game_reset('test');
$h = game_historique(1)[0];
check('un abandon notable est archivé avec l\'objectif atteint', $h['issue'] === 'abandon' && $h['objectif'] === S_PIVOT && $h['duree'] >= 300, json_encode($h));

db()->exec('DELETE FROM parties');
foreach ([600, 900, 1200] as $d) db()->prepare("INSERT INTO parties (debut, fin, issue, duree, jauge, indices, erreurs, penalites, rab, objectif) VALUES (1, 2, 'victoire', ?, 40, 2, 3, 6, 0, 10)")->execute([$d]);
db()->exec("INSERT INTO parties (debut, fin, issue, duree, jauge, indices, erreurs, penalites, rab, objectif) VALUES (1, 2, 'defaite', 1800, 100, 5, 9, 20, 0, 6)");
check('classement : 1er, 2e et dernier', game_classement(500)['rang'] === 1 && game_classement(1000)['rang'] === 3 && game_classement(2000)['rang'] === 4 && game_classement(500)['total'] === 3);
$r = game_resume_historique();
check('résumé de l\'historique', $r['parties'] === 4 && $r['victoires'] === 3 && $r['defaites'] === 1 && $r['meilleur'] === 600 && $r['moyenne'] === 900, json_encode($r));
game_reset('test');

/* ---- Clé USB ---- */
game_reset('test');
$lecteur = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'lerna_usb_' . getmypid() . DIRECTORY_SEPARATOR;
$autre = $lecteur . 'autre' . DIRECTORY_SEPARATOR;
mkdir($autre, 0777, true);
check('un lecteur sans urgence.sh n\'est pas la clé', detecter_cle_usb([$autre])['detectee'] === false);
check('aucun lecteur : pas de clé', detecter_cle_usb([])['detectee'] === false);
file_put_contents($lecteur . 'urgence.sh', "# test\n");
$usb = detecter_cle_usb([$autre, $lecteur]);
check('la clé est trouvée même si un autre lecteur passe avant', $usb['detectee'] === true && $usb['lecteur'] === rtrim($lecteur, '\\/'), json_encode($usb));
state_set('usb_forcee', '1');
check('le game master peut simuler la clé', detecter_cle_usb([])['detectee'] === true);
game_reset('test');
check('la remise à zéro retire la clé simulée', detecter_cle_usb([])['detectee'] === false);
@unlink($lecteur . 'urgence.sh'); @rmdir($autre); @rmdir($lecteur);

/* ---- Vidéos et pause du chrono ---- */
game_reset('test');
check('aucune vidéo avant la partie', game_video_due() === null);
game_login();
check('aucune vidéo avant la double authentification', game_video_due() === null);
game_unlock(S_2FA);
check('après le code 2FA, la première vidéo est due', game_video_due() === 'prevention-1', (string) game_video_due());
state_set('start', time() - 180);
$avant = game_leak();
check('on ne peut pas démarrer une vidéo pas encore due', game_video_debut('prevention-4') === false);
check('la vidéo démarre et met le jeu en pause', game_video_debut('prevention-1') && game_en_pause());
state_set('pause_debut', time() - 36);
check('la jauge et le chrono sont figés pendant la pause', game_leak() === $avant - 2 && abs(game_restant() - (1800 - 144)) <= 2, game_leak() . ' / ' . game_restant());
check('la vidéo vue est notée et la pause close', game_video_fin('prevention-1') && !game_en_pause() && game_video_due() === null);
check('le temps de la vidéo est déduit', abs(game_temps_ecoule() - 144) <= 2, (string) game_temps_ecoule());
check('une vidéo ne se rejoue pas pour regagner du temps', game_video_debut('prevention-1') === false);
game_unlock(S_PIVOT); game_video_debut('prevention-2');
state_set('pause_debut', time() - 500);
check('une fenêtre fermée ne bloque pas le chrono (pause limitée)', !game_en_pause() && game_pause_courante() === VIDEO_PAUSE_MAX);
game_video_fin('prevention-2');
game_set_step(S_ALARME);
check('les vidéos des objectifs sautés ne sont pas rejouées', game_video_due() === null, (string) game_video_due());
game_unlock(S_SCRIPT);
check('la sirène sonne avant la vidéo', game_outputs()[TOPIC_ALARME] === 'ON');
game_video_debut('prevention-6');
check('la sirène se tait pendant la vidéo', game_outputs()[TOPIC_ALARME] === 'OFF');
game_victory('test');
check('après la victoire, la dernière vidéo suit', game_video_due() === 'prevention-6' && game_video_fin('prevention-6') && game_video_due() === 'prevention-7');
game_reset('test');
check('la remise à zéro oublie les vidéos vues', game_videos_vues() === [] && !game_en_pause());
check('chaque vidéo a un titre et trois points', count(array_filter(videos(), fn($v) => $v['titre'] !== '' && count($v['points']) === 3)) === 8);

/* ---- Messages du Game Master ---- */
game_reset('test');
check('pas de message au départ', game_message() === null);
check('un message vide est refusé', game_message_envoyer("   \n ") === false && game_message() === null);
game_message_envoyer("Regardez\nle cadre " . str_repeat('é', 300));
$m = game_message();
check('message sur une ligne, limité à 200 caractères', str_starts_with($m['texte'], 'Regardez le cadre é') && preg_match_all('/./u', $m['texte']) === MESSAGE_MAX && $m['n'] > 0, json_encode($m));
game_reset('test');
check('la remise à zéro efface le message', game_message() === null);

/* ---- Avis des joueurs ---- */
$avis = ['plaisir' => 5, 'difficulte' => 3, 'appris' => 4, 'bloque' => 5, 'commentaire' => '=SOMME(A1) "super"; top'];
check('pas d\'avis avant la fin de la partie', game_avis_ajouter($avis) !== null);
game_login(); game_victory('test');
check('avis enregistré après la fin', game_avis_ajouter($avis) === null);
check('une note hors de 1 à 5 est refusée', game_avis_ajouter(['plaisir' => 9] + $avis) !== null && game_avis_ajouter(['appris' => 0] + $avis) !== null);
game_avis_ajouter(['plaisir' => 4, 'bloque' => 99, 'commentaire' => ''] + $avis);
$r = game_avis_resume();
check('moyennes et épreuve la plus bloquante', $r['nb'] === 2 && $r['plaisir'] === 4.5 && $r['difficulte'] === 3.0 && $r['bloque']['nb'] === 1 && $r['bloque']['objectif'] === objectifs()[5] && count($r['commentaires']) === 1, json_encode($r));
$csv = game_avis_csv();
check('CSV des avis : pas de formule ni de colonne en trop', str_contains($csv, "\"'=SOMME(A1) 'super', top\"") && substr_count(explode("\n", $csv)[1], ';') === 6, $csv);
for ($i = 0; $i < 20; $i++) game_avis_ajouter($avis);
check('nombre d\'avis limité par partie', game_avis_resume()['nb'] === AVIS_MAX_PAR_PARTIE, (string) game_avis_resume()['nb']);
check('une leçon par objectif', array_keys(lecons()) === array_keys(objectifs()));
game_reset('test');

/* ---- Mode court (JPO) ---- */
game_reset('test');
state_set('option_mode', 'court');
check('mode court : 15 min', game_mode() === 'court' && game_duree() === DUREE_COURTE);
game_login(); game_unlock(S_2FA); game_unlock(S_IP);
check('le relais est résolu tout seul, avec un message aux joueurs', game_step() === S_PIVOT && str_contains(game_message()['texte'] ?? '', 'relais'), game_step() . ' ' . json_encode(game_message()));
check('la vidéo de l\'objectif sauté n\'est pas montrée', in_array('prevention-2', game_videos_vues(), true));
game_unlock(S_SERVEURS);
check('les deux questions SQL sont sautées : on arrive au coffre', game_step() === S_AUTH, (string) game_step());
state_set('option_mode', 'normal');
check('changer le réglage ne change pas la partie en cours', game_mode() === 'court');
game_reset('test');
check('la partie suivante reprend le réglage', game_mode() === 'normal' && game_duree() === DUREE_PARTIE);
game_login(); game_unlock(S_2FA); game_unlock(S_IP);
check('en mode normal rien n\'est sauté', game_step() === S_IP);

/* ---- Formules au choix ---- */
game_reset('test');
state_del('option_mode');
check('sans choix, la formule conseillée est Normal', game_mode() === 'normal' && game_duree() === DUREE_PARTIE);
check('les joueurs peuvent choisir Expert : 25 min', game_choisir_formule('expert') === null && game_mode() === 'expert' && game_duree() === DUREE_EXPERT);
check('une formule inconnue est refusée', game_choisir_formule('facile') !== null && game_mode() === 'expert');
game_login();
check('plus de changement une fois la partie commencée', game_choisir_formule('court') !== null && game_mode() === 'expert');
game_unlock(S_2FA); game_unlock(S_IP);
check('en Expert rien n\'est sauté', game_step() === S_IP);
game_reset('test');
check('la partie suivante repart sur Normal', game_mode() === 'normal');
state_set('option_mode', 'court');
check('le Game Master peut imposer une formule', game_choisir_formule('expert') !== null && game_mode() === 'court');
state_set('option_mode', 'normal');
game_login(); game_unlock(S_2FA);

/* ---- Nom d'équipe et palmarès ---- */
check('pas de nom d\'équipe avant la victoire', game_nommer_equipe('Les Zéros') !== null);
game_victory('test');
check('un nom vide est refusé', game_nommer_equipe('   ') !== null);
check('l\'équipe gagnante entre au palmarès de son mode', game_nommer_equipe("Les Zéros\nJour " . str_repeat('x', 60)) === null
    && preg_match_all('/./u', game_palmares('normal')[0]['equipe'] ?? '') === 30 && game_palmares('court') === [], json_encode(game_palmares('normal')));
game_reset('test');

/* ---- Codes variables ---- */
putenv('LERNA_CODES');   // on les réactive
state_del('codes', 'option_codes');
$c = codes();
check('les codes sont tirés dans les listes prévues', count(array_filter(array_keys($c), fn($k) => in_array($c[$k], CODES_POSSIBLES[$k], true))) === 5, json_encode($c));
check('ils ne changent pas pendant la partie', codes() === $c);
$vus = [];
for ($i = 0; $i < 30; $i++) { game_reset('test'); $vus[json_encode(codes())] = true; }
check('ils changent d\'une partie à l\'autre', count($vus) > 5, (string) count($vus));
state_set('option_codes', 'fixes');
check('le Game Master peut les figer', codes() === CODES_REFERENCE);
state_del('option_codes', 'codes', 'option_mode');
putenv('LERNA_CODES=fixes');

/* ---- Robot des gaines (mission bonus) ---- */
function robot_chemin(array $de, array $vers): array {
    $dist = robot_distances($vers);
    $pas = [];
    [$x, $y] = $de;
    while ([$x, $y] !== $vers) {
        foreach (ROBOT_SENS as $sens => [$dx, $dy]) {
            $n = ($x + $dx) . ',' . ($y + $dy);
            if (isset($dist[$n]) && $dist[$n] < $dist["$x,$y"]) { $pas[] = $sens; $x += $dx; $y += $dy; break; }
        }
    }
    return $pas;
}
$gaines = 0;
foreach (ROBOT_PLAN as $ligne) $gaines += strlen($ligne) - substr_count($ligne, '#');
check('plan : lignes de même longueur', count(array_unique(array_map('strlen', ROBOT_PLAN))) === 1);
check('toutes les gaines sont reliées au départ', count(robot_distances(robot_depart())) === $gaines, count(robot_distances(robot_depart())) . " / $gaines");
check('assez de cachettes pour les objets', count(robot_cachettes()) >= count(ROBOT_OBJETS), (string) count(robot_cachettes()));
game_reset('test');
state_set('option_mode', 'normal');
check('robot indisponible avant la connexion', robot_indisponible() !== null);
game_login(); game_unlock(S_2FA);
check('fenêtre fermée : les boutons ne pilotent pas le robot', game_button('serveur4') === 'ignore' && game_outputs()[TOPIC_ROBOT] === 'OFF');
robot_present();
check('un mur arrête le robot', game_button('serveur1') === 'robot : mur' && robot_etat()['y'] === 1);
check('bouton 4 : le robot avance à droite', game_button('serveur4') === 'robot : avance' && robot_etat()['x'] === 2);
$s = game_outputs();
check('la carte reçoit le signal et l\'écran l\'affiche', (bool) preg_match('/^\d+,\d+,D$/', $s[TOPIC_ROBOT]) && str_starts_with($s[TOPIC_MSG], 'Signal ') && strlen($s[TOPIC_MSG]) === 16, json_encode($s));
$vue = robot_vue();
check('la page ne reçoit que les cases éclairées', count($vue['vues']) <= 25 && !array_key_exists('objets', $vue));
$penalite = (int) state_get('penalty', '0');
foreach (robot_etat()['objets'] as $objet) {
    $e = robot_etat();
    robot_present();
    foreach (robot_chemin([$e['x'], $e['y']], $objet) as $sens) robot_deplacer($sens);
}
check('les 3 objets peuvent être retrouvés', count(robot_vue()['trouves']) === 3 && robot_signal(robot_etat()) === 0, json_encode(robot_etat()));
check('retrouver un objet ne suffit pas : il faut le décoder', state_get('indices_offerts') === null);
$t = robot_vue()['trouves'];
check('messages en binaire, hexadécimal et César, sans la réponse', array_column($t, 'code') === ['00101010', '52 45 4C 41 49 53', 'YHULWH'] && !isset($t[0]['reponse']) && !isset($t[0]['recit']), json_encode($t));
check('une mauvaise réponse est refusée sans pénalité', !robot_decoder(0, '43') && !robot_decoder(9, '42') && (int) state_get('penalty', '0') === $penalite);
check('chaque message décodé offre un indice', robot_decoder(0, ' 42 ') && robot_decoder(1, 'relais') && robot_decoder(2, 'Vérité') && (int) state_get('indices_offerts', '0') === 3);
check('un message ne rapporte qu\'une fois', !robot_decoder(0, '42') && (int) state_get('indices_offerts', '0') === 3);
check('la suite de l\'histoire apparaît une fois décodé', robot_vue()['trouves'][2]['recit'] !== '' && robot_vue()['trouves'][2]['reponse'] === 'VERITE');
putenv('LERNA_CODES');
$justes = 0;
for ($i = 0; $i < 50; $i++) { $c = robot_codes(); if (strlen(robot_message($c, 0)['code']) === 8 && bindec(robot_message($c, 0)['code']) === $c[0] && hex2bin(str_replace(' ', '', robot_message($c, 1)['code'])) === $c[1] && preg_match('/^[A-Z]+$/', robot_message($c, 2)['code'])) $justes++; }
putenv('LERNA_CODES=fixes');
check('les messages tirés au sort se décodent toujours', $justes === 50, (string) $justes);
check('plus rien à chercher', robot_deplacer('haut') === 'fini');
$h = game_hint();
check('un indice offert ne coûte rien', $h['offert'] === true && (int) state_get('penalty', '0') === $penalite && (int) state_get('indices_offerts', '0') === 2, json_encode($h));
state_set('indices_offerts', '0');
$h = game_hint();
check('sans indice offert, il coûte 5 %', $h['offert'] === false && (int) state_get('penalty', '0') === $penalite + COUT_INDICE);
game_unlock(S_PIVOT);
check('pendant le redémarrage, les boutons vont à la baie', robot_indisponible() !== null && !str_starts_with(game_button('serveur1'), 'robot'));
game_reset('test');
check('la nouvelle partie remet le robot à zéro', state_get('robot') === null && state_get('indices_offerts') === null);

/* ---- Épilogue : le choix de l'équipe ---- */
db()->exec('DELETE FROM parties');
game_reset('test');
game_login(); state_set('start', time() - 600); game_set_step(S_SCRIPT);
check('pas de vote avant la victoire', !epilogue_ouvert() && epilogue_appui('effacer') === 'refuse');
game_victory('test');
check('le vote attend la fin des vidéos', game_video_due() !== null && !epilogue_ouvert());
while (($id = game_video_due()) !== null) game_video_fin($id);
check('le vote s\'ouvre ensuite', epilogue_ouvert() && !isset(epilogue_vue()['suite']));
check('un choix inconnu est refusé', epilogue_appui('rien') === 'refuse');
check('premier appui sur le bouton 2 : on vise', game_button('serveur2') === 'choix : vise' && epilogue_vue()['vise'] === 'effacer');
check('un double appui involontaire ne confirme pas', game_button('serveur2') === 'choix : vise' && state_get('choix_final') === null);
check('changer d\'avis est possible', game_button('serveur3') === 'choix : vise' && epilogue_vue()['vise'] === 'controle');
state_set('choix_vise', json_encode(['id' => 'controle', 't' => microtime(true) - EPILOGUE_CONFIRMER - 1]));
check('un appui trop ancien est oublié', epilogue_vue()['vise'] === null && game_button('serveur3') === 'choix : vise');
state_set('choix_vise', json_encode(['id' => 'controle', 't' => microtime(true) - 2]));
check('second appui : la décision est prise', game_button('serveur3') === 'choix : choisi' && epilogue_vue()['choix'] === 'controle' && epilogue_vue()['suite'] !== '');
check('elle est définitive et gardée dans l\'historique', game_button('serveur1') === 'ignore' && game_historique(1)[0]['choix'] === 'controle' && epilogue_repartition() === ['relancer' => 0, 'effacer' => 0, 'controle' => 1, 'presse' => 0], json_encode(epilogue_repartition()));
check('chaque choix a un pour, un contre, une suite et un repère', count(array_filter(choix_final(), fn($c) => count(array_filter($c)) === 5)) === 4);
game_reset('test');
check('la nouvelle partie oublie le vote', state_get('choix_final') === null && epilogue_repartition()['controle'] === 1);

/* ---- Où les équipes bloquent ---- */
db()->exec('DELETE FROM parties');
$ajout = db()->prepare("INSERT INTO parties (debut, fin, issue, duree, jauge, indices, erreurs, penalites, rab, objectif, etapes, indices_detail, mode) VALUES (1, 2, ?, 900, 40, 2, 0, 0, 0, ?, ?, ?, ?)");
$ajout->execute(['victoire', 10, '{"1":0,"2":100,"3":200,"4":200,"5":500}', '{"2":1}', 'normal']);
$ajout->execute(['defaite', 3, '{"1":0,"2":200,"3":600}', '{"2":2,"3":1}', 'expert']);
$ajout->execute(['victoire', 10, '{"1":0,"2":9,"3":10}', '{}', 'court']);
$a = game_analyse();
check('analyse : la formule Découverte est mise de côté', $a['parties'] === 2);
check('temps médian par objectif', $a['lignes'][1]['mediane'] === 150 && $a['lignes'][2]['mediane'] === 250 && $a['lignes'][2]['mesures'] === 2, json_encode($a['lignes']));
check('un objectif sauté par le Game Master n\'est pas compté', $a['lignes'][3]['mediane'] === null && $a['lignes'][4]['mediane'] === 300);
check('indices par partie et arrêts', $a['lignes'][2]['indices'] === 1.5 && $a['lignes'][3]['arrets'] === 1 && $a['lignes'][0]['mediane'] === null);
check('les durées prévues font 30 minutes', array_sum(DUREES_PREVUES) === 30 && count(DUREES_PREVUES) === count(objectifs()));
db()->exec('DELETE FROM parties');

/* ---- Journal ---- */
check('journal rempli', count(events_last(100)) > 10);
check('le journal est limité à 500 lignes', (function () { for ($i = 0; $i < 520; $i++) event_add('bruit'); return count(events_last(1000)) <= 500; })());

@unlink($dbFile); @unlink($dbFile . '-wal'); @unlink($dbFile . '-shm');
echo $fails === 0 ? "\nTout est bon.\n" : "\n$fails test(s) en échec.\n";
exit($fails === 0 ? 0 : 1);
