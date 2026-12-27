# GDD Programme L.E.R.N.A. - Equipe AIR

**Document de Conception de Jeu (Game Design Document)**

| Information | Détails |
| :--- | :--- |
| **Groupe / Équipe** | Tanim VEER, Jean-Francois DENA, Maxime COURDAVAULT, Ethan MEBALEY KAHEL, Ilan NGUELET |
| **Version** | 1.5 |
| **Date de mise à jour** | 26/12/2026 |

---

## 1. VISION & CONCEPT (Le "Pitch")

*   **High Concept (Le Pitch) :** Les joueurs sont une équipe appelée en renfort dans un service de cyberdéfense de la DGSI. Ils ont 30 minutes pour arrêter LERNA, un programme de surveillance détourné qui va publier les données personnelles de millions de citoyens
*   **Genre :** Escape Game simulation d'une crise de cybersécurité
*   **Public Cible :** Les visiteurs des JPO, par groupes de 4 ou 5. Ce sont surtout des lycéens de tout niveau, et leurs parents. Il n'y a pas besoin de connaissances techniques : le jeu affiche la mission en cours, une documentation est fournie et des indices sont disponibles à tout moment
*   **La Proposition de Valeur :** Les épreuves reprennent des compétences du BUT Informatique (sécurité, réseau, données, développement, objets connectés). Les joueurs ressentent de l'urgence grâce à une jauge de fuite qui monte à l'écran, et ils sont fiers à la fin d'avoir réussi des manipulations d'informaticien. Ils repartent aussi avec des réflexes concrets pour se protéger, grâce à des vidéos de prévention

---

## 2. LE GAMEPLAY (Les Règles du Jeu)

### 2.1 La Boucle de Gameplay (Core Loop)
Les joueurs se trouvent dans une salle avec le poste de travail d'Adrien Kovac, son téléphone et une baie de serveurs. Ils sont introduits dans le jeu par une vidéo de briefing. La partie compte 10 objectifs qui se suivent. Pour chacun, un panneau Mission indique le contexte et l'endroit où chercher, sans donner la réponse. Les joueurs cherchent des indices, agissent sur le poste ou sur la baie, puis regardent une courte vidéo de prévention après les étapes importantes. La partie se termine par une vidéo de fin, puis l'équipe vote avec les boutons de la baie pour décider ce que devient L.E.R.N.A.

### 2.2 Mécaniques de Jeu
*   **Actions directes :** taper des commandes dans le terminal, lire les mails et les documents, regarder les photos, déverrouiller le téléphone et recopier le code de double authentification, fermer un port sur la carte réseau, appuyer sur les boutons de la baie dans le bon ordre, écrire des requêtes SQL, ouvrir le coffre avec un code, brancher la clé USB, compléter un programme à trous et appuyer sur le bouton d'arrêt
*   **Systèmes de jeu :**
    *   Un chrono de 30 minutes représenté par une jauge de fuite qui monte avec le temps et à chaque erreur. Si elle atteint 100 %, la partie est perdue. Elle s'affiche en pourcentage écrit et pas seulement en couleur
    *   Chaque erreur fait monter la jauge de 3 %, chaque indice de 5 %. Il y a 3 indices par objectif, du plus général au plus précis
    *   Le chrono est en pause pendant les vidéos
    *   Le game master peut ajouter jusqu'à 15 minutes
    *   Des retours lumineux et sonores sur la baie (LED, buzzer à volume réglable, barre de LED, écran LCD)
    *   Un mode secours : la page du game master permet de sauter à un objectif et de simuler les boutons, le coffre et la clé USB si le matériel tombe en panne
    *   Un historique des parties (temps, indices, erreurs) avec un classement à la fin
    *   Une ambiance sonore qui accélère avec la jauge, avec un volume réglable

### 2.3 Structure & Progression
*   **Le Flow :** Les 4 ou 5 joueurs jouent en équipe. La progression est linéaire et suit l'histoire. Les durées sont des estimations à vérifier avec des tests de jeu

