# Charte graphique et accessibilité

## Identité visuelle

- **Vert profond** `#0A3D24` : navigation, titres et repères principaux.
- **Vert** `#136B43` : liens et éléments interactifs secondaires.
- **Orange vif** `#F26A10` : accents décoratifs et repères visuels.
- **Orange foncé** `#A84300` : texte de prix et boutons principaux avec texte blanc.
- **Texte** `#1B2A24`; **texte secondaire** `#5D6B64`.
- **Fond** `#F6F8F7`; cartes blanches avec bordure `#DFE6E2`.
- Police système sans empattement, coins arrondis et espacements généreux.

## Règles d’interface

- Afficher le fil d’Ariane sur les pages de détail et les formulaires.
- Conserver les filtres, le tri et la page du catalogue lors des retours.
- Après soumission, afficher un état « Traitement en cours… »; les messages serveur confirment le résultat ou expliquent l’erreur.
- Garder les actions tactiles et les champs larges sur mobile; la navigation se replie au-dessus du contenu.
- Ne jamais distinguer un état uniquement par sa couleur : associer un libellé et, si utile, une icône.

## Vérification du contraste

Mesure locale avec la formule de contraste relative WCAG (luminance sRGB linéarisée), pour les couleurs CSS du thème. Les rapports sont arrondis à deux décimales; objectif WCAG AA : **4,5:1** pour le texte courant.

| Premier plan | Arrière-plan | Mesure | Résultat |
|---|---|---:|---|
| `#1B2A24` | `#F6F8F7` | 14,03:1 | Conforme |
| `#5D6B64` | `#F6F8F7` | 5,25:1 | Conforme |
| `#136B43` | `#FFFFFF` | 6,54:1 | Conforme |
| `#FFFFFF` | `#A84300` | 6,06:1 | Conforme |
| `#FFFFFF` | `#843600` | 8,37:1 | Conforme |
| `#B42318` | `#FFF1F0` | 5,98:1 | Conforme |
| `#FFFFFF` | `#0A3D24` | 12,31:1 | Conforme |

L’orange vif `#F26A10` est réservé aux accents non textuels; il n’est pas utilisé derrière du texte blanc. La maquette HTML autonome est disponible dans [`maquette.html`](./maquette.html).
