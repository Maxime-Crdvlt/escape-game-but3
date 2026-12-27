<?php
/* API de la page Game Master (gm.html).
   GET  : état de la partie, de la carte et du pont, plus le journal. Code dans l'en-tête X-GM-Pin ; sans lui, seule la phase est donnée.
   POST : {"action": ..., "pin": "..."}. Le code se change avec LERNA_GM_PIN.
     reset | victoire | rab (+5 min) | etape (+ "n") | bouton (+ "nom" : simule un bouton de la carte) | alarme
     purger_apres (+ "id") | effacer_historique
   GET ?historique=1 : l'historique des parties, GET ?export=csv : le même en fichier CSV. */
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/../src/game.php';

const GM_PIN_DEFAUT = 'lerna';
const BOUTONS_VALIDES = ['demarrage', 'arret', 'serveur1', 'serveur2', 'serveur3', 'serveur4'];

/** L'adresse du PC sur le réseau local (celle qu'il faut taper sur le téléphone). Aucun paquet n'est envoyé : on demande
    seulement à Windows par quelle adresse il sortirait vers Internet. */
function ip_lan(): ?string
{
    $s = @stream_socket_client('udp://8.8.8.8:53', $errno, $errstr, 1);
    if (!$s) return null;
    $nom = stream_socket_get_name($s, false);
    fclose($s);
    $ip = $nom ? explode(':', $nom)[0] : null;
    return $ip && $ip !== '0.0.0.0' ? $ip : null;
}

function gm_state(): array
{
    game_tick();
    $step = game_step();
    $obj = objectifs();
    return [
        'phase'    => game_phase(),
        'leak'     => game_leak(),
        'step'     => $step,
        'objectif' => $obj[$step] ?? 'Partie terminée',
        'objectifs' => $obj,
        'restant'  => game_restant(),
        'indices'  => (int) state_get('indices', '0'),
        'rab'      => (int) state_get('rab', '0'),
        'serveurs' => game_serveurs_redemarres(),
        'ordre'    => game_step() >= S_LOGIN ? array_map(fn($id) => ['id' => $id, 'nom' => nom_serveur($id), 'bouton' => bouton_du_serveur($id)], ordre_redemarrage()) : [],
        'carte'    => state_get('carte', 'inconnue'),
        'coffre'   => state_get('coffre', 'FERME'),
        'usb'      => detecter_cle_usb(),
        'pont'     => time() - (int) state_get('pont', '0') < 5,
        'tel'      => state_get('tel_deverrouille') !== null,
        'ip_lan'   => ip_lan(),
        'port'     => (int) ($_SERVER['SERVER_PORT'] ?? 8000),
        'events'   => events_last(30),
        'mode'     => game_mode(),
        'options'  => ['mode' => state_get('option_mode', 'choix'), 'codes' => state_get('option_codes', 'variables'), 'calme' => state_get('option_calme') === '1'],
        'reponses' => [
            'Mot de passe' => MOT_DE_PASSE, 'PIN du téléphone' => codes()['pin'], 'IP du pirate' => codes()['ip'],
            'Port du relais' => codes()['port'], 'ID de l\'employé piégé' => codes()['suspect'], 'ID superviseur et coffre' => codes()['superviseur'],
        ],
    ];
}

function gm_pin_valide(string $recu): bool
{
    return hash_equals(getenv('LERNA_GM_PIN') ?: GM_PIN_DEFAUT, $recu);
}

