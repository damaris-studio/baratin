# ADR 0001 - Langue du nommage technique : anglais

* **Statut** : accepté (12/12/2026)
* **Décideuse** : équipe Damari Studio
* **Exigences servies** : A3 (modèle de données, contrat d'API), A2 (choix d'architecture tracés) — compétence A2.1.C1
* **Remplace** : la « règle de nommage » du dictionnaire des données A3 (jeu en français, frameworks et URL en anglais)

## Contexte

Jusqu'ici, le nommage mélangeait deux langues :

* les URL de l'API et le code des frameworks étaient en anglais (`/games`, `/rounds`, `Router`, `Container`) ;
* les tables, les colonnes, les champs JSON et les valeurs d'enum étaient en français (`joueur.pseudo`, `mot_de_passe`, `EN_ATTENTE`, rôle `JOUEUR`).

Une même donnée changeait donc de langue en traversant les couches : `GET /games/{partieId}` renvoyait `{ "statut": "EN_COURS" }`. En refaisant le MCD, l'équipe a choisi une base en anglais. Il fallait décider si le contrat d'API suivait.

## Décision

**Toute la nomenclature technique est en anglais**, de la même façon dans toutes les couches :

| Couche | Exemple |
| -- | -- |
| MCD / MLD / SQL | `player (player_id, username, password_hash, role, …)`, `game (game_id, code, visibility, status, max_players, …)` |
| Contrat d'API | schémas `GameState`, `RegisterRequest` ; champs `username`, `is_host`, `max_players` ; paramètre `{gameId}` |
| Valeurs d'enum | rôle `PLAYER / MODERATOR / ADMIN`, statut `WAITING / IN_PROGRESS / FINISHED …` |
| Code PHP / JS | classes, méthodes, variables |

Règles : `snake_case` pour les colonnes et les champs JSON, `PascalCase` pour les schémas, `camelCase` pour les paramètres de chemin, `UPPER_SNAKE_CASE` pour les valeurs d'enum et les codes d'erreur.

**Ce qui reste en français** : tout ce que lit un joueur ou le jury. Le champ `message` des erreurs, les textes de l'interface, les descriptions du contrat OpenAPI, la documentation et les commentaires.

## Alternative écartée : base en anglais, API en français

On aurait pu garder le contrat actuel (`pseudo`, `mot_de_passe`, `EN_ATTENTE`) et traduire dans le PHP. Écartée parce que :

1. **Une table de correspondance de plus à écrire, tester et défendre.** Chaque contrôleur devrait convertir `username` ↔ `pseudo` et `IN_PROGRESS` ↔ `EN_COURS`, dans les deux sens. Une valeur oubliée renvoie une donnée fausse sans erreur visible.
2. **Le PHP serait plus difficile à lire.** Les rangées SQL et les objets JSON n'auraient pas les mêmes clés, donc pas d'hydratation directe ni de `json_encode` d'un tableau issu de la base.
3. **L'oral est plus difficile.** Le jury suit une donnée du MCD jusqu'à la réponse HTTP. Avec un seul nom de bout en bout, le chemin s'explique en une phrase.
4. **La cohérence avec le reste.** Les URL, les codes d'erreur (`PHASE_CLOSED`, `SELF_VOTE`) et les types d'événements (`PHASE_CHANGED`) étaient déjà en anglais, comme le code des frameworks.

Autre option écartée : **tout en français** (base et API). Elle contredit le choix du MCD et garde le mélange avec les URL et les codes d'erreur, qui sont en anglais par convention REST.

## Conséquences

* **Positives** : un seul nom par donnée de la base jusqu'au client ; aucun code de traduction ; les sérialiseurs restent génériques, ce qui aide aussi la règle d'or (les frameworks ignorent le jeu).
* **Négatives** : le contrat change de façon incompatible (version 0.2.0 → 0.3.0). Aucun code ne l'utilise encore, donc le coût est nul aujourd'hui, mais il serait élevé après J4.
* **À faire** : mettre à jour A3 (MCD, MLD, dictionnaire, exemples JSON) et sa copie Notion ; écrire `schema.sql` directement en anglais ; vérifier les maquettes (A4) qui citent des noms de champs.
* **Point de vigilance** : ne pas traduire les textes affichés. Un message d'erreur en anglais serait une régression pour l'accessibilité (langue de la page).

## Annexe : correspondance des principaux noms

| Avant (FR) | Après (EN) |
| -- | -- |
| `pseudo`, `mot_de_passe`, `consentement_cgu`, `identifiant` | `username`, `password`, `terms_accepted`, `login` |
| `statut`, `visibilite`, `code_invitation`, `nb_joueurs_max`, `nb_manches` | `status`, `visibility`, `code`, `max_players`, `round_count` |
| `duree_ecriture_s`, `duree_vote_s` | `writing_duration_s`, `voting_duration_s` |
| `est_hote`, `est_pret`, `a_agi`, `est_la_mienne` | `is_host`, `is_ready`, `has_acted`, `is_mine` |
| `numero`, `enonce`, `phase_fin`, `lettre`, `texte`, `bonne_reponse` | `number`, `prompt`, `phase_ends_at`, `letter`, `text`, `correct_answer` |
| `revelation`, `bonne_lettre`, `auteurs`, `gains`, `motif` | `reveal`, `correct_letter`, `authors`, `awards`, `reason` |
| `cree_le`, `recue_le`, `envoye_le`, `terminee_le` | `created_at`, `received_at`, `sent_at`, `finished_at` |
| `victoires`, `taux_victoire`, `verites_trouvees`, `joueurs_pieges` | `wins`, `win_rate`, `correct_guesses`, `players_fooled` |
| `{partieId}`, `{numero}`, `{joueurId}`, `par_page`, `tri` | `{gameId}`, `{roundNumber}`, `{playerId}`, `per_page`, `sort` |
| `EtatPartie`, `MancheCourante`, `OptionVote`, `Erreur` | `GameState`, `CurrentRound`, `VoteOption`, `Error` |
| Rôle `JOUEUR / MODERATEUR / ADMIN` | `PLAYER / MODERATOR / ADMIN` |
| Partie `EN_ATTENTE / EN_COURS / TERMINEE / ANNULEE / ABANDONNEE` | `WAITING / IN_PROGRESS / FINISHED / CANCELLED / ABANDONED` |
| Participation `PRESENT / DECONNECTE / PARTI / ABANDON / EXCLU` | `PRESENT / DISCONNECTED / LEFT / FORFEITED / KICKED` |
| Phase `ANNONCE / ECRITURE / VERIFICATION / VOTE / REVELATION / FINIE / ANNULEE` | `ANNOUNCE / WRITING / CHECKING / VOTING / REVEAL / DONE / CANCELLED` |
| Type de manche `DEFINITION / DATE / CITATION` | `DEFINITION / DATE / QUOTE` |
| Gain `VERITE_TROUVEE / JOUEUR_PIEGE / BONUS_VOTE_RAPIDE / BONUS_ECRITURE_RAPIDE` | `CORRECT_GUESS / PLAYER_FOOLED / FAST_VOTE_BONUS / FAST_WRITING_BONUS` |
| Code d'erreur `PSEUDO_TAKEN` | `USERNAME_TAKEN` |

`VERITE_TROUVEE` devient `CORRECT_GUESS` et non `TRUTH_FOUND`, parce que `TRUTH_FOUND` est déjà un code d'erreur (« ton mensonge est la vraie réponse »). Deux sens pour un même nom seraient une source de bugs.
