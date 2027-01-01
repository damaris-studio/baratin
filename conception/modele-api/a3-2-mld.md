# A3.2 - Modèle logique (MLD) et 3FN

Notation : <u>clé primaire</u> soulignée, `#` clé étrangère. Noms conformes à l'ADR 0001. MLD validé le 20/12/2026, mis à jour le 25/12/2026 après la revue du dictionnaire ([DAM-29](https://linear.app/damaristudio/issue/DAM-29/ecrire-le-mld-en-3fn-et-le-dictionnaire-des-donnees)) : `player.terms_accepted_at`, `player.api_key_hash`, `question.status` (au lieu de `is_validated`) et `question.reviewed_at`.

![MLD](images/a3-2-mld-1.png)

# Tables issues des entités du MCD (11)

* **avatar** (**id**, label, file_path, is_active)
* **player** (**id**, username, email, password_hash, #avatar_id, role, api_key_hash, created_at, terms_accepted_at, last_login_at, anonymized_at)
* **auth_token** (**id**, #player_id, token_hash, type, created_at, expires_at, revoked_at)
* **round_type** (**code**, label, instructions)
* **question** (**id**, #round_type_code, prompt, correct_answer, source, status, reviewed_at, created_at)
* **game** (**id**, #host_id, #rematch_of_id, code, visibility, status, max_players, round_count, writing_duration_s, voting_duration_s, version, understaffed_since, created_at, started_at, finished_at)
* **round** (**id**, #game_id, #question_id, number, phase, phase_started_at, phase_ends_at, writing_ends_at, voting_ends_at)
* **proposal** (**id**, #round_id, #author_id, text, letter, is_truth, moderation_status, received_at)
* **vote** (**id**, #voter_id, #proposal_id, voted_at)
* **award** (**id**, #round_id, #player_id, #vote_id, reason, points)
* **message** (**id**, #game_id, #author_id, #moderated_by, content, status, sent_at, decision, decided_at)

# Tables issues des associations N:N (3)

* **participation** (<u>#game_id</u>, <u>#player_id</u>, status, is_ready, joined_at, last_seen_at, left_at)
* **report** (<u>#reporter_id</u>, <u>#message_id</u>, reason, created_at)
* **report_question** (<u>#question_id</u>, <u>#reporter_id</u>, reason, created_at)

# Tables techniques, hors MCD (3)

Elles ne décrivent pas le jeu : ce sont des traces de l'activité du système, sans règle de gestion métier.

* **game_event** (<u>#game_id</u>, <u>version</u>, type, payload, created_at) : fil des changements d'état, pour la synchronisation et le rattrapage après une coupure (A2, B4).
* **security_log** (**id**, #player_id, #game_id, action, error_code, ip_hash, created_at) : actions refusées et journalisées (B4).
* **ai_call** (**id**, model, input_tokens, output_tokens, estimated_cost, duration_ms, result, fallback_used, created_at) : coût et volume des appels à l'IA (B8). Aucune clé étrangère : minimisation RGPD.

**Total : 17 tables** (minimum demandé : 8).

# Passage MCD → MLD

| Cas (cardinalités max) | Règle | Associations |
| -- | -- | -- |
| 1 / N | Clé étrangère du côté 1 ; `NOT NULL` si min = 1 | CHOOSE, OWN, CATEGORIZE, HOSTS, CONTAIN, ASK, INCLUDE, WRITE (NULL), CAST, TARGET, GRANT, EARN, POST, SEND, MODERATE (NULL, avec `decision` et `decided_at`) |
| 0,1 / 0,1 | Clé étrangère d'un seul côté + `UNIQUE` | REMATCH_OF → `game.rematch_of_id` ; PRODUCE → `award.vote_id` |
| N / N | Table de liaison, clé primaire = couple de clés étrangères | PARTICIPATE, REPORT, REPORT_QUESTION |

Choix justifiés :

* **PRODUCE →** `award.vote_id` et non `vote.award_id` : le vote est créé avant le gain. Une clé étrangère ne peut pointer que vers une ligne existante ; l'inverse imposerait un `UPDATE` du vote après coup et une colonne vide pour la plupart des votes.
* **Clés nommées d'après le rôle** quand une table pointe plusieurs fois vers `player` ou que le rôle n'est pas évident : `host_id`, `author_id`, `moderated_by`, `voter_id`, `reporter_id`.
* `vote` **ne contient pas** `round_id` : la manche se retrouve par la proposition. RG4 (un vote par joueur et par manche) est garantie par le verrou `SELECT … FOR UPDATE` sur la partie (A3.6), qui sérialise la vérification. Alternative écartée : recopier `round_id` pour poser `UNIQUE (round_id, voter_id)`, au prix d'une redondance hors 3FN.
* **Pas de table** `idempotency_key` : les routes concernées sont déjà protégées contre les doublons (RG1, RG3, RG4) ; un renvoi reçoit un 409 que le client interprète.

# Vérification de la 3e forme normale

* **1FN** : tous les attributs sont atomiques. Pas de liste de joueurs dans `game` : c'est la table `participation`. `game_event.payload` (jsonb) est une charge utile opaque, jamais filtrée ni jointe.
* **2FN** : les tables à clé composite (`participation`, `report`, `report_question`, `game_event`) n'ont aucun attribut qui dépend d'une partie seulement de la clé. Ex. `is_ready` dépend du couple (partie, joueur).
* **3FN** : aucune dépendance transitive.
  * Le **score** n'est stocké nulle part : il est sommé depuis `award`. Le rang et le classement général sont calculés (vues).
  * La **vraie réponse** n'est pas recopiée dans `proposal` : une proposition `is_truth` n'a ni texte ni auteur ; son texte vient de `round → question`.
  * La **consigne** dépend du type de manche, pas de la question : elle est dans `round_type`.
  * L'**hôte** est `game.host_id` et non un booléen dans `participation` : un seul hôte par construction.
  * La **décision de modération** est portée une fois par message, pas recopiée sur chaque signalement.
* **Évolutivité** : un 4e type de manche = une ligne dans `round_type`. Un nouveau barème ne réécrit pas l'historique, puisque les points attribués sont des faits enregistrés.
