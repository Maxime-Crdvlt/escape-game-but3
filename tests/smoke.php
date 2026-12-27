<?php
/* Test de fumée : joue toute la partie contre le site (terminal, applications du bureau, téléphone, boutons simulés).
   Usage :  php tests/smoke.php [url]      (le serveur doit tourner, voir site/README.md)
   Par défaut l'URL est http://127.0.0.1:8000. Code de sortie 0 si tout passe, 1 sinon.
   Attention : il remet la partie à zéro au début et à la fin, déclenche brièvement l'alarme de la vraie carte,
   et efface de l'historique les parties qu'il a lui-même créées. */

require __DIR__ . '/../site/src/scenario.php';

$racine = rtrim($argv[1] ?? 'http://127.0.0.1:8000', '/');
$pin = getenv('LERNA_GM_PIN') ?: 'lerna';
$fails = 0;

function post(string $url, array $data): array {
    $ctx = stream_context_create(['http' => [
        'method' => 'POST', 'header' => "Content-Type: application/json\r\n",
        'content' => json_encode($data), 'ignore_errors' => true, 'timeout' => 10,
    ]]);
    $body = @file_get_contents($url, false, $ctx);
    $data = json_decode((string) $body, true);
    if (!is_array($data)) { fwrite(STDERR, "Réponse invalide de $url (serveur lancé ?) : " . substr((string) $body, 0, 200) . "\n"); exit(1); }
    return $data;
}
function lire(string $url): array {
    global $pin;
    $data = json_decode((string) @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 10, 'header' => "X-GM-Pin: $pin\r\n"]])), true);
    if (!is_array($data)) { fwrite(STDERR, "Réponse invalide de $url\n"); exit(1); }
    return $data;
}
function call(string $command): array { global $racine; return post("$racine/api.php", ['command' => $command]); }
function act(string $action, array $extra = []): array { global $racine; return post("$racine/api.php", ['action' => $action] + $extra); }
function gm(string $action, array $extra = []): array { global $racine, $pin; return post("$racine/gm.php", ['action' => $action, 'pin' => $pin] + $extra); }
function tel(string $pinTel): array { global $racine; return post("$racine/telephone.php", ['pin' => $pinTel]); }

function check(string $name, bool $ok, string $detail = ''): void {
    global $fails;
    echo ($ok ? '  OK     ' : '  ECHEC  ') . $name . ($ok ? '' : "  -> $detail") . "\n";
    if (!$ok) $fails++;
}
function ok(array $r): bool { return ($r['status'] ?? '') === 'success-msg'; }

echo "Test de la partie complète sur $racine\n";
$dernierId = (int) (lire("$racine/gm.php?historique=1")['parties'][0]['id'] ?? 0);

/* On joue d'abord avec les réponses fixes et la durée normale ; les réglages du Game Master sont remis à la fin. */
call('reset');
$reglages = lire("$racine/gm.php")['options'];
gm('options', ['codes' => 'fixes', 'mode' => 'normal']);

echo "\n-- Départ --\n";
$r = call('reset');
check('reset de départ', ($r['reset'] ?? false) === true);
$r = call('aide');
check('aide avant connexion', str_contains($r['message'], 'login'), $r['message']);
$r = call('show logs');
check('show logs refusé avant connexion', $r['status'] === 'error-msg' && str_contains($r['message'], 'verrouillée'), $r['message']);
check('le briefing est donné dès le départ', $r['mission']['n'] === 1 && str_contains($r['mission']['piste'], 'cadre photo'), json_encode($r['mission'] ?? null));
$r = call('indice');
check('un indice est possible dès le départ (cadre photo) et coûte 5 %', str_contains($r['message'], 'cadre photo') && $r['leak'] >= 5 && $r['leak'] <= 6, $r['message']);
$r = call('login mauvais');
check('mauvais mot de passe refusé', $r['status'] === 'error-msg' && $r['pass_ok'] === false, $r['message']);

