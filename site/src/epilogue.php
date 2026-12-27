<?php
/* L'épilogue : après la victoire, l'équipe décide ce que devient L.E.R.N.A.
   Le vote se fait avec les 4 boutons serveurs de la baie (ou à la souris) : un premier appui vise, un second confirme.
   Il n'y a pas de bonne réponse, et le choix ne change ni le temps ni le classement.
   Les choix de toutes les équipes sont gardés dans l'historique, pour montrer la répartition. */

const EPILOGUE_CONFIRMER = 20;    // secondes pour confirmer avec un second appui
const EPILOGUE_REBOND = 0.6;      // un double appui involontaire ne confirme pas

/** Les 4 choix, dans l'ordre des boutons 1 à 4. 'repere' est un fait vérifiable, le reste est de l'histoire. */
function choix_final(): array
{
    return [
        'relancer' => [
            'titre' => 'Relancer L.E.R.N.A., mieux protégé',
            'pour' => 'Il a déjà aidé à empêcher des attaques.',
            'contre' => 'Il garde toujours les données de tout le monde.',
            'suite' => 'L.E.R.N.A. repart avec des accès plus stricts. Trois mois plus tard, une attaque est évitée. Mais des millions de personnes sont toujours suivies sans le savoir, et la prochaine fuite reste possible.',
            'repere' => 'En France, une technique de renseignement doit être autorisée et proportionnée au danger. Une commission indépendante, la CNCTR, la contrôle.',
        ],
        'effacer' => [
            'titre' => 'Effacer toutes les données',
            'pour' => 'Une donnée effacée ne peut plus fuiter.',
            'contre' => 'Des enquêtes en cours perdent leurs pistes.',
            'suite' => 'Les données sont détruites et des millions de personnes sont protégées. Deux enquêtes repartent de zéro, et personne ne saura jamais ce que les fichiers contenaient.',
            'repere' => 'C\'est l\'idée de la minimisation, un principe du RGPD : ne garder que les données nécessaires, et pas plus longtemps qu\'il ne faut.',
        ],
        'controle' => [
            'titre' => 'Demander un contrôle indépendant',
            'pour' => 'Quelqu\'un d\'extérieur vérifie si le programme est légal.',
            'contre' => 'Il faut attendre des mois, sans savoir ce qui sera décidé.',
            'suite' => 'L.E.R.N.A. reste éteint pendant l\'enquête. Six mois plus tard, la commission demande de collecter beaucoup moins et moins longtemps. C\'est lent, et le public n\'en saura presque rien.',
            'repere' => 'Un agent du renseignement peut signaler un programme qu\'il pense illégal à la CNCTR. Pour les données du quotidien, c\'est la CNIL qu\'il faut contacter.',
        ],
        'presse' => [
            'titre' => 'Tout révéler à la presse',
            'pour' => 'Les citoyens ont le droit de savoir.',
            'contre' => 'Des agents et des méthodes sont exposés.',
            'suite' => 'L\'article fait la une et un débat s\'ouvre au Parlement. Mais des agents en mission doivent rentrer en urgence, et vous risquez un procès.',
            'repere' => 'La loi française protège les lanceurs d\'alerte, mais pas ceux qui divulguent des documents couverts par le secret de la défense nationale.',
        ],
    ];
}

const EPILOGUE_INTRO = 'Ici Kovac. J\'étais dans un train, sans réseau. Merci, vraiment. Riad veut savoir ce qu\'on fait de L.E.R.N.A. demain matin. C\'est vous qui l\'avez arrêté : je suivrai votre décision. Discutez-en entre vous.';

/** Le vote est possible après la victoire, une fois les dernières vidéos vues. */
function epilogue_ouvert(): bool
{
    return state_get('choix_final') === null && game_phase() === 'victoire' && game_video_due() === null;
}

/** Le choix visé par le premier appui, s'il n'est pas trop ancien. */
function epilogue_vise(): ?array
{
    $v = json_decode(state_get('choix_vise', ''), true);
    return $v && microtime(true) - $v['t'] <= EPILOGUE_CONFIRMER ? $v : null;
}

/** Un appui sur un choix. Renvoie 'vise' (à confirmer), 'choisi' ou 'refuse'. */
function epilogue_appui(string $id): string
{
    if (!isset(choix_final()[$id]) || !epilogue_ouvert()) return 'refuse';
    $v = epilogue_vise();
    if ($v === null || $v['id'] !== $id) {
        state_set('choix_vise', json_encode(['id' => $id, 't' => microtime(true)]));
        return 'vise';
    }
    if (microtime(true) - $v['t'] < EPILOGUE_REBOND) return 'vise';
    state_set('choix_final', $id);
    db()->prepare('UPDATE parties SET choix = ? WHERE id = ?')->execute([$id, (int) state_get('archive', '0')]);
    event_add('choix', choix_final()[$id]['titre']);
    return 'choisi';
}

/** Combien d'équipes ont fait chaque choix. */
function epilogue_repartition(): array
{
    $n = array_fill_keys(array_keys(choix_final()), 0);
    foreach (db()->query("SELECT choix, COUNT(*) AS n FROM parties WHERE choix <> '' GROUP BY choix")->fetchAll() as $l) {
        if (isset($n[$l['choix']])) $n[$l['choix']] = (int) $l['n'];
    }
    return $n;
}

/** Ce que l'écran de fin affiche. La suite n'est envoyée qu'après le vote. */
function epilogue_vue(): array
{
    $fait = state_get('choix_final');
    $options = [];
    foreach (choix_final() as $id => $c) $options[] = ['id' => $id, 'titre' => $c['titre'], 'pour' => $c['pour'], 'contre' => $c['contre']];
    $vue = ['ouvert' => epilogue_ouvert(), 'intro' => EPILOGUE_INTRO, 'options' => $options, 'vise' => epilogue_vise()['id'] ?? null, 'choix' => $fait];
    if ($fait !== null) {
        $c = choix_final()[$fait];
        $vue += ['titre' => $c['titre'], 'suite' => $c['suite'], 'repere' => $c['repere'], 'repartition' => epilogue_repartition()];
    }
    return $vue;
}
