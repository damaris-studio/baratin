# A2.3 - Diagramme de classes (framework PHP)

> **Exigence** : A2 (« diagramme de classes UML d'au moins 15 classes et interfaces »). Prépare B1 et B2. **Compétence** : A2.1.C3. Ticket [DAM-33](<https://linear.app/damaristudio/issue/DAM-33/dessiner-le-diagramme-uml-du-framework-php>).

![Diagramme de classes du framework PHP](images/diagramme-de-classes-1.png)

Le diagramme contient **34 classes et interfaces**, toutes dans le framework. Le schéma de cycle de vie (A2.1) montre l'ordre des étapes ; celui-ci montre qui dépend de qui.

# 1. Lire les flèches

| Dans le code | Trait | Pointe | Exemple |
| -- | -- | -- | -- |
| `extends` une classe | Plein | Triangle vide | `NotFoundException` → `HttpException` |
| `implements` une interface | Pointillés | Triangle vide | `CorsMiddleware` → `MiddlewareInterface` |
| Gardé dans une variable | Plein | Flèche simple | `Kernel` → `Router` |
| Seulement dans une méthode | Pointillés | Flèche simple | `Router` → `Request` |

`-` : privé. `#` : protégé (classes enfants). `+` : public. Nom en italique : classe abstraite.

# 2. Les classes

| Groupe | Classes et interfaces | Nombre |
| -- | -- | -- |
| Trajet HTTP | `Kernel`, `Request`, `Response`, `Router`, `Route`, `AbstractController` | 6 |
| Middlewares | `MiddlewareInterface`, `RequestIdMiddleware`, `CorsMiddleware`, `JsonBodyMiddleware`, `AuthMiddleware`, `RateLimitMiddleware`, `TokenVerifier` | 7 |
| Conteneur | `Container` | 1 |
| Erreurs | `ErrorHandler`, `HttpException`, `BadRequestException`, `UnauthorizedException`, `NotFoundException`, `MethodNotAllowedException`, `ValidationException`, `TooManyRequestsException` | 8 |
| Validation | `Validator`, `RuleInterface`, `RequiredRule`, `EmailRule`, `LengthRule` | 5 |
| Données | `Database`, `QueryBuilder`, `AbstractRepository` | 3 |
| Ligne de commande | `Console`, `CommandInterface`, `MigrateCommand`, `RouteListCommand` | 4 |

# 3. Les patrons de conception

| Patron | Où | À quoi il sert |
| -- | -- | -- |
| Front Controller | `Kernel`, lancé par `index.php` | Toutes les requêtes passent par la même porte |
| Factory | `Container` | Il fabrique les objets à la place des classes qui les utilisent |
| Strategy | `RuleInterface` et ses règles | On ajoute une règle sans modifier `Validator` |
| Repository | `AbstractRepository` | Le SQL reste à un seul endroit |

# 4. Choix et alternatives écartées

| Choix | Alternative écartée | Raison |
| -- | -- | -- |
| Interface pour les middlewares | Classe abstraite | Ils n'ont aucun code en commun, seulement la même méthode |
| Classe abstraite pour les contrôleurs | Interface | Ils partagent du code : la création de la réponse JSON |
| Le routeur trouve la route, le conteneur crée le contrôleur | Le routeur fait tout | Une classe, un seul travail (S de SOLID) |
| Middlewares lancés par une boucle | Chaîne avec `callable $next` | Plus simple à lire. Limite : un middleware ne peut pas modifier la réponse après le contrôleur |
| `AuthMiddleware` dépend de l'interface `TokenVerifier` | Requête SQL dans le middleware | Le framework ne connaît pas la base de l'application (D de SOLID) |

# 5. Règle d'or

Aucune classe du diagramme ne connaît le jeu. L'application ajoute les siennes sans modifier le framework :

* ses contrôleurs héritent de `AbstractController`, ses repositories de `AbstractRepository` ;
* ses erreurs (403, 409…) héritent de `HttpException` ;
* sa commande de données de démonstration implémente `CommandInterface` ;
* sa classe de vérification des jetons implémente `TokenVerifier`.

# 6. Limites

Le framework n'est pas encore codé : le diagramme sera à comparer avec le vrai code. Trois règles de validation sont dessinées, le code devra en avoir au moins 8 (B1). La lecture du `.env` n'est pas dessinée. Pour garder le diagramme lisible, certaines flèches « utilise » ne sont pas tracées, par exemple celles des middlewares vers `Request` et `Response`.