echo "\n-- Double authentification --\n";
$r = call('LOGIN Max2018');
check('login Max2018 : mot de passe accepté mais pas encore connecté', ok($r) && $r['pass_ok'] === true && $r['logged'] === false, $r['message']);
$r = call('show logs');
check('le terminal reste verrouillé sans le code', $r['status'] === 'error-msg' && str_contains($r['message'], '2fa'), $r['message']);
$t = tel('1234');
check('téléphone : mauvais PIN refusé', ($t['ok'] ?? true) === false && ($t['essais_restants'] ?? -1) === 2, json_encode($t));
$t = tel(PIN_TELEPHONE);
check('téléphone : bon PIN, code à 6 chiffres', ($t['ok'] ?? false) === true && preg_match('/^\d{6}$/', $t['code'] ?? '') === 1 && count($t['sms']) >= 2, json_encode($t));
$base = call('__state')['leak'];
$r = call('2fa 000000');
check('mauvais code 2FA refusé (+3 %)', $r['status'] === 'error-msg' && $r['logged'] === false && $r['leak'] - $base === 3, $r['message'] . ' / ' . $r['leak']);
$r = call('2fa ' . $t['code']);
check('bon code 2FA : connecté', ok($r) && $r['logged'] === true && $r['step'] === S_2FA, $r['message']);

echo "\n-- Vidéos et synchronisation --\n";
$r = act('etat');
check('après le 2FA, la première vidéo de prévention est demandée', ($r['video']['id'] ?? '') === 'prevention-1' && count($r['video']['points']) === 3, json_encode($r['video'] ?? null));
$r = act('video_debut', ['id' => 'prevention-1']);
check('la vidéo met le chrono en pause', ($r['ok'] ?? false) === true && ($r['pause'] ?? false) === true);
$r = act('video_fin', ['id' => 'prevention-1']);
check('après la vidéo, le chrono repart', ($r['ok'] ?? false) === true && $r['pause'] === false && $r['video'] === null, json_encode($r['video'] ?? null));
$r = act('etat');
$r2 = act('etat', ['v' => $r['v']]);
check('rien de neuf : la synchronisation répond en quelques octets', ($r2['inchange'] ?? false) === true && !isset($r2['leak']), json_encode($r2));
$r = act('coffre_injecter', ['fichier' => 'urgence.sh']);
check('une clé branchée trop tôt ne permet pas de sauter à l\'alarme', isset($r['erreur']), json_encode($r));
$r = act('coffre_code', ['code' => '4117']);
check('le coffre reste verrouillé avant l\'enquête', isset($r['erreur']), json_encode($r));


echo "\n-- Documentation, messagerie, photos --\n";
$r = act('documents');
$titres = array_column($r['documents'], 'titre');
check('documents : guide du terminal, procédure et rapport T3 sont là', !array_diff(['Guide_du_terminal.txt', 'Procedure_incident.pdf', 'Rapport_T3.pdf'], $titres), implode(', ', $titres));
check('documents : le guide réseau n\'est pas encore débloqué', !in_array('Guide_reseau.txt', $titres, true));
check('documents : la corbeille contient le fichier piégé', count(array_filter($r['documents'], fn($d) => $d['dossier'] === 'Corbeille' && str_contains($d['titre'], '.pdf.exe'))) === 1);
check('photos : le tableau blanc est visible, pas encore la baie', count(array_filter($r['photos'], fn($p) => $p['id'] === 'tableau')) === 1 && count(array_filter($r['photos'], fn($p) => $p['id'] === 'baie')) === 0);
$r = act('mails');
check('messagerie : le mail d\'accueil de la DSI est arrivé', count(array_filter($r['mails'], fn($m) => str_contains($m['sujet'], 'Bienvenue'))) === 1, json_encode(array_column($r['mails'], 'sujet')));

