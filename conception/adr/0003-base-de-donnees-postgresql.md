# ADR 0003 - Base de données : PostgreSQL 16

* **Statut** : accepté (29/12/2026)
* **Exigences servies** : stack imposée (« MySQL, MariaDB ou PostgreSQL, choix justifié par un ADR »), A3 (actions concurrentes), B2 (accès aux données)
* **Compétence** : A2.1.C1

## Contexte

Dans Baratin, les joueurs agissent tous en même temps, surtout à la fin du chrono. La base doit garantir que (A3.6) :

1. aucune action n'est perdue ni appliquée deux fois ;
2. aucune action n'est acceptée après la fin de la phase ;
3. un changement de phase ne se produit qu'une seule fois.

Elle doit aussi garantir des règles d'unicité qui ne concernent **que certaines lignes**. Exemple : la table `proposal` contient, pour chaque manche, une seule vraie réponse et un mensonge par joueur.

Le sujet autorise trois bases : MySQL, MariaDB et PostgreSQL.

## Décision

**PostgreSQL 16**, comme service de notre `docker compose`.

### Raison principale : l'index unique partiel

```sql
CREATE UNIQUE INDEX ON proposal (round_id) WHERE is_truth;
```

Cette ligne se lit comme la règle : « une seule vérité par manche ». L'index ne regarde que les lignes où `is_truth` est vrai ; les mensonges ne sont pas concernés. Un simple `UNIQUE (round_id)` n'autoriserait qu'**une seule proposition** par manche : dès la deuxième, l'insertion serait refusée et le jeu serait impossible.

Quatre règles de notre modèle utilisent cet outil (A3.3, A3.4) :

| Règle | Index unique partiel |
| -- | -- |
| Une seule vérité par manche | `proposal (round_id) WHERE is_truth` |
| Un joueur dans une seule partie à la fois (RG1) | `participation (player_id) WHERE left_at IS NULL` |
| Pas de gain en double, sauf « joueur piégé », qui peut se répéter | `award (round_id, player_id, reason) WHERE reason <> 'PLAYER_FOOLED'` |
| Pas de question en double, sauf si l'ancienne est rejetée | `question (round_type_code, lower(prompt)) WHERE status <> 'REJECTED'` |

La règle est tenue par la base, même si le code PHP a un bug ou si deux requêtes arrivent ensemble.

### Raison secondaire : une migration qui échoue s'annule entièrement

PostgreSQL accepte `CREATE TABLE` et `ALTER TABLE` dans une transaction. Si une migration (B2) échoue au milieu, `ROLLBACK` remet la base dans son état de départ. MySQL valide automatiquement la transaction à chaque commande de ce type : une migration ratée peut rester à moitié faite.

## Alternatives écartées

| Critère | PostgreSQL 16 | MySQL 8.4 | MariaDB |
| -- | -- | -- | -- |
| Verrouiller une seule partie (`SELECT … FOR UPDATE`) | Oui | Oui | Oui |
| Index unique partiel (`WHERE`) | **Oui** | Non : la syntaxe n'a pas de `WHERE` | Non : absent de la syntaxe documentée |
| Migration annulable en entier | **Oui** | Non : validation automatique | Non évalué |

**MySQL 8.4** est la rivale la plus sérieuse. Le verrouillage ne la départage pas : elle a aussi `FOR UPDATE`. On pourrait imiter l'index partiel avec un index sur une expression, qui vaut `NULL` pour les mensonges :

```sql
CREATE UNIQUE INDEX proposal_truth_uq ON proposal ((IF(is_truth, round_id, NULL)));
```

MySQL accepte plusieurs `NULL` dans un index unique, donc la règle tiendrait. Mais c'est un détour : il faut connaître cette astuce pour comprendre la règle, et la répéter pour chacune des quatre.

**MariaDB** est écartée pour la même raison.

## Ce qui n'est pas un argument

* `FOR UPDATE` est indispensable au jeu (A3.6), mais les trois bases l'ont.
* **Le numéro de version** (`game.version`) synchronise les clients et protège les commandes de l'hôte, mais c'est une simple colonne, possible partout.

## Conséquences

* **Positives** : les règles d'unicité sont lisibles dans le schéma ; deux requêtes simultanées ne peuvent pas les contourner ; les migrations sont sûres.
* **Négatives** :
  * le SQL utilise des fonctions propres à PostgreSQL (`WHERE` sur un index, `jsonb`, `timestamptz`) : changer de base demanderait de réécrire une partie du schéma ;
  * l'index ne remplace pas le verrou : « un vote par joueur et par manche » (RG4) repose toujours sur `FOR UPDATE` et doit être testée (Q1).
* **À faire** :
  * fixer la version 16 de l'image dans `docker-compose.yml` ([DAM-35](https://linear.app/damaristudio/issue/DAM-35/monter-le-depot-et-docker-compose)) ;
  * activer l'extension PHP `pdo_pgsql` ;
  * entourer chaque migration de `BEGIN` et `COMMIT`.

## Vérification

Essai du 29/12/2026 sur PostgreSQL 16.16, avec une table réduite. À refaire sur la vraie base en B2.

| Essai | Résultat |
| -- | -- |
| Une vérité et trois mensonges dans la même manche | Acceptés |
| Une deuxième vérité dans la même manche | Refusée : `duplicate key value violates unique constraint` |
| Avec un simple `UNIQUE (round_id)`, une vérité puis un mensonge | Le mensonge est refusé |
| Table créée dans une transaction qui échoue, puis `ROLLBACK` | La table n'existe pas |

La version MySQL vient de sa documentation ; elle n'a pas été testée.

## Sources (veille, consultées le 29/12/2026)

1. [PostgreSQL 16 : index partiels](<https://www.postgresql.org/docs/16/indexes-partial.html>)
2. [PostgreSQL : modifications de schéma dans une transaction](<https://wiki.postgresql.org/wiki/Transactional_DDL_in_PostgreSQL:_A_Competitive_Analysis>)
3. [MySQL 8.4 : CREATE INDEX](<https://dev.mysql.com/doc/refman/8.4/en/create-index.html>)
4. [MySQL 8.4 : commandes qui valident la transaction](<https://dev.mysql.com/doc/refman/8.4/en/implicit-commit.html>)
5. [MariaDB : CREATE INDEX](<https://mariadb.com/docs/server/reference/sql-statements/data-definition/create/create-index>)