try {
    /* Ordre des serveurs, journal, historique : tout ce que montre cette page donne des réponses du jeu.
       Sans le code (en-tête X-GM-Pin), la lecture ne renvoie que la phase, dont tests/run_all.php se sert. */
    if ($_SERVER['REQUEST_METHOD'] === 'GET' && !gm_pin_valide((string) ($_SERVER['HTTP_X_GM_PIN'] ?? ''))) {
        game_tick();
        echo json_encode(['phase' => game_phase(), 'verrouille' => true], JSON_UNESCAPED_UNICODE);
        exit;
    }

    /* Historique des parties : ?historique=1 (JSON) ou ?export=csv (fichier pour un tableur) */
    if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['historique'])) {
        echo json_encode(['parties' => game_historique(40), 'resume' => game_resume_historique(), 'objectifs' => objectifs(), 'avis' => game_avis_resume(), 'analyse' => game_analyse(),
            'choix' => array_map(fn($id, $n) => ['titre' => choix_final()[$id]['titre'], 'nb' => $n], array_keys(epilogue_repartition()), epilogue_repartition())], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['export'] ?? '') === 'avis') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="avis_lerna.csv"');
        echo game_avis_csv();
        exit;
    }
    if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['export'] ?? '') === 'csv') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="historique_lerna.csv"');
        echo "\xEF\xBB\xBF" . "id;date;issue;duree_s;jauge_finale;indices;erreurs;penalites;rab_s;objectif_atteint;mode;choix;equipe\n";
        foreach (array_reverse(game_historique(1000)) as $p) {
            echo implode(';', [$p['id'], date('Y-m-d H:i:s', $p['debut']), $p['issue'], $p['duree'], $p['jauge'], $p['indices'], $p['erreurs'], $p['penalites'], $p['rab'], $p['objectif'], $p['mode'], $p['choix'],
                preg_replace('/^([=+\-@])/', "'$1", str_replace([';', '"'], [',', "'"], $p['equipe']))]) . "\n";   // pas de formule dans le tableur
        }
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $in = json_decode(file_get_contents('php://input'), true) ?: [];
        if (!gm_pin_valide((string) ($in['pin'] ?? ''))) {
            http_response_code(403);
            echo json_encode(['error' => 'Code Game Master incorrect.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        switch ($in['action'] ?? '') {
            case 'reset':
                game_reset('game master');
                break;
            case 'alarme':      // saute directement à l'alarme, pour tester les boutons de la carte
                game_set_step(S_ALARME);
                event_add('alarme', 'forcée par le game master');
                break;
            case 'victoire':
                game_victory('game master');
                break;
            case 'coffre':
                $nv = state_get('coffre') === 'OUVERT' ? 'FERME' : 'OUVERT';
                state_set('coffre', $nv);
                event_add('gm', "coffre forcé : $nv");
                break;
            case 'usb':
                $nv = state_get('usb_forcee') === '1' ? '0' : '1';
                state_set('usb_forcee', $nv);
                event_add('gm', "usb forcée : $nv");
                break;
            case 'rab':
                if (!game_rab()) { http_response_code(409); echo json_encode(['error' => 'Le rab maximum (15 min) est déjà accordé.'], JSON_UNESCAPED_UNICODE); exit; }
                break;
            case 'etape':
                game_set_step((int) ($in['n'] ?? 0));
                break;
            case 'bouton':      // comme si on avait appuyé sur la carte (secours si le matériel ne répond pas)
                $nom = (string) ($in['nom'] ?? '');
                if (!in_array($nom, BOUTONS_VALIDES, true)) { http_response_code(400); echo json_encode(['error' => 'Bouton inconnu.'], JSON_UNESCAPED_UNICODE); exit; }
                event_add('gm', "bouton simulé : $nom");
                game_button($nom);
                break;
            case 'options':     // réglages gardés d'une partie à l'autre ; pas pendant une partie, les réponses changeraient en route
                if (isset($in['calme'])) state_set('option_calme', $in['calme'] ? '1' : '0');   // celui-ci se change à tout moment
                if (!isset($in['mode']) && !isset($in['codes'])) break;
                if (in_array(game_phase(), ['jeu', 'alarme'], true)) { http_response_code(409); echo json_encode(['error' => 'Une partie est en cours : terminez-la ou remettez à zéro avant de changer les réglages.'], JSON_UNESCAPED_UNICODE); exit; }
                if (in_array($in['mode'] ?? '', ['choix', 'court', 'normal', 'expert'], true)) state_set('option_mode', $in['mode']);
                if (in_array($in['codes'] ?? '', ['variables', 'fixes'], true)) state_set('option_codes', $in['codes']);
                break;
            case 'message':
                if (!game_message_envoyer((string) ($in['texte'] ?? ''))) { http_response_code(400); echo json_encode(['error' => 'Message vide.'], JSON_UNESCAPED_UNICODE); exit; }
                break;
            case 'purger_apres':   // efface les parties (et leurs avis) plus récentes que l'id donné (nettoyage après des essais)
                db()->prepare('DELETE FROM parties WHERE id > ?')->execute([(int) ($in['id'] ?? 0)]);
                db()->prepare('DELETE FROM avis WHERE partie_id > ?')->execute([(int) ($in['id'] ?? 0)]);
                break;
            case 'effacer_historique':
                db()->exec('DELETE FROM parties');
                db()->exec('DELETE FROM avis');
                break;
            default:
                http_response_code(400);
                echo json_encode(['error' => 'Action inconnue.'], JSON_UNESCAPED_UNICODE);
                exit;
        }
    }
    echo json_encode(gm_state(), JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Erreur interne.'], JSON_UNESCAPED_UNICODE);
    error_log('[lerna gm] ' . $e->getMessage());
}
