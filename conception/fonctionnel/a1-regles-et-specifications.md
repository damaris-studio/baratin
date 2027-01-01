# A1 - Règles du jeu et spécifications fonctionnelles

> [!NOTE]
> **Baratin :** jeu de bluff en manches chronométrées · **Angle B** (jeu d'ambiance en temps limité) · **3 à 8 joueurs** (idéal 6–8) · partie d'environ **15 min** (8 manches × \~1 min 50) · public visé : 15–35 ans, soirées entre amis, pauses entre collègues, streams.

Source : [Notion — A1](<https://app.notion.com/p/4290ff68d41c819bbf0fc463baee4e7d>)

## Le studio

**Damari Studio** est un studio indépendant de jeux web, créé par trois développeurs. Il fait des jeux d'ambiance qui se lancent en un clic dans le navigateur, sans installation, et jouables par tous, y compris au clavier et avec un lecteur d'écran. Il ne dépend d'aucun framework tiers, pour maîtriser sa technique et la réutiliser d'un jeu à l'autre. **Baratin** est son premier jeu, inspiré des jeux de bluff comme Balderdash.

## Problématique

> Comment permettre à 3 à 8 joueurs de jouer en même temps à un jeu de bluff juste, où personne ne peut tricher, avec nos propres frameworks ?

## Ce qui rend Baratin rejouable

* **Les mensonges changent à chaque partie** : ce sont les joueurs qui les inventent.
* **3 types de manches** : Définition, Date, Citation.
* **Une banque de questions qui grandit** : questions générées par l'IA puis validées par l'équipe ; aucune question déjà vue dans ses 20 dernières parties, avec une règle de secours pour que la partie démarre toujours (A1.1 §1.2).

> [!IMPORTANT]
> **Document de référence unique** pour les règles, les machines à états, les user stories et les risques du jeu. Il remplace les documents « Règles du jeu », « J2 - Machines à états » et « J2 - User stories ». En cas de divergence, A1 fait foi (et A3 pour le modèle de données et l'API). Chaque section vit dans une page dédiée, listée ci-dessous : on modifie la page, jamais une copie.

## Sommaire

| Section | Page | Contenu |
| -- | -- | -- |
| 1 | [A1.1 - Règles du jeu](<https://linear.app/damaristudio/document/a11-regles-du-jeu-5a4c214aff5b>) | But, mise en place, types de manches, déroulement, barème des points, égalités, cas particuliers, rôle de l'IA, accessibilité |
| 2 | [A1.2 - Parcours des joueurs](<https://linear.app/damaristudio/document/a12-parcours-des-joueurs-61c650d2601a>) | Schéma du parcours et mises à jour en direct par écran |
| 3 | [A1.3 - Parcours détaillés (séquences fonctionnelles)](<https://linear.app/damaristudio/document/a13-parcours-detailles-sequences-fonctionnelles-804c03304664>) | Rejoindre par code, jouer une manche, modérer un message, se reconnecter |
| 4 | [A1.4 - Machines à états](<https://linear.app/damaristudio/document/a14-machines-a-etats-ee4a7f7c35a8>) | Partie (4.1), manche (4.2), participation (4.3) |
| 5 | [A1.5 - User stories (priorisation MoSCoW)](<https://linear.app/damaristudio/document/a15-user-stories-priorisation-moscow-448110b9acdd>) | US01 à US28 avec critères d'acceptation |
| 6 | [A1.6 - Analyse des risques et parades](<https://linear.app/damaristudio/document/a16-analyse-des-risques-et-parades-82366e1625f9>) | R1 à R14 |
