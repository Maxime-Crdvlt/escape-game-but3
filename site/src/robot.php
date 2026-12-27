<?php
/* Mission bonus : un petit robot d'inspection dans les gaines techniques.
   Les 4 boutons serveurs de la baie (ou les flèches du clavier) le dirigent, seulement quand sa fenêtre est ouverte.
   Chaque objet retrouvé porte un message codé (binaire, hexadécimal, chiffre de César) : le décoder offre un indice gratuit.
   Le plan reste ici : la page ne reçoit que les cases éclairées. L'équipe a le plan papier (public/plan.php). */

/** '#' mur, '.' gaine, 'S' départ. Après une modification, réimprimer le plan. */
const ROBOT_PLAN = [
    '#################',
    '#S....#.......#.#',
    '#####.#.###.#.#.#',
    '#.#.......#.#.#.#',
    '#.#.#####.#.#.#.#',
    '#.#.....#.#.....#',
    '#.#####.###.###.#',
    '#.....#...#.#.#.#',
    '#.###.###...#.#.#',
    '#...#.......#...#',
    '#################',
];
const ROBOT_OBJETS = ['un badge cloné', 'une clé 4G cachée', 'le carnet du pirate'];
const ROBOT_MOTS_HEXA = ['RELAIS', 'SIGNAL', 'ANTENNE', 'MODEM', 'CANAL'];
const ROBOT_MOTS_CESAR = ['VERITE', 'CITOYEN', 'SILENCE', 'PREUVE', 'SECRET'];
const ROBOT_BOUTONS = ['serveur1' => 'haut', 'serveur2' => 'bas', 'serveur3' => 'gauche', 'serveur4' => 'droite'];
const ROBOT_SENS = ['haut' => [0, -1], 'bas' => [0, 1], 'gauche' => [-1, 0], 'droite' => [1, 0]];
const ROBOT_LUMIERE = 2;    // le robot éclaire à 2 cases autour de lui

function robot_case(int $x, int $y): string { return ROBOT_PLAN[$y][$x] ?? '#'; }

function robot_depart(): array
{
    foreach (ROBOT_PLAN as $y => $ligne) if (($x = strpos($ligne, 'S')) !== false) return [$x, $y];
    return [1, 1];
}

/** Nombre de pas depuis une case vers toutes les cases accessibles : "x,y" => distance. */
function robot_distances(array $de): array
{
    $dist = [$de[0] . ',' . $de[1] => 0];
    $file = [$de];
    while ($file) {
        [$x, $y] = array_shift($file);
        foreach (ROBOT_SENS as [$dx, $dy]) {
            $nx = $x + $dx;
            $ny = $y + $dy;
            if (robot_case($nx, $ny) === '#' || isset($dist["$nx,$ny"])) continue;
            $dist["$nx,$ny"] = $dist["$x,$y"] + 1;
            $file[] = [$nx, $ny];
        }
    }
    return $dist;
}

/** Les culs-de-sac éloignés du départ : c'est là que les objets sont cachés. */
function robot_cachettes(): array
{
    $liste = [];
    foreach (robot_distances(robot_depart()) as $cle => $d) {
        [$x, $y] = array_map('intval', explode(',', $cle));
        $voisins = 0;
        foreach (ROBOT_SENS as [$dx, $dy]) if (robot_case($x + $dx, $y + $dy) !== '#') $voisins++;
        if ($voisins === 1 && $d >= 8) $liste[] = [$x, $y];
    }
    return $liste;
}

/** Les messages codés de la partie, dans l'ordre où les objets sont trouvés. */
function robot_codes(): array
{
    if (getenv('LERNA_CODES') === 'fixes') return [42, 'RELAIS', 'VERITE', 3];
    return [random_int(33, 250), ROBOT_MOTS_HEXA[array_rand(ROBOT_MOTS_HEXA)], ROBOT_MOTS_CESAR[array_rand(ROBOT_MOTS_CESAR)], random_int(2, 6)];
}