echo "\n-- Réseau --\n";
$r = call('show logs');
check('show logs montre l\'IP suspecte', str_contains($r['message'], '192.168.1.42'), $r['message']);
$r = call('scan');
check('scan verrouillé avant cibler', $r['status'] === 'error-msg', $r['message']);
$r = act('reseau');
check('carte réseau verrouillée avant cibler', isset($r['erreur']), json_encode($r));
$base = $r['leak'] ?? call('__state')['leak'];
$r = call('cibler 10.0.0.1');
check('mauvaise IP : +3 % de fuite', $r['status'] === 'error-msg' && $r['leak'] - $base === 3, json_encode($r['leak']));
$r = call('cibler 192.168.1.42');
check('cibler la bonne IP', ok($r) && $r['step'] === S_IP, $r['message']);
$r = act('documents');
check('le guide réseau est débloqué', in_array('Guide_reseau.txt', array_column($r['documents'], 'titre'), true));
$r = call('scan');
check('scan : SRV-ARCHIVES avec son port inconnu, et le switch', str_contains($r['message'], '192.168.1.17') && str_contains($r['message'], '4444') && str_contains($r['message'], 'SW-CORE'), $r['message']);
$r = call('netstat');
check('netstat : connexion vers le pirate', str_contains($r['message'], '192.168.1.42:4444'), $r['message']);
$r = act('reseau');
check('carte réseau : 9 équipements, 8 câbles, 5 flux, pas de dépendances', count($r['hotes'] ?? []) === 9 && count($r['liens'] ?? []) === 8 && count($r['flux'] ?? []) === 5 && ($r['dependances'] ?? null) === [], json_encode(array_map('count', array_filter($r, 'is_array'))));
$r = act('cli', ['hote' => 'archives', 'ligne' => 'show ports']);
check('CLI : SRV-ARCHIVES liste ses ports', str_contains($r['sortie'], '445') && str_contains($r['sortie'], '4444'), $r['sortie'] ?? '');
$base = $r['leak'];
$r = act('cli', ['hote' => 'web', 'ligne' => 'close 443']);
check('CLI : fermer un port légitime coûte 3 %', str_contains($r['sortie'], 'inventaire') && $r['leak'] - $base === 3, $r['sortie']);
$r = call('bloquer 192.168.1.10 443');
check('terminal : mauvais blocage refusé', $r['status'] === 'error-msg', $r['message']);
$r = call('bloquer srv-archives 4444');
check('terminal : bloquer le relais (par son nom)', ok($r) && $r['step'] === S_PIVOT, $r['message']);
$r = act('reseau');
check('carte réseau : tunnel coupé, 5 dépendances visibles, serveurs corrompus', count($r['dependances']) === 5 && count($r['flux']) === 4 && count(array_filter($r['hotes'], fn($h) => $h['corrompu'])) === 4, json_encode($r['dependances'] ?? null));

