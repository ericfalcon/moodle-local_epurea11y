# Avec le thème Épure

Le plugin reprend les fonctions d'accessibilité d'Épure. Installés ensemble, ils partagent les mêmes données, chacun dans ses propres tables, recopiées de l'un à l'autre : **rien ne se perd, dans aucun ordre**.

| Situation | Ce qui se passe |
|---|---|
| Épure était utilisé, on installe le plugin | Les données du thème sont copiées dans le plugin. |
| Les deux sont installés | Le plugin garde une copie à jour, à chaque changement et toutes les heures. |
| On désinstalle Épure | Le plugin reprend les dernières données juste avant que Moodle supprime les tables du thème. |
| Le plugin était utilisé, on installe Épure | Les données du plugin sont données au thème dès son installation. |
| On désinstalle le plugin, Épure reste | Les données du plugin sont données au thème avant la suppression. |

Les données partagées : les points confirmés, les scores des cours, la déclaration d'accessibilité (champ par champ : un champ changé des deux côtés garde la valeur de celui qui l'affiche).

## Jamais en double

Un seul des deux affiche le guide, la déclaration, sa mention et l'aperçu : sur une page dessinée par Épure, le thème ; avec tout autre thème, le plugin.

## Les évolutions d'Épure

Chaque jour, les changements faits dans Épure sont reportés dans le plugin (pull request avec les tests).
