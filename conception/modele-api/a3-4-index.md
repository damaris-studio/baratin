# A3.4 - Index

> **Exigences** : B2 (« au moins 3 requêtes optimisées (ex. salon, historique, classement) : index justifiés par le plan d'exécution (EXPLAIN) avant / après, temps mesurés »), US16 (moins de 300 ms avec 1 000 parties). Noms conformes à l'ADR 0001 et au dictionnaire A3.3.

# 1. À quoi sert un index

Un index fonctionne comme celui d'un livre : au lieu de lire toutes les pages, PostgreSQL va droit aux bonnes lignes. Il sert à deux choses :

* **aller vite** : trouver quelques lignes dans une grande table (section 2) ;
* **garantir une règle** : un index `UNIQUE` refuse un doublon, même si deux requêtes arrivent en même temps (section 3).

Il a un coût : il prend de la place et doit être mis à jour à chaque écriture. On n'en ajoute donc un que si une requête réelle en profite.

PostgreSQL crée seul un index pour chaque clé primaire et chaque contrainte `UNIQUE`, mais **pas pour les clés étrangères**.

# 2. Index pour aller vite

| Ce que fait le joueur | Index | Pourquoi il aide |
| -- | -- | -- |
| **Voit les scores** de la partie en cours | `award (round_id, player_id)` | Lit seulement les gains des 8 manches de la partie, pas ceux de toutes les parties |
| **Consulte son historique** (`GET /me/history`) | Le même : `award (round_id, player_id)` | Le plus long est de recalculer score et rang des 20 parties affichées, donc de lire leurs gains |
| **Découvre qui il a piégé** à la révélation | `vote (proposal_id)` | Trouve les votes d'un mensonge. L'index unique `(voter_id, proposal_id)` commence par le votant : il ne sert pas ici |
| **Lit le chat** | `message (game_id, id)` | Donne les messages d'une partie, déjà dans l'ordre, à partir de `after_id` |
| **Ouvre le salon** | `game (created_at DESC) WHERE status = 'WAITING' AND visibility = 'PUBLIC'` | Index **partiel** : il ne contient que les parties ouvertes, pas les parties terminées |
| **Consulte le classement général** (`GET /leaderboard`) | Vue matérialisée `leaderboard`, avec un index unique sur `player_id` | Voir ci-dessous |

```sql
CREATE INDEX award_round_player_idx ON award (round_id, player_id);
CREATE INDEX vote_proposal_idx      ON vote (proposal_id);
CREATE INDEX message_game_idx       ON message (game_id, id);
CREATE INDEX game_lobby_idx         ON game (created_at DESC)
 WHERE status = 'WAITING' AND visibility = 'PUBLIC';
CREATE UNIQUE INDEX leaderboard_player_idx ON leaderboard (player_id);
```

**Le classement est un cas à part.** Il additionne les points de tout le monde : il faut lire toute la table, donc aucun index ne l'accélère (28,5 ms sans, 27,8 ms avec). La solution est de garder le résultat tout prêt dans une **vue matérialisée**, recalculée à la fin de chaque partie par `REFRESH MATERIALIZED VIEW CONCURRENTLY leaderboard`. `CONCURRENTLY` permet de lire le classement pendant le recalcul, et exige l'index unique. Le recalcul se fait après le `COMMIT` de la fin de partie, pour ne pas allonger le verrou (A3.6).

# 3. Index pour garantir une règle

| Règle | Index |
| -- | -- |
| RG1 : une seule partie en cours par joueur | `participation (player_id) WHERE left_at IS NULL`, unique |
| RG3 : un seul mensonge par joueur et par manche | `proposal (round_id, author_id)`, unique |
| Une seule vraie réponse par manche | `proposal (round_id) WHERE is_truth`, unique |
| Une lettre ne sert qu'une fois par manche | `proposal (round_id, letter)`, unique |
| Un même bonus n'est gagné qu'une fois par manche | `award (round_id, player_id, reason) WHERE reason <> 'PLAYER_FOOLED'`, unique |

Les autres contraintes `UNIQUE` sont dans le dictionnaire (A3.3).

# 4. Mesures

Essai du 25/12/2026 sur PostgreSQL 16.16, avec un schéma réduit et des données fictives. Temps d'exécution donné par `EXPLAIN ANALYZE`, médiane de 7 à 15 essais, en millisecondes. **À refaire en B2** sur la vraie base, avec les plans complets.

| Requête | 1 000 parties, avant → après | 20 000 parties, avant → après |
| -- | -- | -- |
| Scores de la partie | 6,9 → **0,04** | 56 → **0,05** |
| Historique | 10,3 → **2,3** | 217 → **6,1** |
| Joueurs piégés | 3,7 → **0,01** | 35 → **0,01** |
| Chat | 0,8 → **0,01** | 13 → **0,02** |
| Salon | 0,27 → 0,21 | 1,3 → **0,02** |
| Classement | 28,5 → **0,01** | 1 278 → **0,11** |

Le recalcul du classement prend environ 25 ms avec 1 000 parties et 1,1 s avec 20 000.

**Comment lire le plan** : avant, `Seq Scan on award` (PostgreSQL lit toute la table) ; après, `Index Scan using award_round_player_idx` (il va droit aux lignes).

**Pour B2, présenter** : les scores, l'historique et le classement. Le salon gagne trop peu avec 1 000 parties pour convaincre : PostgreSQL lit déjà cette petite table presque instantanément.

# 5. Index écartés

| Index | Raison |
| -- | -- |
| `participation (player_id, game_id)` | Prévu pour l'historique, mais inutile avec 1 000 parties ; avec 20 000, il ne gagne que 1,5 ms de plus (6,1 → 4,6). À réexaminer si le jeu grandit |
| `report (message_id)` | Table très petite : 0,02 ms sans index |
| Un index sur chaque clé étrangère | Ralentirait les écritures sans requête qui en profite |
