# ADR 0005 - Conteneur d'injection de dépendances : résolution automatique par Reflection

* **Statut** : accepté (29/12/2026)
* **Exigences servies** : A2 (ADR obligatoire sur le conteneur), B1 (« conteneur d'injection de dépendances avec résolution automatique des dépendances (API Reflection) »), Q1 (tests du conteneur)
* **Compétence** : A2.1.C1

## Contexte

Une classe a souvent besoin d'autres classes : un contrôleur a besoin d'un service, qui a besoin d'un repository, qui a besoin de la connexion à la base. Si chaque classe fabrique elle-même ce qu'il lui faut avec `new` :

1. quand le constructeur d'un service change, il faut corriger **tous les** `new` de ce service ;
2. on ne peut pas tester un contrôleur sans le vrai service, donc sans la vraie base.

Le sujet impose un conteneur qui utilise l'API Reflection. Il reste à décider **comment il se comporte** et **où s'arrête l'automatique**.

## Décision

**Chaque classe demande ses dépendances dans son constructeur. Le conteneur les fabrique et les fournit.**

### Le trajet, étape par étape

Quand on demande une classe au conteneur :

1. s'il l'a déjà fabriquée, il rend le même objet ;
2. si une liaison existe pour ce nom, il suit la liaison ;
3. sinon, il lit le constructeur de la classe avec `ReflectionClass` ;
4. pour chaque paramètre, il lit le type et recommence à l'étape 1 avec ce type ;
5. il crée l'objet avec les dépendances obtenues et le garde.

L'étape 4 est **récursive** : le conteneur descend jusqu'aux classes qui ne demandent rien, puis remonte.

### Là où Reflection ne suffit pas : les liaisons

| Cas | Pourquoi l'automatique échoue | Ce qu'on écrit |
| -- | -- | -- |
| Le constructeur demande une **interface** | Une interface n'a pas de code : on ne peut pas l'instancier. Plusieurs classes peuvent la remplir, et le conteneur ne peut pas deviner laquelle | Une liaison : interface → classe |
| Le constructeur demande un **texte ou un nombre** (adresse de la base, mot de passe) | Le type `string` ne dit pas quelle valeur mettre | Une fonction qui crée l'objet avec les valeurs du `.env` |

```php
// Interface -> classe concrète
$container->bind(TokenVerifier::class, DatabaseTokenVerifier::class);

// Valeurs de configuration -> fonction de création
$container->bind(PDO::class, fn () => new PDO($config->get('DB_DSN'), /* … */));
```

### Un seul objet par requête

Le conteneur rend **toujours le même objet** pour une même classe, pendant toute la requête HTTP. C'est nécessaire pour la base : une transaction appartient à **une** connexion. Si deux repositories recevaient deux connexions `PDO` différentes, le second écrirait hors de la transaction et du verrou `FOR UPDATE` du premier (A3.6).

Conséquence à respecter : un service ne doit pas garder de données propres à un appel dans ses propriétés.

### Des erreurs claires

Le conteneur lève une exception qui nomme la classe en cause dans trois cas : interface sans liaison, paramètre de type simple sans liaison, et **dépendance circulaire** (A demande B, qui demande A). Sans cette dernière vérification, la récursion ne s'arrêterait jamais.

### Règle d'or

Le conteneur est dans le framework et ne connaît aucune classe du jeu. **Les liaisons sont dans l'application**, dans un seul fichier de configuration. Le framework connaît l'interface, l'application choisit la classe.

## Alternatives écartées

| Option | Pourquoi elle est écartée |
| -- | -- |
| `new` **dans chaque classe** | Les deux problèmes du contexte : corrections partout, et tests impossibles sans la base |
| **Conteneur entièrement manuel** (une fonction écrite pour chaque classe) | Plus simple à coder, mais une ligne à ajouter et à tenir à jour pour chaque classe. Le sujet demande la résolution automatique |
| **Donner le conteneur aux classes** (*service locator* : `$container->get(…)` dans un contrôleur) | On ne voit plus les besoins de la classe dans son constructeur, et elle dépend du conteneur. Seuls le Kernel et le point d'entrée l'appellent |
| **Bibliothèque existante** (PHP-DI, conteneur de Symfony) | Interdite : aucune bibliothèque tierce à l'exécution |

## Conséquences

* **Positives** :
  * ajouter une dépendance = une ligne dans un constructeur ;
  * un test peut fournir un faux service ;
  * principe D de SOLID : le code dépend d'interfaces, pas de classes précises.
* **Négatives** :
  * la création des objets est moins visible : il faut savoir expliquer le trajet ci-dessus ;
  * une liaison oubliée ne se voit qu'à l'exécution, d'où les erreurs claires et les tests ;
  * la lecture des constructeurs a un coût à chaque requête. Il est négligeable : environ 0,002 ms pour trois classes dans notre essai. Aucun cache n'est donc prévu.
* **À tester (Q1)** : classe sans dépendance, dépendances sur plusieurs niveaux, interface liée, interface non liée, type simple sans liaison, dépendance circulaire, même objet rendu deux fois.

## Vérification

Essai du 29/12/2026 avec un conteneur réduit, sur PHP 8.3.6. À refaire sur PHP 8.2 avec le vrai conteneur.

| Essai | Résultat |
| -- | -- |
| Classe qui demande un service et une interface **liée** | Créée, avec la bonne classe concrète |
| Même classe, interface **non liée** | Exception : classe non instanciable |
| Paramètre `string` sans liaison | Exception qui nomme le paramètre |
| A demande B, qui demande A | Exception : `A > B > A` |
| Même service demandé deux fois | Le même objet |

## Sources (veille, consultées le 29/12/2026)

1. [PHP : ReflectionClass::isInstantiable](<https://www.php.net/manual/en/reflectionclass.isinstantiable.php>)
2. [PHP : ReflectionNamedType::isBuiltin](<https://www.php.net/manual/en/reflectionnamedtype.isbuiltin.php>) (reconnaître un type simple)
3. [PSR-11 : interface de conteneur](<https://www.php-fig.org/psr/psr-11/>) (norme de référence ; on ne peut pas installer son paquet, mais on peut reprendre ses noms `get` et `has`)