echo "\n-- Baie serveurs (boutons physiques simulés, ordre aléatoire) --\n";
$r = act('mails');
check('messagerie : le mail de Lefebvre est arrivé', count(array_filter($r['mails'], fn($m) => str_contains($m['sujet'], 'Rappel : redémarrer'))) === 1);
$r = act('documents');
check('photos : la baie est maintenant visible', count(array_filter($r['photos'], fn($p) => $p['id'] === 'baie')) === 1);
$r = call('bd');
check('bd refusée avant les serveurs', $r['status'] === 'error-msg', $r['message']);
$etat = lire("$racine/gm.php");
$ordre = $etat['ordre'];
check('la partie a un ordre de redémarrage : le routeur d\'abord, jamais A3 A2 A1 A0', count($ordre) === 4 && $ordre[0]['id'] === 'routeur' && array_column($ordre, 'bouton') !== ['4', '3', '2', '1'], json_encode(array_column($ordre, 'bouton')));
$baie = act('baie');
check('baie : 4 serveurs hors ligne, numérotés de 1 à 4', count($baie['serveurs']) === 4 && array_column($baie['serveurs'], 'bouton') === ['1', '2', '3', '4'] && !array_filter($baie['serveurs'], fn($s) => $s['en_ligne']));
$base = $etat['leak'];
$r = gm('bouton', ['nom' => 'serveur' . $ordre[1]['bouton']]);   // le deuxième avant le premier
check('mauvais serveur en premier : séquence annulée, +3 %', $r['serveurs'] === [] && $r['leak'] - $base >= 3, json_encode($r['serveurs']));
$baie = act('baie');
$derniere = end($baie['journal']);
check('baie : le journal explique l\'erreur', $derniere['type'] === 'erreur' && str_contains($derniere['texte'], 'dépend de') && str_contains($derniere['texte'], 'ROUTEUR-DGSI'), json_encode($derniere));
for ($i = 0; $i < 3; $i++) $r = gm('bouton', ['nom' => 'serveur' . $ordre[$i]['bouton']]);
check('3 serveurs bien redémarrés, dans l\'ordre tiré', $r['serveurs'] === array_slice(array_column($ordre, 'id'), 0, 3) && $r['step'] === S_PIVOT, json_encode($r['serveurs']));
$baie = act('baie');
check('baie : 3 serveurs en ligne', count(array_filter($baie['serveurs'], fn($s) => $s['en_ligne'])) === 3 && $baie['termine'] === false);
$r = gm('bouton', ['nom' => 'serveur' . $ordre[3]['bouton']]);
check('4e serveur : on passe à la base de données', $r['step'] === S_SERVEURS, (string) $r['step']);

echo "\n-- Base de données --\n";
$r = act('documents');
check('le guide SQL est débloqué', in_array('Guide_SQL.txt', array_column($r['documents'], 'titre'), true));
$r = call('bd');
check('bd décrit les tables', str_contains($r['message'], 'personnel') && str_contains($r['message'], 'habilitations'), $r['message']);
$r = call("sql SELECT nom FROM personnel WHERE departement = 'ZERO-JOUR'");
check('sql : une requête simple marche', $r['status'] === 'sys-msg' && str_contains($r['message'], 'A. KOVAC') && str_contains($r['message'], '2 lignes'), $r['message']);
$r = call('sql DELETE FROM personnel');
check('sql : seule la lecture est permise', $r['status'] === 'error-msg' && str_contains($r['message'], 'SELECT'), $r['message']);
$r = call('sql SELECT * FROM inconnue');
check('sql : une erreur est expliquée', $r['status'] === 'error-msg' && str_contains($r['message'], 'ERREUR SQL'), $r['message']);
$r = call("sql SELECT p.id, p.nom FROM personnel p JOIN ouvertures o ON o.personnel_id = p.id WHERE o.fichier LIKE '%.exe'");
check('sql : la jointure trouve le suspect', str_contains($r['message'], '5002') && str_contains($r['message'], 'L. MARTIN'), $r['message']);
$r = call('auth 4117');
check('auth avant suspect refusé', $r['status'] === 'error-msg', $r['message']);
$r = call('suspect 1042');
check('mauvais suspect refusé', $r['status'] === 'error-msg', $r['message']);
$r = call('suspect 5002');
check('bon suspect', ok($r) && $r['step'] === S_SUSPECT, $r['message']);
$r = call("sql SELECT p.id, p.nom FROM personnel p JOIN habilitations h ON h.personnel_id = p.id WHERE h.droit = 'URGENCE_PHYSIQUE' AND p.departement = 'ZERO-JOUR'");
check('sql : le superviseur est unique', str_contains($r['message'], '4117') && str_contains($r['message'], '1 ligne'), $r['message']);
$r = call('auth 3588');
check('mauvais superviseur refusé (le directeur n\'est pas de ZERO-JOUR)', $r['status'] === 'error-msg', $r['message']);
$r = call('auth 4117');
check('bon superviseur', ok($r) && $r['step'] === S_AUTH, $r['message']);

