# A3.1 - Modèle conceptuel (MCD)

> [!NOTE]
> **MCD Merise en anglais (19/12/2026, mis à jour le 25/12/2026, [DAM-28](https://linear.app/damaristudio/issue/DAM-28/finir-le-mcd-en-anglais) et [DAM-29](https://linear.app/damaristudio/issue/DAM-29/ecrire-le-mld-en-3fn-et-le-dictionnaire-des-donnees))** : 11 entités, 19 associations, noms conformes à l'ADR 0001. L'ancien diagramme en français reste consultable dans l'historique de la page.
>
> Écarts avec l'ancienne version : le signalement d'un message est une association `REPORT` (joueur ↔ message), et la décision du modérateur est portée par l'association `MODERATE` sur le message (0,1 côté `MESSAGE`). Le 20/12, ajout de l'association `REPORT_QUESTION` (US25), de l'attribut `GAME.understaffed_since` et de la règle RG6. Le 25/12 (revue du dictionnaire A3.3), ajout de `PLAYER.terms_accepted_at` (preuve d'acceptation des conditions) et `PLAYER.api_key_hash` (clé des modérateurs), et `QUESTION.is_validated` remplacé par `status` et `reviewed_at`.

![MCD global](images/a3-1-mcd-1.png)

**Règles de gestion** (non exprimables par les cardinalités, garanties au MLD par des contraintes ou par le code) :

* RG1 : une seule partie en cours par joueur.
* RG2 : l'hôte est obligatoirement un participant de la partie.
* RG3 : un joueur écrit au plus un mensonge par manche.
* RG4 : un joueur vote au plus une fois par manche.
* RG5 : un joueur ne peut pas voter pour son propre mensonge.
* RG6 : au 3e signalement reçu depuis la dernière relecture, la question est retirée du tirage et repasse à relire (`status = 'PENDING_REVIEW'`).

>>> Annexe : vues du MCD par cas d'usage

**1. S'inscrire, se connecter, choisir un avatar**

![Cas 1](images/a3-1-mcd-2.png)

**2. Créer une partie publique ou privée**

![Cas 2](images/a3-1-mcd-3.png)

**3. Rejoindre par code, se dire prêt, transférer le rôle d'hôte**

![Cas 3](images/a3-1-mcd-4.png)

**4. Jouer une manche**

![Cas 4](images/a3-1-mcd-5.png)

**5. Discuter dans le chat, signaler un message, modération, contester une question**

![Cas 5](images/a3-1-mcd-6.png)

**6. Historique, classement, revanche**

![Cas 6](images/a3-1-mcd-7.png)

>>>

**Justification fonctionnelle des relations clés**

| Relation | Cardinalités | Pourquoi |
| -- | -- | -- |
| PLAYER — GAME via **PARTICIPATE** | 0,N / 1,N, porteuse de données (`status`, `is_ready`, `joined_at`…) | Un joueur joue de nombreuses parties ; une partie réunit 3 à 8 joueurs. `joined_at` sert au transfert du rôle d'hôte. |
| GAME — ROUND (**CONTAIN**) | 0,N / 1,1 | Une manche n'existe pas hors d'une partie (suppression en cascade). |
| QUESTION — ROUND (**ASK**) | 0,N / 1,1 | Une question de la banque peut resservir dans d'autres parties, jamais deux fois dans la même (`UNIQUE (game_id, question_id)`). |
| ROUND — PROPOSAL (**INCLUDE**) | 1,N / 1,1 | La vérité et les mensonges sont **une seule entité** (`is_truth`) : le vote peut pointer vers n'importe laquelle sans connaître sa nature. |
| PROPOSAL — VOTE (**TARGET**) | 0,N / 1,1 | Le vote référence une proposition ; le piège se déduit de l'auteur de la proposition. |
| VOTE — AWARD (**PRODUCE**) | 0,1 / 0,1 | Chaque point « joueur piégé » est tracé jusqu'au vote qui l'a produit (`award.vote_id`) : l'arbitrage reste vérifiable. |
| GAME — GAME (**REMATCH_OF**) | 0,1 / 0,1 | Une partie a au plus une revanche (`UNIQUE (rematch_of_id)`). |