| N° | Objectif | Ce que font les joueurs | Durée |
| :-- | :-- | :-- | :-- |
| 1 | Mot de passe | Ils le trouvent sur le cadre photo du bureau et se connectent | 2 min |
| 2 | Double authentification | Ils trouvent le code PIN du téléphone dans les mails, puis recopient le code à 6 chiffres qui change toutes les 30 secondes | 3 min |
| 3 | Adresse du pirate | Ils lisent les logs et bloquent l'adresse suspecte | 3 min |
| 4 | Relais du pirate | Ils comparent les ports de la carte réseau avec un rapport d'audit et ferment le port en trop | 4 min |
| 5 | Serveurs | Ils redémarrent 4 serveurs avec les boutons de la baie, dans l'ordre de leurs dépendances. L'ordre change à chaque partie | 4 min |
| 6 | Employé piégé | Ils interrogent la base de données pour trouver qui a ouvert le fichier piégé | 4 min |
| 7 | Superviseur | Ils croisent deux tables pour trouver le superviseur d'urgence | 3 min |
| 8 | Coffre et clé USB | Le code du superviseur ouvre le coffre. Ils branchent la clé USB et chargent le script d'urgence, ce qui déclenche l'alarme | 2 min |
| 9 | Code à trous | Ils complètent 12 trous dans le programme d'arrêt | 4 min |
| 10 | Arrêt d'urgence | Ils appuient sur le bouton d'arrêt de la baie | 1 min |

*   **Difficulté :** Elle est progressive. Les trois premiers objectifs demandent surtout de chercher et de lire. Les suivants demandent de croiser plusieurs informations, puis d'écrire des requêtes et du code avec l'aide d'une documentation, sous la pression de la jauge. Les indices permettent d'adapter la difficulté à chaque groupe
*   **Conditions de Victoire & Défaite :** Les joueurs gagnent s'ils réparent le programme d'arrêt et appuient sur le bouton d'arrêt avant que la jauge atteigne 100 %. Appuyer avant d'avoir réparé le programme compte comme une erreur. Ils perdent si la jauge est pleine (fuite des données)

---

## 3. SCÉNARIO & THÉMATIQUE (L'Univers)

### 3.1 L'Intrigue & l'Univers
L'histoire se passe de nos jours en France, dans un service de cyberdéfense de la DGSI appelé la Cellule Zéro-Jour. Adrien Kovac, un ingénieur du service, est injoignable, et le programme L.E.R.N.A. (Logiciel d'Exfiltration et de Régulation du Numérique et des Archives), qui sert normalement à la surveillance de masse, a été compromis. Le matin même, un employé des archives a ouvert un faux mail des ressources humaines, et un hacker s'est installé sur le réseau. Il a caché un relais sur un serveur et menace de rendre publiques toutes les données
Le Commandant Riad explique la situation aux joueurs dans une vidéo : ils doivent arrêter L.E.R.N.A. depuis le poste de Kovac, et découvrent en chemin que tout est parti d'un mail piégé

### 3.2 Intégration des Enjeux (Éthique / Durable)
L'enjeu central du jeu est l'hygiène numérique, la protection de la vie privée et l'éthique de la donnée. Cet enjeu est intégré à l'expérience à travers cinq axes :
- L'impact de la divulgation des données privées : L'Escape Game met en lumière les conséquences d'une fuite massive. Le but est de faire comprendre aux joueurs (particulièrement aux lycéens) ce qui se passe lorsque des informations intimes tombent dans le domaine public : usurpation d'identité, fraudes, chantage
- La cybersécurité préventive (le facteur humain) : Le jeu détourne le cliché du "super hacker" pour montrer que la majorité des failles sont humaines (mot de passe trop simple, faux mails, ports oubliés)
- L'éthique de la surveillance de masse : Le jeu questionne la légitimité d'un programme comme LERNA. La centralisation extrême de données, même pensée pour la sécurité nationale, devient dangereuse lorsqu'elle est compromise. Collecter de la donnée impose de la protéger. À la fin, l'équipe choisit elle-même entre relancer le programme, effacer les données, demander un contrôle indépendant ou tout révéler à la presse. Il n'y a pas de bonne réponse : chaque choix montre ses conséquences et ce que dit la loi
- Sensibilisation concrète : Une courte vidéo de prévention suit les étapes importantes et donne des réflexes applicables au quotidien (mot de passe, double authentification, faux mails, sauvegardes, que faire après une attaque)
- Sobriété : matériel prêté et réutilisé, aucun serveur en ligne, pages légères et échanges réduits entre le navigateur et le serveur

