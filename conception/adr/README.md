# ADR - Décisions d'architecture

> **Exigence** : A2 (« au moins 5 décisions d'architecture tracées », dont six thèmes imposés). **Compétence** : A2.1.C1. Jalon J3.

Une ADR (*Architecture Decision Record*) garde la trace d'une décision : contexte, choix, alternative écartée, conséquences. Une page par décision, copie du dossier `conception/adr/`.

# Sommaire

| ADR | Décision | Statut |
| -- | -- | -- |
| [0001](0001-nommage-technique-anglais.md) | Nommage technique en anglais | Accepté (12/12/2026) |
| [0002](0002-plateforme-no-code-n8n.md) | Plateforme no code : n8n | Accepté (26/12/2026) |
| [0003](0003-base-de-donnees-postgresql.md) | Base de données : PostgreSQL 16 | Accepté (29/12/2026) |
| [0004](0004-authentification-jetons-opaques.md) | Authentification : jetons opaques | Accepté (29/12/2026) |
| [0005](0005-conteneur-injection-dependances.md) | Conteneur d'injection de dépendances : Reflection | Accepté (29/12/2026) |
| [0006](<https://linear.app/damaristudio/document/adr-0006-comparaison-du-dom-virtuel-par-cle-sinon-par-position-556d1c5fd791>) | Comparaison du DOM virtuel : par clé, sinon par position | Proposé (31/12/2026) |

# Thèmes imposés par le sujet

| Thème | État |
| -- | -- |
| Plateforme no code | Fait (0002) |
| Authentification de l'API | Fait (0004) |
| Conteneur d'injection de dépendances | Fait (0005) |
| Architecture SASS | À rédiger ([DAM-39](https://linear.app/damaristudio/issue/DAM-39/rediger-ladr-de-larchitecture-sass-a2)) |
| Comparaison du DOM virtuel (framework JS) | Proposé (0006), à relire ([DAM-44](https://linear.app/damaristudio/issue/DAM-44/rediger-ladr-du-dom-virtuel)) |
| Mécanisme de synchronisation | À rédiger ([DAM-45](https://linear.app/damaristudio/issue/DAM-45/documenter-la-synchronisation-et-rediger-son-adr)) |

Le choix de la base de données demande aussi une ADR (stack imposée) : c'est la 0003.