echo "\n-- Alarme et code à trous --\n";
$r = act('script');
check('éditeur verrouillé avant le script d\'urgence', isset($r['erreur']), json_encode($r));
$r = call('run urgence.sh');
check('run urgence.sh ne permet plus de sauter le coffre', $r['status'] === 'error-msg' && $r['step'] === S_AUTH && str_contains($r['message'], 'Coffre'), $r['message']);
$r = act('coffre_code', ['code' => '4117']);
check('le code ouvre le coffre', ($r['ok'] ?? false) === true && ($r['coffre'] ?? '') === 'OUVERT', json_encode($r['message'] ?? $r));
if (!$r['usb']['detectee']) {
    $r = act('coffre_injecter', ['fichier' => 'urgence.sh']);
    check('sans la clé USB, impossible de charger le script', isset($r['erreur']), json_encode($r));
    gm('usb');   // le game master simule la clé
}
$r = act('coffre_injecter', ['fichier' => 'urgence.sh']);
check('le script chargé depuis la clé déclenche l\'alarme', ($r['ok'] ?? false) === true && $r['phase'] === 'alarme' && $r['step'] === S_ALARME, json_encode($r['message'] ?? $r));
$r = act('documents');
check('le guide Python est débloqué', in_array('Guide_Python.txt', array_column($r['documents'], 'titre'), true));
$r = act('script');
check('éditeur : 12 trous et une banque de mots', count($r['lignes'] ?? []) > 25 && str_contains(implode("\n", $r['lignes']), '{12}') && in_array('kill', $r['banque'] ?? []), json_encode($r));
$base = $r['leak'] ?? call('__state')['leak'];
$r = gm('bouton', ['nom' => 'arret']);
check('arrêt refusé tant que le script est corrompu (+3 %)', $r['phase'] === 'alarme' && $r['step'] === S_ALARME && $r['leak'] - $base >= 3, json_encode([$r['phase'], $r['step']]));
$bonnes = ['4117', '4444', '==', 'False', '!=', '0', 'for', 'and', 'kill', '+', '>=', 'OFF'];
$fausses = $bonnes; $fausses[4] = '==';
$base = call('__state')['leak'];
$r = act('script_verifier', ['reponses' => $fausses]);
check('script : un trou faux est signalé, +3 %', $r['ok'] === false && $r['trous'][5] === false && $r['trous'][1] === true && $r['leak'] - $base === 3, json_encode($r['trous'] ?? $r));
$bonnes[11] = '"OFF"';
$r = act('script_verifier', ['reponses' => $bonnes]);
check('script : tous les trous justes (guillemets tolérés)', $r['ok'] === true && $r['step'] === S_SCRIPT, json_encode($r['trous'] ?? $r));

echo "\n-- Victoire et historique --\n";
$r = gm('bouton', ['nom' => 'arret']);
check('bouton arrêt : victoire', $r['phase'] === 'victoire', $r['phase']);
$r = call('__state');
check('l\'état annonce la victoire avec les statistiques et le rang', $r['phase'] === 'victoire' && isset($r['stats']['grade']) && $r['stats']['indices'] === 1 && $r['stats']['erreurs'] >= 7 && $r['stats']['rang'] >= 1, json_encode($r['stats'] ?? $r));
$r = call('show logs');
check('partie terminée : plus de commandes de jeu', str_contains($r['message'], 'terminée'), $r['message']);
$h = lire("$racine/gm.php?historique=1");
$p = $h['parties'][0] ?? [];
check('l\'historique a enregistré la partie (victoire, indices, erreurs, étapes)', ($p['id'] ?? 0) > $dernierId && $p['issue'] === 'victoire' && $p['indices'] === 1 && $p['erreurs'] >= 7 && count($p['etapes']) >= 9, json_encode($p));
check('le résumé de l\'historique est cohérent', $h['resume']['parties'] >= 1 && $h['resume']['victoires'] >= 1 && $h['resume']['meilleur'] !== null, json_encode($h['resume']));
$csv = (string) file_get_contents("$racine/gm.php?export=csv", false, stream_context_create(['http' => ['header' => "X-GM-Pin: $pin\r\n"]]));
check('l\'export CSV contient la partie', str_contains($csv, 'victoire') && str_contains($csv, 'duree_s'));

