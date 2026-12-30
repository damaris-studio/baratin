# Cycle de rendu (framework JavaScript)

Explications : [page A2.2 dans Linear](https://linear.app/damaristudio/document/a22-cycle-de-rendu-et-flux-de-donnees-framework-javascript-81c1251f3da8).

```mermaid
flowchart LR
  CLIC["Clic<br/>count: 0"]
  ETAT["Changement d'état<br/>count: 0 → 1"]
  NOUVEAU["Nouveau DOM virtuel créé<br/>{ tag: #quot;p#quot;, children: [#quot;1#quot;] }"]
  COMPARAISON["Comparaison entre l'ancien et le nouveau<br/>ancien : { tag: #quot;p#quot;, children: [#quot;0#quot;] }<br/>nouveau : { tag: #quot;p#quot;, children: [#quot;1#quot;] }"]
  DOM["DOM mis à jour<br/>le texte affiché passe à 1"]

  CLIC --> ETAT
  ETAT --> NOUVEAU
  NOUVEAU --> COMPARAISON
  COMPARAISON --> DOM
  DOM -->|"prochain clic"| CLIC
```