---

## 4. SPÉCIFICATIONS TECHNIQUES (L'Ingénierie)

### 4.1 Stack Technologique
- **Software :** Langages, Frameworks (Frontend/Backend), Base de données.
HTML5, CSS3 et JavaScript sans framework, PHP 8, base SQLite, C++ pour la carte (PlatformIO), tests en PHP
- **Hardware / IoT :** Liste des composants physiques (Microcontrôleurs, capteurs, actionneurs)
Carte Arduino MKR WiFi 1010 avec sa carte d'extension, 3 LED (rouge, verte, bleue), buzzer, écran LCD couleur, barre de LED, servomoteur du coffre, 6 boutons, clé USB, PC, téléphone
- **Connexion :**
Le poste de travail, le serveur et la carte communiquent par le protocole MQTT (broker Mosquitto, Wi-Fi 2,4 GHz)

### 4.2 Architecture du Système
L'architecture repose sur un réseau local (LAN) pour garantir la stabilité le jour des JPO, sans dépendre d'Internet
- Le Frontend (poste de travail, téléphone, page du game master) : des pages web qui interrogent le serveur avec la fonction fetch() sans recharger la page
- Le Backend (PHP) : une API reçoit les actions des joueurs et applique les règles. L'état de la partie et l'historique sont stockés dans une base SQLite
- La communication avec la carte (MQTT) : un programme appelé le pont relie la base de données au broker

| Sujet MQTT | Sens | Rôle |
| :-- | :-- | :-- |
| lerna/alarme | du serveur vers la carte | Allume ou éteint l'alarme |
| lerna/etat et lerna/jauge | du serveur vers la carte | Phase du jeu et jauge de fuite |
| lerna/msg | du serveur vers la carte | Texte de l'écran LCD |
| lerna/coffre | du serveur vers la carte | Ouvre ou ferme le coffre |
| lerna/robot | du serveur vers la carte | Signal du robot pour la mission bonus |
| lerna/bouton | de la carte vers le serveur | Bouton appuyé |
| lerna/carte/etat | de la carte vers le serveur | Carte en ligne ou hors ligne |

### 4.3 Interface & Expérience Utilisateur (UI/UX)
- **Interface :**
    - Le poste de travail : un bureau d'ordinateur avec terminal, messagerie, documents, photos, navigateur, calculatrice, carte réseau, baie de serveurs, coffre et éditeur de code
    - La jauge de fuite : affichée sur le poste et sur la baie, elle change de couleur selon l'urgence
    - Le dashboard Game Master : une page web pour l'équipe AIR avec la progression, le journal, l'historique, le temps en plus, les actions de secours et un tableau des épreuves qui bloquent les équipes
    - Le téléphone (A2F) : une page web en plein écran, verrouillée par un code PIN, qui affiche des SMS et le code de connexion
    - L'écran d'équipe : un deuxième écran avec le chrono, la mission et un rôle pour chacun des 5 joueurs
    - L'écran de fin : le vote de l'équipe, un rappel de ce que chaque épreuve apprend et un questionnaire anonyme
    - Accessibilité : un réglage sans clignotement et une jauge écrite en pourcentage
- **Interaction Physique :**
    - Le clavier : outil d'enquête principal
    - L'écran tactile du téléphone : taper le code PIN et lire le code de connexion
    - La baie de serveurs : boutons de redémarrage, qui servent aussi au robot et au vote final, et gros bouton d'arrêt d'urgence
    - Le coffre et la clé USB : le coffre s'ouvre tout seul quand le code est bon
    - Les objets du bureau : le cadre photo et les documents à fouiller