echo "\n-- Épilogue --\n";
$r = call('__state');
check('le vote attend la fin des vidéos', $r['epilogue']['ouvert'] === false && $r['video'] !== null, json_encode($r['epilogue'] ?? $r));
for ($i = 0; $i < 9 && $r['video']; $i++) $r = act('video_fin', ['id' => $r['video']['id']]);
check('le vote s\'ouvre avec 4 choix', $r['epilogue']['ouvert'] === true && count($r['epilogue']['options']) === 4 && !isset($r['epilogue']['suite']), json_encode($r['epilogue']));
gm('bouton', ['nom' => 'serveur3']);
$r = call('__state');
check('un appui sur le bouton 3 vise le troisième choix', $r['epilogue']['vise'] === $r['epilogue']['options'][2]['id'] && $r['epilogue']['choix'] === null, json_encode($r['epilogue']));
usleep(800000);
$r = act('choix', ['id' => $r['epilogue']['vise']]);
check('le second appui confirme et raconte la suite', ($r['resultat'] ?? '') === 'choisi' && $r['epilogue']['suite'] !== '' && array_sum($r['epilogue']['repartition']) >= 1, json_encode($r['epilogue'] ?? $r));
$h = lire("$racine/gm.php?historique=1");
check('le Game Master voit la décision et l\'analyse', $h['parties'][0]['choix'] === 'controle' && count($h['analyse']['lignes']) === 10 && count($h['choix']) === 4, json_encode($h['choix'] ?? null));

echo "\n-- Débrief, avis et messages --\n";
$r = call('__state');
check('débrief : les 10 leçons après une victoire', count($r['lecons'] ?? []) === 10 && $r['lecons'][5]['texte'] !== '', json_encode($r['lecons'] ?? null));
$nb = lire("$racine/gm.php?historique=1")['avis']['nb'];
$r = act('avis', ['plaisir' => 5, 'difficulte' => 3, 'appris' => 4, 'bloque' => 5, 'commentaire' => 'test automatique']);
check('avis des joueurs enregistré', ($r['ok'] ?? false) === true, json_encode($r));
$h = lire("$racine/gm.php?historique=1");
check('le Game Master voit l\'avis', $h['avis']['nb'] === $nb + 1 && in_array('test automatique', $h['avis']['commentaires'], true), json_encode($h['avis']));
$csv = (string) file_get_contents("$racine/gm.php?export=avis", false, stream_context_create(['http' => ['header' => "X-GM-Pin: $pin\r\n"]]));
check('export CSV des avis', str_contains($csv, 'test automatique') && str_contains($csv, 'plaisir_1a5'));
gm('message', ['texte' => 'Bravo à tous']);
check('le message du Game Master arrive chez les joueurs', (call('__state')['message_gm']['texte'] ?? '') === 'Bravo à tous');

echo "\n-- Page Game Master sans le code --\n";
$anonyme = json_decode((string) file_get_contents("$racine/gm.php"), true);
check('sans code : la phase seulement, ni ordre des serveurs ni journal', ($anonyme['verrouille'] ?? false) === true && array_keys($anonyme) === ['phase', 'verrouille'], json_encode($anonyme));
$h = json_decode((string) file_get_contents("$racine/gm.php?historique=1"), true);
check('sans code : pas d\'historique', !isset($h['parties']), json_encode($h));
$csv = (string) file_get_contents("$racine/gm.php?export=csv");
check('sans code : pas d\'export', !str_contains($csv, 'duree_s'), substr($csv, 0, 80));
$csv = (string) file_get_contents("$racine/gm.php?export=avis");
check('sans code : pas d\'export des avis', !str_contains($csv, 'plaisir_1a5'), substr($csv, 0, 80));
$r = post("$racine/gm.php", ['action' => 'message', 'texte' => 'pirate', 'pin' => 'faux']);
check('sans code : pas de message aux joueurs', isset($r['error']), json_encode($r));

