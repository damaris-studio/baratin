# ADR 0006 - Comparaison du DOM virtuel : par clé, sinon par position

* **Statut** : proposé (31/12/2026)
* **Exigences servies** : A2 (ADR obligatoire sur l'algorithme de comparaison du DOM virtuel), B3 (interdiction de reconstruire toute la page), B6 (aucune perte du focus après un rendu)
* **Ticket** : [DAM-44](https://linear.app/damaristudio/issue/DAM-44)

## Contexte

Une personne écrit dans le chat. Au même moment, un joueur arrive et l'affichage doit changer. **La personne qui écrit ne doit pas être dérangée.**

Si le framework recréait toute la page à chaque changement, chaque joueur qui a une action en cours devrait la recommencer. Par exemple, le champ du chat serait détruit et remplacé par un champ neuf et vide : le message non envoyé n'existait que dans l'ancien champ, il est donc perdu, et le curseur aussi. L'expérience ne serait plus fluide. Le sujet interdit d'ailleurs de reconstruire toute la page à chaque changement (B3).

Le framework doit donc comparer l'ancien affichage et le nouveau, puis modifier seulement ce qui a changé. Il reste à décider **comment il les compare**.

## Options comparées

* **Par position** : la ligne 1 est comparée à la ligne 1, la ligne 2 à la ligne 2, etc.
* **Par clé** : chaque ligne est liée à une personne par un identifiant, la `key`. Si la personne part, sa ligne part avec elle. Si elle se déplace, sa ligne se déplace avec elle.

**Exemple** : une liste contient Rodolphe, Pascal et Alan, avec un champ de saisie sur chaque ligne. On a tapé « salut » à côté de Pascal, puis Rodolphe part.

```mermaid
flowchart TB
  subgraph AVANT["Avant"]
    direction LR
    A1["Rodolphe : champ vide"] ~~~ A2["Pascal : « salut »"] ~~~ A3["Alan : champ vide"]
  end
  subgraph POSITION["Par position : 3 opérations"]
    direction LR
    P1["Ligne 1<br/>Rodolphe devient Pascal<br/>champ vide"] ~~~ P2["Ligne 2<br/>Pascal devient Alan<br/>« salut » ❌"] ~~~ P3["Ligne 3<br/>supprimée"]
  end
  subgraph CLE["Par clé : 1 opération"]
    direction LR
    C1["Rodolphe<br/>supprimé"] ~~~ C2["Pascal<br/>intact<br/>« salut » ✅"] ~~~ C3["Alan<br/>intact<br/>champ vide"]
  end
  AVANT --> POSITION
  AVANT --> CLE
```

Par position, « salut » est resté sur la ligne 2, mais cette ligne porte maintenant le nom de Alan : **c'est un bug**. Par clé, le champ reste lié à Pascal.

En contrepartie, la comparaison par clé demande plus de code, et chaque ligne doit avoir un identifiant unique.

## Décision

**Le framework compare par clé quand les éléments ont une clé, et par position sinon.**

* **Par clé** pour les listes, où des éléments arrivent, partent ou changent de place. Nous acceptons d'écrire plus de code pour avoir un programme plus fiable.
* **Par position** pour ce qui ne bouge pas. Le titre d'une liste, par exemple, est toujours en première position : sa position suffit à le reconnaître, une clé n'apporterait rien.

Une clé doit être **unique** dans sa liste et **rester la même** à chaque affichage. On prend donc l'identifiant de la donnée, jamais l'index : l'index est une position, et on retomberait sur le bug de l'exemple.

### Des erreurs bloquantes

Le framework s'arrête avec une erreur claire dans deux cas :

* deux éléments de la même liste ont la même clé ;
* dans une même liste, certains éléments ont une clé et d'autres non.

L'idée vient du *borrow checker* de Rust, qui refuse de compiler un code dangereux au lieu de prévenir seulement. Une différence : Rust vérifie avant de lancer le programme, notre framework vérifie pendant qu'il tourne, au moment d'afficher la liste.

## Alternatives écartées

| Option | Pourquoi elle est écartée |
| -- | -- |
| **Recréer toute la page** | Chaque joueur perd son action en cours, et le sujet l'interdit (B3) |
| **Comparer seulement par position** | Plus court à coder, mais « salut » se retrouve à côté de la mauvaise personne |
| **Un simple avertissement** pour une clé en double | Le développeur peut l'ignorer ou ne pas le voir. Bloquer rend le développement plus strict |

## Conséquences et limites

* **Ce qu'on gagne** :
  * un joueur garde son action en cours quand un autre arrive ou part ;
  * chaque champ reste lié à la bonne personne ;
  * une clé en double donne une erreur claire, au lieu d'un bug discret.
* **Ce que ça coûte** :
  * plus de code à écrire, à tester et à savoir expliquer ;
  * si une clé en double arrive en pleine partie, l'affichage du joueur ne se met plus à jour. Nous l'acceptons : le framework reste simple et l'erreur est claire.
* **Les limites** :
  * l'erreur n'apparaît que si le cas se produit à l'écran. Il faut donc des tests qui le provoquent, par exemple deux messages identiques dans le chat ;
  * le framework ne peut pas voir qu'une clé est un index : `0, 1, 2` pourraient être de vrais identifiants. Il ne voit pas non plus qu'une liste n'a aucune clé. Ces deux cas se vérifient à la relecture des pull requests ;
  * si on déplace dans la page la ligne où quelqu'un écrit, son texte reste mais le curseur sort du champ (essai dans Chrome 159, le 31/12/2026). Le code devra déplacer le moins de lignes possible et remettre le curseur si besoin.

## Sources (veille, consultées le 31/12/2026)

1. [React : listes et clés](https://react.dev/learn/rendering-lists)
2. [React : réconciliation](https://legacy.reactjs.org/docs/reconciliation.html) (ancienne documentation)