/** Ce qui est écrit sur l'objet n° $n, l'aide pour le décoder, la réponse, et ce qu'on y apprend. */
function robot_message(array $codes, int $n): array
{
    [$badge, $hexa, $cesar, $decalage] = $codes;
    return match ($n) {
        0 => ['consigne' => 'La puce contient un numéro en binaire. Lequel ?', 'code' => str_pad(decbin($badge), 8, '0', STR_PAD_LEFT), 'reponse' => (string) $badge,
              'aide' => 'De gauche à droite, chaque 1 vaut 128, 64, 32, 16, 8, 4, 2, 1. Additionnez.',
              'recit' => 'Le badge a été copié avec un petit lecteur, dans une poche, en quelques secondes. Il ouvrait la salle serveurs.'],
        1 => ['consigne' => 'Son nom est écrit en hexadécimal. Quel mot ?', 'code' => implode(' ', array_map(fn($c) => strtoupper(dechex(ord($c))), str_split($hexa))), 'reponse' => $hexa,
              'aide' => '41 = A, 42 = B, 43 = C... 49 = I, puis 4A = J, 4B = K... 4F = O, 50 = P, 51 = Q... 5A = Z.',
              'recit' => 'La clé envoyait une copie des données par le réseau mobile : aucun journal de la DGSI ne pouvait la voir.'],
        default => ['consigne' => "Un mot est chiffré : chaque lettre a avancé de $decalage dans l'alphabet. Quel mot ?",
              'code' => implode('', array_map(fn($c) => chr(65 + (ord($c) - 65 + $decalage) % 26), str_split($cesar))), 'reponse' => $cesar,
              'aide' => "Reculez chaque lettre de $decalage. Jules César chiffrait déjà ses lettres comme ça : 25 essais suffisent pour le casser.",
              'recit' => '« J\'ai travaillé deux ans sur L.E.R.N.A. J\'ai dit qu\'il gardait tout, sur tout le monde. Personne n\'a écouté. »'],
    };
}

/** Une réponse pour l'objet n° $n. Pas de pénalité : la mission est un bonus. */
function robot_decoder(int $n, string $reponse): bool
{
    $e = robot_etat();
    if ($n < 0 || $n >= count($e['trouves']) || in_array($n, $e['lus'], true) || !in_array(game_phase(), ['jeu', 'alarme'], true)) return false;
    if (strtoupper(trim(strtr($reponse, ['é' => 'E', 'É' => 'E']))) !== robot_message($e['codes'], $n)['reponse']) return false;
    $e['lus'][] = $n;
    state_set('robot', json_encode($e));
    state_set('indices_offerts', (int) state_get('indices_offerts', '0') + 1);
    event_add('robot', 'message décodé : ' . ROBOT_OBJETS[$n]);
    return true;
}

/** Position du robot et objets de la partie (tirés au sort au premier appel). */
function robot_etat(): array
{
    $e = json_decode(state_get('robot', ''), true);
    if (isset($e['codes'])) return $e;
    $cachettes = robot_cachettes();
    if (getenv('LERNA_CODES') !== 'fixes') shuffle($cachettes);   // les tests gardent toujours les mêmes
    [$x, $y] = robot_depart();
    $e = ['x' => $x, 'y' => $y, 'objets' => array_slice($cachettes, 0, count(ROBOT_OBJETS)), 'trouves' => [], 'lus' => [], 'codes' => robot_codes(), 'seq' => 0, 'evt' => ''];
    state_set('robot', json_encode($e));
    return $e;
}

/** Motif pour lequel le robot ne peut pas être piloté, ou null. */
function robot_indisponible(): ?string
{
    if (game_phase() !== 'jeu' || game_step() < S_2FA) return 'Le robot n\'est disponible que pendant la mission, hors alarme.';
    if (game_step() === S_PIVOT) return 'Les boutons de la baie servent au redémarrage des serveurs : le robot attend.';
    if (game_en_pause()) return 'Le robot est en pause pendant la vidéo.';
    return null;
}

/** La fenêtre du robot est ouverte : la page le rappelle plusieurs fois par seconde. */
function robot_present(): void { if (time() - (int) state_get('robot_vu', '0') >= 1) state_set('robot_vu', time()); }

function robot_quitter(): void { state_del('robot_vu'); }

/** Les boutons de la baie pilotent-ils le robot en ce moment ? */
function robot_pilote(): bool { return time() - (int) state_get('robot_vu', '0') <= 3 && robot_indisponible() === null; }

