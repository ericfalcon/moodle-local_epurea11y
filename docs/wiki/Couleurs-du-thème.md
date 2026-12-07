# Couleurs du thème

Un texte trop pâle sur son fond est difficile à lire pour beaucoup. Les WCAG (1.4.3) et le RGAA (3.2) demandent un contraste d'au moins **4,5:1**. Le plugin vérifie les couleurs choisies pour le thème.

## Le rapport

Administration du site > Présentation > Thèmes > **Couleurs du thème**.

- Le thème du site, ou tout autre thème installé (liste en haut de page).
- Chaque couleur des réglages du thème, et celles écrites dans son SCSS (`$primary: #…`), avec son usage, son contraste et un aperçu.
- Sous 4,5:1, la **suggestion** : la couleur de même teinte la plus proche qui atteint 4,5:1, à copier, avec un lien vers la page du réglage.

Exemple : l'orange de Boost `#F98012` a un contraste de 2,58:1 sur blanc ; suggestion `#BB5C05` (4,52:1).

## Pendant le choix de la couleur

Sur la page des réglages d'un thème, sous chaque couleur, le contraste est indiqué pendant la saisie. Sous 4,5:1, un bouton « Utiliser #… » met la couleur suggérée. Rien ne change avant l'enregistrement des réglages.

## Comment l'usage est deviné

Un thème ne dit pas à quoi sert chaque couleur : le plugin le déduit de son nom.

| Usage | Exemples | Vérifiée contre |
|---|---|---|
| Texte | `navbartextcolor`, `$body-color` | le fond du même nom s'il existe, sinon le blanc |
| Fond | `navbarcolor`, `$footer-bg` | le meilleur d'un texte blanc ou foncé |
| Marque | `brandcolor`, `$primary` | le blanc (liens, et texte blanc des boutons) |

Un thème aux noms inhabituels peut demander une vérification à la main. Épure n'est pas vérifié : il calcule lui-même ses couleurs pour atteindre 4,5:1.
