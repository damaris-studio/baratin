# ADR 0002 - Plateforme no code : n8n dans notre Docker

* **Statut** : accepté (26/12/2026)
* **Exigences servies** : A2 (choix de la plateforme no code tracé), B7 (grille d'au moins 5 critères sur au moins 2 plateformes)
* **Compétences** : A2.2.C2, A2.3.C2, A2.5.C1

## Contexte

Le studio a besoin de quatre choses, sans les coder dans le jeu :

1. **Modérer** les messages signalés (US15).
2. **Ajouter et relire** les questions (US24).
3. **Automatisation 1** : prévenir un modérateur quand un message est masqué.
4. **Automatisation 2** : envoyer chaque lundi le récapitulatif des questions contestées et des mensonges « à relire » (US26).

Trois contraintes :

* la plateforme parle au jeu **seulement** par l'API et les webhooks (sujet) ;
* elle doit être gratuite ;
* le jeu tourne en local, avec Docker Compose, sans hébergeur (A3.5 §4).

## Comparaison

Note de 0 (absent) à 3 (très bien), multipliée par le poids.

| Critère | Poids | n8n (installé chez nous) | Note | Make (en ligne, offre gratuite) | Note |
| -- | -- | -- | -- | -- | -- |
| **Fonctionnalités** | 3 | Formulaires, webhooks, tâches planifiées. Nombre de scénarios non limité | 3 | [2 scénarios actifs au maximum](<https://make.com/en/help/general/pricing-parameters>) : nos 2 automatisations prennent toute la place, sans les outils de modération et de questions | 1 |
| **Intégration par API** | 3 | Dans le même Docker : il joint l'API directement | 3 | Il faudrait ouvrir notre API locale sur internet | 1 |
| **Coût** | 3 | [Gratuit](<https://docs.n8n.io/deploy/host-n8n/community-edition-features/>) en édition Community | 3 | [1 000 crédits par mois](<https://make.com/en/help/general/pricing-parameters>), puis payant | 2 |
| **Données personnelles** | 2 | Rien ne sort : ce n'est pas un tiers | 3 | Les pseudos et les messages signalés partent chez un tiers de plus | 1 |
| **Accessibilité** | 2 | Aucune déclaration de conformité trouvée | 1 | Aucune déclaration de conformité trouvée | 1 |
| **Impact environnemental** | 1 | Pas de transfert vers internet, mais un conteneur de plus qui tourne | 2 | Serveurs partagés, mais échanges réseau à chaque appel | 2 |
| **Total sur 42** |  |  | **37** |  | **18** |

## Décision

**n8n, édition Community, comme service de notre** `docker compose`**.**

La raison principale : Make est limité à 2 scénarios actifs et ne peut pas joindre une API locale. Même en mettant le même poids à tous les critères, n8n reste devant (15 contre 8).

## Comment on l'utilise

| Besoin | Déclencheur | Condition | Action |
| -- | -- | -- | -- |
| Automatisation 1 | Webhook `message.reported` | Signature valide **et** message encore à traiter | E-mail au modérateur, avec un lien vers l'outil |
| Automatisation 2 | Chaque lundi | Au moins un élément à traiter | E-mail récapitulatif |
| Outil de modération | Formulaire | Modérateur connecté | `POST /admin/messages/{id}/decision` |
| Outil de questions | Formulaire | Administrateur connecté | `POST /admin/questions`, puis `/decision` |

Les e-mails partent vers Mailpit, dans notre Docker : aucun service tiers. Le masquage d'un message reste fait par le PHP : si n8n est arrêté, les joueurs sont quand même protégés.

**Sécurité** : webhooks signés (HMAC-SHA256 et horodatage), clé `X-Api-Key` à portée limitée, [connexion n8n obligatoire](<https://docs.n8n.io/integrations/builtin/core-nodes/n8n-nodes-base.formtrigger.md>) sur les formulaires.

**Sobriété** : l'automatisation 1 part d'un événement, pas d'une interrogation répétée. L'automatisation 2 n'envoie rien s'il n'y a rien à traiter.

## Conséquences

* **Positives** : gratuit, une seule commande pour tout lancer, aucune donnée de plus chez un tiers.
* **Négatives** :
  * un conteneur de plus à maintenir et à mettre à jour ;
  * l'édition gratuite [ne partage ni les scénarios ni les clés](<https://docs.n8n.io/deploy/host-n8n/community-edition-features/>) : chaque modérateur a donc sa copie du scénario avec sa propre clé, sinon on ne saurait plus qui a décidé ;
  * l'accessibilité n'est garantie par aucun document : il faut tester les formulaires au clavier et avec VoiceOver.
* **À faire (B7)** :
  * exporter les scénarios en JSON dans le dépôt, **sans aucune clé** ;
  * fixer la version de n8n dans `docker-compose.yml` ;
  * tester la vérification de la signature sur le corps brut du webhook ;
  * écrire la note d'amélioration (avant : lecture à la main de la base).

## Quand revoir ce choix

Si le jeu est mis en ligne avec plusieurs modérateurs, l'absence de partage deviendra gênante. Il faudra alors comparer l'offre payante de n8n et un outil dédié.

## Sources (veille, consultées le 25/12/2026)

1. [n8n : fonctionnalités de l'édition Community](<https://docs.n8n.io/deploy/host-n8n/community-edition-features/>)
2. [n8n : formulaires et authentification](<https://docs.n8n.io/integrations/builtin/core-nodes/n8n-nodes-base.formtrigger.md>)
3. [n8n : conservation des exécutions](<https://docs.n8n.io/deploy/host-n8n/configure-n8n/scaling/manage-execution-data>)
4. [Make : limites de chaque offre](<https://make.com/en/help/general/pricing-parameters>)