echo "\n-- Mode court avec codes variables --\n";
call('reset');
gm('options', ['codes' => 'variables', 'mode' => 'court']);
$r = call('login max2018');
check('mode court : 15 min au chrono', ($r['mode'] ?? '') === 'court' && $r['restant'] > 890 && $r['restant'] <= 900, json_encode([$r['mode'] ?? null, $r['restant']]));
$g = lire("$racine/gm.php");
$codes = $g['reponses'];
$t = tel((string) $codes['PIN du téléphone']);
check('le téléphone s\'ouvre avec le PIN de la partie', ($t['ok'] ?? false) === true, json_encode($t));
call('2fa ' . ($t['code'] ?? ''));
$r = gm('options', ['mode' => 'normal']);
check('réglages refusés pendant une partie', isset($r['error']), json_encode($r));
$r = call('show logs');
check('le journal montre l\'IP de la partie', str_contains($r['message'], $codes['IP du pirate']), $r['message']);
$r = call('cibler ' . $codes['IP du pirate']);
check('IP bloquée : le relais est sauté', $r['step'] === S_PIVOT, json_encode([$r['step'], $r['message']]));
foreach (lire("$racine/gm.php")['ordre'] as $s) $r = gm('bouton', ['nom' => 'serveur' . $s['bouton']]);
check('serveurs redémarrés : les questions SQL sont sautées', $r['step'] === S_AUTH, (string) $r['step']);
$r = act('coffre_injecter', ['fichier' => 'urgence.sh']);
check('pas d\'injection tant que le coffre n\'a pas reçu le code', isset($r['erreur']), json_encode($r));
$r = act('coffre_code', ['code' => (string) $codes['ID superviseur et coffre']]);
check('le code de la partie ouvre le coffre', ($r['ok'] ?? false) === true && $r['coffre'] === 'OUVERT', json_encode($r));
gm('usb');
$r = act('coffre_injecter', ['fichier' => 'urgence.sh']);
check('clé simulée : alarme', ($r['step'] ?? 0) === S_ALARME, json_encode($r));
$r = act('script');
check('6 trous déjà remplis', count((array) $r['donnes']) === 6, json_encode($r['donnes']));
$r = act('script_verifier', ['reponses' => [(string) $codes['ID superviseur et coffre'], (string) $codes['Port du relais'], '==', 'False', '!=', '0', 'for', 'and', 'kill', '+', '>=', 'OFF']]);
check('script réparé avec les réponses de la partie', ($r['ok'] ?? false) === true, json_encode($r['trous'] ?? $r));
$r = gm('bouton', ['nom' => 'arret']);
check('victoire en mode court', $r['phase'] === 'victoire', $r['phase']);
$r = act('equipe', ['nom' => 'Equipe de test']);
check('nom d\'équipe enregistré et au palmarès', ($r['ok'] ?? false) === true && in_array('Equipe de test', array_column($r['palmares'] ?? [], 'equipe'), true), json_encode($r));
gm('usb');
call('reset');
gm('options', $reglages);

echo "\n-- Choix de la formule par les joueurs --\n";
call('reset');
gm('options', ['codes' => 'fixes', 'mode' => 'choix']);
$r = act('etat');
check('trois formules proposées, Normal choisie et conseillée', count($r['formules']['liste'] ?? []) === 3 && $r['formules']['choisie'] === 'normal'
    && array_column($r['formules']['liste'], 'conseillee') === [false, true, false] && $r['formules']['imposee'] === false, json_encode($r['formules'] ?? $r));
