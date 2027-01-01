# Baratin

<p align="center">
  <strong>Un jeu de bluff en ligne : celui qui gagne n’est pas celui qui sait tout, mais celui qui ment le mieux.</strong>
</p>

Projet semestriel de l’équipe Damari Studio.

> **État du projet :** en cours de conception. L’environnement de développement est en
> place, le jeu n’est pas encore développé.

## Présentation

Baratin se joue de 3 à 8 joueurs, dans le navigateur, sans rien installer.

Une question obscure s’affiche, par exemple « Que veut dire *callipyge* ? ». Chaque joueur
invente une fausse réponse crédible. Le jeu mélange ces mensonges avec la vraie réponse,
puis chacun vote pour celle qu’il croit vraie. On marque des points en trouvant la vérité
et en piégeant les autres.

Le jeu répond à un besoin simple : jouer entre amis à distance, sans que le plus cultivé
gagne toujours, et sans laisser de côté les joueurs en situation de handicap.

### Déroulement d’une manche

| Phase | Durée par défaut | Ce qui se passe |
| --- | --- | --- |
| Annonce | 5 s | La question et son type s’affichent |
| Écriture | 60 s | Chaque joueur invente un mensonge |
| Vérification | 3 s au plus | La vraie réponse et les mensonges sont mélangés |
| Vote | 30 s | Chaque joueur choisit la réponse qu’il croit vraie |
| Révélation | 10 s | Auteurs, votes et points sont affichés |

Il existe trois types de manches : **définition**, **date** et **citation**.

## Fonctionnalités prévues

- **Comptes** : inscription, connexion, gestion et export de ses données.
- **Parties** : publiques ou privées (code à 6 caractères), salle d’attente, revanche.
- **Jeu en temps réel** : chronomètre géré par le serveur, reprise après une déconnexion.
- **Scores** : points calculés côté serveur, historique et classement général.
- **Chat et modération** : signalement des messages, filtrage des contenus offensants.
- **Accessibilité** : jeu au clavier, annonces pour lecteur d’écran, aucune information
  donnée par la seule couleur.
- **Outils du studio** : ajout et relecture des questions, suivi des signalements.

## Technologies

| Élément | Choix |
| --- | --- |
| Backend | PHP 8.5 (FPM), API JSON sur un framework maison |
| Frontend | Framework JavaScript et framework SASS maison |
| Base de données | PostgreSQL 16 |
| Serveur web | nginx |
| Environnement | Docker Compose |

## Démarrage

### Prérequis

Docker et Docker Compose. Sur macOS et Windows, Docker Desktop doit être lancé.
Le port 8080 doit être libre.

### Installation

À faire une seule fois :

```shell
git clone https://github.com/damaris-studio/baratin.git
cd baratin
cp .env.example .env
```

Remplacez ensuite la valeur de `POSTGRES_PASSWORD` dans `.env`. Ce fichier ne doit jamais
être committé.

| Variable | Rôle |
| --- | --- |
| `POSTGRES_USER` | Utilisateur de la base |
| `POSTGRES_PASSWORD` | Mot de passe de cet utilisateur |
| `POSTGRES_DB` | Nom de la base |

### Lancer le projet

```shell
docker compose up
```

Le backend répond sur <http://localhost:8080>. La page affiche
« Connexion à la base réussie ».

### Services

| Service | Rôle | Accès |
| --- | --- | --- |
| `nginx` | Sert `game/public` et transmet le PHP | <http://localhost:8080> |
| `php` | Exécute le code (PHP-FPM) | réseau Docker seulement |
| `db` | Base PostgreSQL, données dans le volume `db-data` | réseau Docker seulement |

### Commandes utiles

```shell
docker compose ps                  # état des services
docker compose logs -f php         # journaux d’un service
docker compose up --build          # après une modification du Dockerfile
docker compose down                # arrêter
docker compose down -v             # arrêter et EFFACER la base

# ouvrir la base
docker compose exec db sh -c 'psql -U "$POSTGRES_USER" -d "$POSTGRES_DB"'
```

Les identifiants de la base ne sont appliqués qu’à sa création. Après les avoir modifiés
dans `.env`, il faut la recréer avec `docker compose down -v`.

## Arborescence

```text
baratin/
├── frameworks/     Code réutilisable, indépendant du jeu
│   ├── js/
│   ├── php/
│   └── sass/
├── game/           Code du jeu
│   └── public/     Seul dossier servi par nginx
├── demo/           Mini-application de démonstration
├── conception/     Décisions d’architecture (ADR) et schémas
└── conf/           Configuration des services
```

**Règle de dépendance :** `game/` utilise `frameworks/`, jamais l’inverse.

## Documentation

La conception est rédigée dans l’espace Linear de l’équipe. Une copie d’une partie de ces
documents se trouve dans [`conception/`](conception/README.md) :

- [contrat d’API (OpenAPI 3)](conception/openapi.yaml)
- [décisions d’architecture (ADR)](conception/adr/README.md)
- [architecture des frameworks](conception/architecture/README.md)
- [modèle de données](conception/modele-api/README.md)

## Contribuer

Consultez [`CONTRIBUTING.md`](./CONTRIBUTING.md) pour les conventions de commit et les
attentes concernant les pull requests. Le nommage technique est en anglais ; les textes
affichés, la documentation et les commentaires sont en français.

## Assistance et sécurité

Signalez un bug ou proposez une fonctionnalité dans les
[issues GitHub](https://github.com/damaris-studio/baratin/issues). Ne publiez pas de
vulnérabilité de sécurité dans une issue : contactez l’équipe en privé.
