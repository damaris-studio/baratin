# A3.6 - Gestion des actions concurrentes

> **Exigence** : A3 (« stratégie de gestion des actions concurrentes sur une même partie : transaction et verrouillage, ou numéro de version, justifiée »). Prépare B2 (« aucune action perdue ni appliquée deux fois quand deux joueurs agissent en même temps ») et Q1. **Compétence** : A2.1.C1. Ticket [DAM-31](https://linear.app/damaristudio/issue/DAM-31/justifier-la-strategie-de-gestion-de-la-concurrence). Risques R6 et R8 (A1.6).

# 1. Le problème

En angle B, tous les joueurs agissent **en même temps**, surtout à la fin du chrono : jusqu'à 8 votes dans la même seconde que le changement de phase. Trois garanties sont nécessaires :

1. aucune action n'est perdue ni appliquée deux fois ;
2. aucune action reçue après la fin de la phase n'est acceptée ;
3. un changement de phase (mélange, calcul des points) s'exécute **une seule fois**, même si plusieurs requêtes le déclenchent ensemble.

# 2. La décision

**Transaction + verrouillage de la partie** (`SELECT … FOR UPDATE`) pour toute action de jeu. Le numéro de version sert à autre chose : synchroniser les clients et protéger les commandes de l'hôte.

| Mécanisme | Son rôle | Ce qu'il ne sait pas faire |
| -- | -- | -- |
| **Verrou sur** `game` | Fait passer les actions d'une même partie l'une après l'autre. Garantit RG4 (un vote par manche) et la transition unique | Protéger deux parties différentes à la fois |
| **Contraintes UNIQUE** | Dernier rempart, même si le code oublie le verrou. Garantit RG1 et RG3 | Compter, ou vérifier une phase |
| **Numéro de version** (`game.version`) | Dit au client s'il est à jour ; refuse une commande de l'hôte fondée sur un écran périmé (`If-Match` → 412) | Absorber 8 actions simultanées |

# 3. Exemple : Léa et Tom votent à la même seconde

Manche 3, phase `VOTING`. Les autres ont voté ; il manque Léa et Tom. Leurs requêtes arrivent ensemble.

| Temps | Requête de Léa | Requête de Tom |
| -- | -- | -- |
| t0 | `BEGIN`, obtient le verrou de la partie 128 | `BEGIN`, demande le verrou : **attend** |
| t1 | Phase `VOTING` : vote inséré, version 56 → 57 | attend |
| t2 | 7 votes sur 8 : pas de transition. `COMMIT` libère le verrou | obtient le verrou |
| t3 | reçoit 201 | relit la base : **voit le vote de Léa**. Son vote est inséré, version 58 |
| t4 |  | 8 votes sur 8 : passage à `REVEAL`, points calculés, version 59. `COMMIT` |
| t5 |  | reçoit 201 |

**Sans le verrou**, chacun compterait les votes sans voir celui de l'autre, qui n'est pas encore validé : 7 sur 8 des deux côtés. Personne ne déclencherait la révélation, et tous attendraient la fin du chrono pour rien.

La transaction de Tom, ligne par ligne :

```sql
BEGIN;  -- isolation READ COMMITTED, celle de PostgreSQL par défaut

-- 1. Le verrou. Une autre action sur la partie 128 attend ici ; la partie 129 n'est pas gênée.
SELECT status, version FROM game WHERE id = 128 FOR UPDATE;

-- 2. On relit la manche APRÈS le verrou. Si now() >= phase_ends_at, on applique d'abord la transition échue.
SELECT id, phase, voting_ends_at FROM round
 WHERE game_id = 128 AND phase NOT IN ('DONE', 'CANCELLED');

-- 3. RG4 : Tom (57) a-t-il déjà voté dans cette manche ?  -> 409 ALREADY_VOTED
SELECT 1 FROM vote v JOIN proposal p ON p.id = v.proposal_id
 WHERE p.round_id = 1024 AND v.voter_id = 57;

-- 4. Phase VOTING et now() <= voting_ends_at ?             -> sinon 409 PHASE_CLOSED
-- 5. La lettre B est-elle son propre mensonge ? (RG5)      -> 409 SELF_VOTE, inscrit dans security_log
SELECT id, author_id FROM proposal WHERE round_id = 1024 AND letter = 'B';

-- 6. Le vote, puis la version et son événement (qui a voté, jamais pour quoi)
INSERT INTO vote (voter_id, proposal_id) VALUES (57, 5531);
UPDATE game SET version = version + 1 WHERE id = 128 RETURNING version;       -- 58
INSERT INTO game_event (game_id, version, type, payload)
VALUES (128, 58, 'VOTE_CAST', '{"player_id": 57}');

-- 7. Tous les présents ont voté : phase REVEAL, points dans award, version 59 et PHASE_CHANGED
COMMIT;
```

Trois détails à savoir expliquer :

* **Pourquoi relire après le verrou ?** En `READ COMMITTED`, chaque requête voit ce qui est validé **au moment où elle démarre**. L'étape 3 démarre après l'attente : elle voit donc le vote de Léa. Une lecture faite avant le verrou serait périmée.
* **Tom est-il pénalisé d'avoir attendu ?** Non. `now()` donne l'heure du **début de la transaction**, avant l'attente.
* **Pourquoi l'étape 3 passe-t-elle avant l'étape 4 ?** Tom a voté le dernier, donc la phase a changé. Si la réponse 201 se perd et que son navigateur renvoie le vote, il doit lire « déjà voté » (succès) et non « phase terminée » (échec).

# 4. Les autres actions simultanées

| Situation | Protection | Résultat |
| -- | -- | -- |
| Double clic : le même vote deux fois | Verrou + vérification (RG4) | 201, puis 409 `ALREADY_VOTED` |
| Deux mensonges du même joueur | Verrou + `UNIQUE (round_id, author_id)` (RG3) | 201, puis 409 `ALREADY_SUBMITTED` |
| Deux joueurs écrivent le même mensonge | Verrou + comparaison des textes normalisés | Le second reçoit 409 `DUPLICATE_LIE` |
| Deux joueurs prennent la dernière place | Verrou + comptage | 200, puis 409 `GAME_FULL` |
| Un joueur rejoint **deux parties** à la fois | `UNIQUE (player_id) WHERE left_at IS NULL` (RG1). Le verrou ne sert à rien ici : ce sont deux parties, donc deux verrous différents | Une réussit, l'autre reçoit 409 `ALREADY_IN_GAME` |
| Deux clics « Revanche » | Verrou sur la partie d'origine + `UNIQUE (rematch_of_id)` | 201, puis 200 vers la même partie |
| L'hôte lance pendant qu'un joueur part | `If-Match: <version>` | 412 : l'hôte voit d'abord le nouvel état |
| 8 requêtes `/state` voient la fin du chrono | Verrou, puis nouvelle vérification de la phase | La première fait la transition, les 7 autres la trouvent faite |
| `game:tick` et un joueur agissent ensemble | `FOR UPDATE SKIP LOCKED` dans la commande | La commande saute les parties déjà en cours de traitement |
| 2e et 3e signalements d'un message ensemble | `SELECT … FROM message … FOR UPDATE` avant de compter ; même chose sur `question` pour RG6 | Le message est masqué, une seule fois |

`/state` ne prend le verrou **que si** une transition est échue. Le reste du temps, l'interrogation de chaque seconde ne bloque personne.

**Pas d'interblocage.** Deux transactions se bloquent mutuellement quand elles prennent les mêmes verrous dans un ordre différent. Ici, chaque action de jeu commence par le verrou de **sa** partie, avant toute écriture. Verrouiller aussi la manche serait inutile : personne ne la modifie sans tenir la partie.

# 5. Le mensonge : l'appel à l'IA reste hors du verrou

La modération peut durer 2 s. La faire sous verrou bloquerait toute la partie. L'ordre est donc :

1. **À la réception** : `SELECT now()`, gardé comme heure de réception. C'est l'horloge de la base, comme partout (A3.3).
2. **Sans transaction** : vérifications locales, puis IA (2 s au plus, sinon filtre local).
3. **Sous verrou** : le mensonge est accepté si la phase est `WRITING` **ou** `CHECKING`, et si l'heure de réception est au plus `writing_ends_at`. Il est inséré avec cette heure.

Exemple : la phase finit à 60 s. Léa envoie à 59,5 s, l'IA répond à 61 s. La phase est déjà `CHECKING`, mais son mensonge a été **reçu** à temps : il est accepté. Avec l'heure de l'insertion, Léa serait refusée à cause de la lenteur de l'IA, et le bonus d'écriture rapide récompenserait la chance.

**Envoi automatique du brouillon.** Une seconde avant la fin, si le champ n'est pas vide et que le joueur n'a rien envoyé, le navigateur envoie le texte à sa place. Pour le serveur, c'est un mensonge comme un autre : mêmes règles, même heure limite. Il n'accepte donc jamais un texte en retard. Limites assumées : si la connexion est coupée ou trop lente, le brouillon est perdu ; s'il est refusé par la modération, il n'est plus temps de le corriger.

`CHECKING` se termine quand tous les joueurs présents ont un mensonge enregistré, ou au bout de 3 s. Le serveur n'a pas besoin de savoir quelles modérations sont en cours : le délai de 3 s couvre les 2 s de l'IA.

# 6. Renvois et doublons : pourquoi pas de clé d'idempotence

Une action est **idempotente** si la rejouer ne change rien de plus. Le cas à couvrir (R8) : en 3G, le vote est enregistré mais la réponse se perd, et le navigateur le renvoie.

Une **clé d'idempotence** est un identifiant unique créé par le client et joint à la requête. Le serveur garde la réponse et la redonne si la même clé revient. Nous l'avions prévue, puis retirée le 20/12 : nos actions ont déjà une **clé naturelle**, que les règles du jeu rendent unique.

| Action | Clé naturelle | Au renvoi | Le client |
| -- | -- | -- | -- |
| Voter | (joueur, manche) | 409 `ALREADY_VOTED` | traite comme un succès, recharge `/state` |
| Écrire un mensonge | (joueur, manche) | 409 `ALREADY_SUBMITTED` | idem |
| Créer une partie | un joueur, une partie active | 409 `ALREADY_IN_GAME` | rouvre sa partie |
| Lancer | statut `WAITING` | 412 `VERSION_MISMATCH` : la version a changé au lancement | recharge `/state` |
| Prêt, réglages | la valeur envoyée remplace l'ancienne | 200 ou 412 | rien, ou recharge |

Alternative écartée : la table `idempotency_key` (une écriture de plus par action et une purge) pour un résultat que les contraintes donnent déjà. **Limite assumée** : un message de chat n'a pas de clé naturelle, car écrire deux fois « Bravo ! » est permis. Le client HTTP ne renvoie donc jamais un message tout seul ; il affiche « non envoyé, réessayer ».

# 7. Alternatives écartées

| Option | Verdict | Raison |
| -- | -- | -- |
| **Verrou sur la partie** | **Retenu** | 8 joueurs au plus, transactions courtes sans appel réseau : l'attente est invisible. Chaque ligne s'explique |
| Numéro de version seul (verrou optimiste) | Écarté pour les actions de jeu, gardé pour l'hôte | Il suppose que les conflits sont **rares**. Ici ils sont la règle : sur 8 votes simultanés, 1 passe et 7 doivent recommencer, juste avant la fin du chrono. Et deux votes de joueurs différents ne sont pas un vrai conflit |
| Contraintes UNIQUE seules | Insuffisant | N'empêchent ni une transition faite deux fois, ni un vote pendant le calcul des points |
| `round_id` dans `vote` avec `UNIQUE (round_id, voter_id)` | Écarté (A3.2) | RG4 serait garantie par la base, mais avec une colonne redondante, hors 3FN. Conséquence assumée : RG4 repose sur le verrou, donc un test Q1 la vérifie |
| Isolation `SERIALIZABLE` | Écarté | PostgreSQL annule des transactions en conflit, que le PHP doit rejouer : même défaut que la version seule |
| File d'attente, un processus par partie | Écarté | Demande un programme permanent, disproportionné avec PHP-FPM |

# 8. Vérification

Essai du 25/12/2026 sur PostgreSQL 16.16, avec un schéma réduit et de vraies connexions parallèles. À refaire en PHP dans les cahiers Q1.

| Essai | Avec le verrou | Sans le verrou |
| -- | -- | -- |
| 8 votes simultanés (20 fois) | 8 votes, **1** transition, 20 fois sur 20 | — |
| Même joueur, 2 votes simultanés pour 2 lettres (20 fois) | 1 accepté, 1 `ALREADY_VOTED`, 20 sur 20 | **2 votes enregistrés, 20 sur 20** |
| 2e et 3e signalements simultanés (20 fois) | message masqué, 20 sur 20 | **jamais masqué, 0 sur 20** |
| Dernière place, 2 joueurs (20 fois) | 1 accepté, 1 `GAME_FULL`, 20 sur 20 | — |
| Même joueur, 2 parties (20 fois) | refusé par l'index RG1, 20 sur 20 | — |
| Temps de réponse le plus long parmi 8 votes simultanés (50 fois) | médiane 24 ms, maximum 30 ms | — |

**Démonstration à l'oral**, avec deux terminaux `psql` : dans le premier, `BEGIN; SELECT * FROM game WHERE id = 1 FOR UPDATE;`. Dans le second, la même chose : il reste bloqué. `COMMIT` dans le premier, et le second se débloque aussitôt.

**Limite connue** : si une requête `/state` fait passer la phase à la milliseconde où un vote arrive, ce vote peut être refusé alors qu'il était reçu juste à temps. Le joueur reçoit un 409 clair, rien n'est perdu en silence. Le client bloque la saisie avant la fin (R7), ce qui rend ce cas presque impossible.