$r = act('formule', ['id' => 'expert']);
check('choix Expert avant la connexion : 25 min', ($r['ok'] ?? false) === true && $r['mode'] === 'expert' && $r['duree'] === 1500, json_encode([$r['mode'] ?? null, $r['duree'] ?? $r]));
$r = call('login max2018');
check('pas de piste en Expert', $r['mission']['piste'] === '' && $r['mission']['contexte'] !== '', json_encode($r['mission']));
$r = act('formule', ['id' => 'court']);
check('plus de changement après la connexion', isset($r['erreur']), json_encode($r));
call('2fa ' . (tel('0712')['code'] ?? ''));
$r = call('statut');
check('la commande statut ne donne pas la piste en Expert', str_contains($r['message'], 'CONTEXTE') && !str_contains($r['message'], 'PISTE'), $r['message']);
call('reset');
gm('options', ['mode' => 'court']);
$r = act('formule', ['id' => 'expert']);
check('formule imposée par le Game Master : pas de choix', isset($r['erreur']) && act('etat')['formules']['imposee'] === true, json_encode($r));
gm('options', $reglages);

echo "\n-- Robot des gaines --\n";
call('reset');
gm('options', ['codes' => 'fixes', 'mode' => 'normal']);
call('login max2018');
call('2fa ' . (tel('0712')['code'] ?? ''));
$r = act('mails');
check('le mail de la sécurité annonce le robot', count(array_filter($r['mails'], fn($m) => str_contains($m['sujet'], 'gaines'))) === 1);
$r = act('robot');
check('la fenêtre du robot reçoit sa vue', $r['dispo'] === true && $r['x'] === 1 && $r['y'] === 1 && count($r['vues']) > 0, json_encode($r));
$r = act('robot', ['sens' => 'droite']);
check('flèche droite : le robot avance', $r['x'] === 2 && $r['signal'] > 0, json_encode([$r['x'], $r['signal']]));
$r = gm('bouton', ['nom' => 'serveur4']);
check('le bouton 4 de la baie le fait avancer aussi', act('robot')['x'] === 3);
$r = act('robot', ['quitter' => true]);
gm('bouton', ['nom' => 'serveur3']);
check('fenêtre fermée : les boutons ne le bougent plus', act('robot')['x'] === 3);
$r = act('robot');
check('rien n\'a bougé : réponse de quelques octets', act('robot', ['v' => $r['v']]) === ['inchange' => true]);
$r = act('robot', ['objet' => 0, 'reponse' => '42']);
check('on ne décode pas un objet pas encore retrouvé', $r['juste'] === false && $r['indices_offerts'] === 0, json_encode($r));
gm('options', ['calme' => true]);
check('le réglage sans clignotement se change pendant une partie', act('etat')['calme'] === true);
gm('options', ['calme' => false]);
check('la fiche Game Master ne contient aucune réponse', ($fiche = (string) @file_get_contents("$racine/fiche.html")) !== '' && !preg_match('/max2018|4117|0712|5002|4444/i', $fiche));
$plan = @file_get_contents("$racine/plan.php");
check('le plan à imprimer s\'affiche', $plan !== false && str_contains($plan, 'DÉPART') && substr_count($plan, 'class="m"') > 50);
act('robot', ['quitter' => true]);
call('reset');
gm('options', $reglages);

echo "\n-- Divers --\n";
$r = call('reset');
check('reset final', ($r['reset'] ?? false) === true && $r['phase'] === 'attente');
$r = call('login max2018');
$r = call('commande_inconnue');
check('commande inconnue refusée proprement', $r['status'] === 'error-msg', $r['message']);
$r = call('reset');
gm('purger_apres', ['id' => $dernierId]);   // on ne laisse pas les parties de test dans l'historique
check('nettoyage : l\'historique est revenu comme avant', (int) (lire("$racine/gm.php?historique=1")['parties'][0]['id'] ?? 0) === $dernierId);

echo $fails === 0 ? "\nTout est bon.\n" : "\n$fails test(s) en échec.\n";
exit($fails === 0 ? 0 : 1);
