# Flux de données (framework JavaScript)

Explications : [page A2.2 dans Linear](https://linear.app/damaristudio/document/a22-cycle-de-rendu-et-flux-de-donnees-framework-javascript-81c1251f3da8).

```mermaid
flowchart LR
  subgraph NAV["Navigateur"]
    START["Ouverture de la page"]
    GLOBAL["État global<br/>nom de l'utilisateur"]
    HEADER["En-tête"]
    PROFIL["Page profil"]
    SEARCH["Barre de recherche<br/>état local : texte tapé"]
  end
  SERVEUR["Serveur"]

  START -->|"A1. qui est connecté ?"| SERVEUR
  SERVEUR -->|"A2. nom : Amine"| GLOBAL
  GLOBAL -->|"A3. Amine"| HEADER
  GLOBAL -->|"A3. Amine"| PROFIL
  SEARCH -->|"B1. recherche : chat"| SERVEUR
```