/** Avance d'une case. Renvoie 'avance', 'mur', 'trouve', 'fini' ou 'refuse'. */
function robot_deplacer(string $sens): string
{
    if (!isset(ROBOT_SENS[$sens]) || robot_indisponible() !== null) return 'refuse';
    $e = robot_etat();
    if (count($e['trouves']) >= count(ROBOT_OBJETS)) return 'fini';
    $x = $e['x'] + ROBOT_SENS[$sens][0];
    $y = $e['y'] + ROBOT_SENS[$sens][1];
    $e['seq']++;
    $resultat = 'avance';
    if (robot_case($x, $y) === '#') {
        $resultat = 'mur';
    } else {
        $e['x'] = $x;
        $e['y'] = $y;
        foreach ($e['objets'] as $i => $o) {
            if ($o !== [$x, $y] || in_array($i, $e['trouves'], true)) continue;
            $e['trouves'][] = $i;
            $resultat = 'trouve';
            event_add('robot', 'objet retrouvé : ' . ROBOT_OBJETS[count($e['trouves']) - 1]);
        }
    }
    $e['evt'] = ['avance' => 'D', 'mur' => 'M', 'trouve' => 'T'][$resultat];
    state_set('robot', json_encode($e));
    return $resultat;
}

/** Proximité de l'objet restant le plus proche, de 1 (loin) à 10 (tout près). 0 quand tout est retrouvé. */
function robot_signal(array $e): int
{
    $dist = robot_distances([$e['x'], $e['y']]);
    $min = null;
    foreach ($e['objets'] as $i => [$x, $y]) {
        if (!in_array($i, $e['trouves'], true)) $min = min($min ?? PHP_INT_MAX, $dist["$x,$y"]);
    }
    return $min === null ? 0 : max(1, 10 - intdiv(max(0, $min - 1), 2));
}

/** Ce que la page a le droit de voir. */
function robot_vue(): array
{
    $raison = robot_indisponible();
    $e = robot_etat();
    $trouves = [];
    for ($n = 0; $n < count($e['trouves']); $n++) {
        $m = robot_message($e['codes'], $n);
        $lu = in_array($n, $e['lus'], true);
        $trouves[] = ['nom' => ROBOT_OBJETS[$n], 'lu' => $lu] + ($lu ? ['reponse' => $m['reponse'], 'recit' => $m['recit']] : ['consigne' => $m['consigne'], 'code' => $m['code'], 'aide' => $m['aide']]);
    }
    $vue = ['dispo' => $raison === null, 'raison' => $raison, 'trouves' => $trouves, 'total' => count(ROBOT_OBJETS),
            'indices_offerts' => (int) state_get('indices_offerts', '0'),
            'largeur' => strlen(ROBOT_PLAN[0]), 'hauteur' => count(ROBOT_PLAN), 'x' => $e['x'], 'y' => $e['y'], 'vues' => [], 'signal' => 0];
    if ($raison !== null) return $vue;
    for ($y = $e['y'] - ROBOT_LUMIERE; $y <= $e['y'] + ROBOT_LUMIERE; $y++) {
        for ($x = $e['x'] - ROBOT_LUMIERE; $x <= $e['x'] + ROBOT_LUMIERE; $x++) {
            if ($x < 0 || $y < 0 || $y >= $vue['hauteur'] || $x >= $vue['largeur']) continue;
            $type = robot_case($x, $y);
            foreach ($e['objets'] as $i => $o) if ($o === [$x, $y] && !in_array($i, $e['trouves'], true)) $type = 'o';
            $vue['vues'][] = [$x, $y, $type];
        }
    }
    $vue['signal'] = robot_signal($e);
    return $vue;
}

/** Message MQTT pour la carte : "signal,numéro du déplacement,événement", ou OFF. */
function robot_sorties(): string
{
    if (!robot_pilote()) return 'OFF';
    $e = robot_etat();
    return robot_signal($e) . ',' . $e['seq'] . ',' . $e['evt'];
}

/** La 1re ligne de l'écran LCD pendant qu'on pilote (16 caractères). */
function robot_lcd(): string
{
    $e = robot_etat();
    $n = count($e['trouves']);
    $total = count(ROBOT_OBJETS);
    if ($n >= $total) return "Robot : $n sur $total";
    return 'Signal ' . str_pad(str_repeat('#', (int) ceil(robot_signal($e) / 2)), 5, '.') . " $n/$total";
}