---

## 5. PLAN DE PRODUCTION (La Roadmap)

### 5.1 Liste des Fonctionnalités (Feature List)
- **Must-Have (Critique) :** Fonctionnalités indispensables pour le MVP.
    - Terminal web, connexion et analyse des logs (fait)
    - Jauge de fuite, temps, erreurs et indices (fait)
    - Épreuves réseau, base de données et code à trous (fait)
    - Communication MQTT entre le site et la carte (fait, à revalider sur le matériel)
- **Should-Have (Important) :** Fonctionnalités qui enrichissent l'expérience.
    - Double authentification sur le téléphone (fait, à tester sur un vrai téléphone)
    - Coffre motorisé et clé USB (code fait, coffre à fabriquer et à tester)
    - Page Game Master et historique des parties (fait)
    - Écran d'équipe avec les rôles et messages du Game Master (fait)
    - Débrief et avis des joueurs en fin de partie (fait)
    - Trois formules au choix : Découverte 15 min, Normal 30 min (conseillé), Expert 25 min sans aide à la recherche (fait)
    - Palmarès des équipes (fait)
    - Mission bonus : un robot dans les gaines, dirigé avec les 4 boutons de la baie. Il retrouve 3 objets avec un message à décoder (binaire, hexadécimal, chiffre de César) qui fait gagner un indice (fait, à essayer avec la carte)
    - Vote final sur l'avenir de L.E.R.N.A. (fait, à essayer avec la carte)
    - Tableau des épreuves qui bloquent, d'après l'historique des parties (fait)
    - Fiche du game master à imprimer (faite)
    - Retours lumineux et sonores sur la baie (fait, à revalider sur le matériel)
    - Vidéo introductive et vidéos de prévention (intégrées au jeu, à tourner)
    - Tests automatiques et intégration continue (tests faits, intégration continue à valider)
- **Nice-to-Have (Bonus) :** Fonctionnalités pour l'exposition JPO si le temps le permet.
    - Version anglaise
    - Ordre des serveurs différent à chaque partie (fait)
    - Codes qui changent d'une partie à l'autre : PIN, adresse, port et identifiants (fait)

### 5.2 Jalons de Validation (Milestones)
| Jalon | Date | Livrable |
| -- | -- | -- |
| Jalon 1 | 01 Octobre 2026 | GDD |
| Jalon 2 | mi-novembre 2026 | MVP |
| Jalon 3 | mi-janvier 2027 | BETA |
| Jalon 4 | mi-février 2027 | Produit final |

---

## 6. ANALYSE DES RISQUES
| Risque identifié | Impact (H/M/L) | Stratégie d'atténuation |
| -- | -- | -- |
| Casse ou défaillance du matériel physique (IoT) | H | Actions de secours sur la page du game master pour simuler les boutons, le coffre et la clé USB |
| Blocage sur la syntaxe du terminal ou sur une épreuve | H | Panneau Mission, documentation dans le jeu et indices progressifs |
| Panne de réseau ou de Wi-Fi | H | Tout tourne en local, sans Internet. Tester le partage de connexion dans la salle avant la JPO |
| Gestion du temps de jeu défaillante | M | Tests de jeu avec de vrais joueurs, tableau des épreuves qui bloquent, temps en plus donné par le game master et saut d'objectif |
| Seul un joueur agit sur le clavier | M | Répartir des rôles : poste, téléphone, baie et prise de notes |
| Clé USB restée branchée d'une partie à l'autre | M | Le jeu l'ignore tant que le coffre n'est pas ouvert, et le game master la retire entre deux groupes |
| Joueur sensible aux lumières qui clignotent | M | Question posée à l'accueil et réglage sans clignotement sur la page du game master |
| Vol, perte ou usure des objets "fouille" | L | Kit de rechange : documents en double, seconde clé USB, téléphone branché sur secteur |
