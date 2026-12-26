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
- Base de données SQLite : un seul fichier, pas de serveur à faire tourner
- Le chrono est calculé par le navigateur, le serveur ne renvoie l'état que s'il a changé

## Mesures

Mesures faites en local, sur la taille des fichiers et des réponses, sans les en-têtes HTTP.

| Élément | Mesure |
| :--- | :--- |
| Page du jeu (13 fichiers) | 124 Ko |
| Page téléphone | 8 Ko |
| Page Game Master | 13 Ko |
| Une synchronisation avant optimisation | 597 octets, toutes les 1,5 s |
| Une synchronisation quand rien n'a changé | 34 octets |
| Une synchronisation quand l'état a changé | 654 octets |

Estimation pour une partie de 30 minutes (1200 synchronisations, dont environ 150 avec un changement) : environ 134 Ko au lieu de 716 Ko. Le nombre de changements est une estimation, pas une mesure.

## Pas encore mesuré

- La consommation électrique de la carte, du PC et de l'écran (à faire avec un wattmètre)
- Le poids des vidéos, qui ne sont pas encore tournées : viser 5 Mo par vidéo en 720p, soit environ 40 Mo en tout
