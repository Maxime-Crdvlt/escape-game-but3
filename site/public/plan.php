<?php
/* Le plan des gaines, à imprimer pour le joueur qui guide le robot. Il montre les murs, pas les objets. */
require_once __DIR__ . '/../src/game.php';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Plan des gaines techniques</title>
<link rel="icon" href="img/logo-zerojour.svg">
<style>
  body { font-family: Bahnschrift, Arial, sans-serif; color: #111; background: #fff; margin: 24px; text-align: center; }
  h1 { font-size: 24px; margin: 0 0 4px; }
  p { margin: 0 0 16px; font-size: 13px; }
  img { width: 70px; float: right; }
  table { border-collapse: collapse; margin: 0 auto; }
  td { width: 36px; height: 36px; border: 1px solid #bbb; font-size: 10px; }
  td.m { background: #222; border-color: #222; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
  th { font-size: 12px; font-weight: 400; padding: 4px 6px; }
  @page { size: A4 landscape; margin: 10mm; }
</style>
</head>
<body>
<img src="img/logo-zerojour.svg" alt="">
<h1>Gaines techniques, salle serveurs A</h1>
<p>Document de la sécurité physique. Vous guidez le robot : annoncez les directions à ceux qui tiennent les boutons.</p>
<table>
<tr><th></th><?php for ($x = 0; $x < strlen(ROBOT_PLAN[0]); $x++) echo '<th>' . chr(65 + $x) . '</th>'; ?></tr>
<?php foreach (ROBOT_PLAN as $y => $ligne): ?>
<tr><th><?= $y + 1 ?></th><?php foreach (str_split($ligne) as $case) echo $case === '#' ? '<td class="m"></td>' : '<td>' . ($case === 'S' ? 'DÉPART' : '') . '</td>'; ?></tr>
<?php endforeach; ?>
</table>
</body>
</html>
