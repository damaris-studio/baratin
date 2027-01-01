# A2.1 - Cycle de vie d'une requête (framework PHP)

> **Exigence** : A2 (« schéma du cycle de vie d'une requête : point d'entrée unique → routeur → contrôleur → réponse JSON »). Prépare B1. **Compétence** : A2.1.C3. Ticket [DAM-32](https://linear.app/damaristudio/issue/DAM-32/schematiser-le-cycle-de-vie-dune-requete-php).

![schema-requete-php](images/cycle-de-vie-requete-1.png)

Vert : application. Bleu : framework. Le gestionnaire d'erreurs, en rouge, appartient aussi au framework.

# 1. Le trajet normal

| Étape | Rôle | Appartient à |
| -- | -- | -- |
| `index.php` | Point d'entrée unique (Front Controller) : charge la configuration, prépare le conteneur, crée `Request`, lance le Kernel | Application |
| Kernel | Fait passer la requête par les étapes suivantes | Framework |
| Middlewares globaux | Numéro de suivi, CORS, lecture du JSON | Framework |
| Routeur | Trouve la route à partir de la méthode et de l'adresse | Framework |
| Middlewares de la route | Authentification, limitation du débit, si la route le demande | Framework |
| Contrôleur | Fait vérifier les données par le `Validator`, délègue à un service, renvoie une `Response` | Application (le `Validator` appartient au framework) |
| Response | Code HTTP et corps JSON | Framework |

Le conteneur crée le contrôleur et lui fournit ce que son constructeur demande.

# 2. Le chemin d'une erreur

Une étape qui trouve un problème lance une exception. `ErrorHandler` les attrape toutes et produit le format d'erreur unique (A3.7 §2).

| Origine | Codes |
| -- | -- |
| Middlewares globaux | 400 |
| Routeur | 404 (route inconnue), 405 (mauvaise méthode, en-tête `Allow`) |
| Middlewares de la route | 401, 429 |
| Contrôleur et services | 422, et les erreurs de l'application (403, 404, 409…) |
| Exception imprévue, à n'importe quelle étape | 500 : message général pour le client, détail dans les journaux |

Les en-têtes CORS et le numéro de suivi sont ajoutés aussi aux réponses d'erreur. Sans les en-têtes CORS, le navigateur bloquerait la lecture de l'erreur.

# 3. Choix et alternatives écartées

| Choix | Alternative écartée | Raison |
| -- | -- | -- |
| Un point d'entrée unique | Un fichier PHP par adresse | Une règle de sécurité serait à modifier dans chaque fichier ; un oubli laisse une faille |
| Authentification après le routeur | Authentification avant le routeur | C'est la route qui dit si elle est publique. Avant, la connexion elle-même demanderait un jeton |
| Des middlewares séparés | Tout dans le routeur | Une classe, un seul travail (S de SOLID) |
| Règles dans les services | Règles dans le contrôleur | Une règle utilisée par deux adresses serait écrite deux fois |
| Pas de vue | Une vue HTML | L'API répond seulement en JSON (B1) ; l'affichage est fait par le framework JavaScript |

# 4. Règle d'or

Le schéma ne contient aucun mot du jeu. Le framework ne connaît que des routes, des contrôleurs et des exceptions ; l'application lui fournit les siens.
