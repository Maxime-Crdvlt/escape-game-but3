# Sobriété du projet L.E.R.N.A.

## Ce qu'on a réutilisé ou évité

- Le matériel électronique est prêté par l'IUT et retourne après le projet
- Le serveur est un PC qu'on avait déjà, le Raspberry Pi prévu a été abandonné et rien n'a été acheté pour le remplacer
- Aucun serveur en ligne : tout tourne sur le réseau local, sans Internet
- Une recherche de composants a été faite en recyclerie et en déchetterie, sans résultat, et on privilégie l'occasion pour les achats
- Téléphone de récupération : à compléter
- Objets du décor récupérés : à compléter

## Choix dans le code

- Aucune bibliothèque, police ou image chargée depuis Internet
- Les illustrations (photos, carte réseau) sont dessinées en code, sans fichier image
- L'ambiance sonore est fabriquée par le navigateur, sans fichier son
- Base de données SQLite : un seul fichier, pas de serveur à faire tourner
- Le chrono est calculé par le navigateur, le serveur ne renvoie l'état que s'il a changé

## Mesures

Mesures faites en local, sur la taille des fichiers et des réponses, sans les en-têtes HTTP.

| Élément | Mesure |
| :--- | :--- |
| Page du jeu (20 fichiers) | 155 Ko |
| Page téléphone | 7 Ko |
| Écran d'équipe | 7 Ko |
| Page Game Master | 21 Ko |
| Une synchronisation avant optimisation | 597 octets, toutes les 1,5 s |
| Une synchronisation quand rien n'a changé | 34 octets |
| Une synchronisation quand l'état a changé | 668 octets |
| Le robot des gaines, 5 fois par seconde fenêtre ouverte, quand rien n'a bougé | 17 octets (983 sinon) |

Estimation pour une partie de 30 minutes (1200 synchronisations, dont environ 150 avec un changement) : environ 136 Ko au lieu de 716 Ko. Le nombre de changements est une estimation, pas une mesure.

À la fin de chaque partie, l'écran affiche ce que le poste a vraiment échangé avec le serveur, à côté d'une minute de vidéo HD en ligne (environ 50 000 Ko, soit 3 Go par heure). Les joueurs repartent avec un ordre de grandeur.

## Pas encore mesuré

- La consommation électrique de la carte, du PC et de l'écran (à faire avec un wattmètre)
- Le poids des vidéos, qui ne sont pas encore tournées : viser 5 Mo par vidéo en 720p, soit environ 40 Mo en tout
