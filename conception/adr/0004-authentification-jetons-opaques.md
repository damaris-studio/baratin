# ADR 0004 - Authentification de l'API : jetons opaques stockés en base

* **Statut** : accepté (29/12/2026)
* **Exigences servies** : A2 (ADR obligatoire sur l'authentification de l'API), B1 (middleware d'authentification), « jetons d'authentification à durée limitée »
* **Compétence** : A2.1.C1

## Contexte

L'API ne garde aucune mémoire entre deux requêtes : chaque requête doit donc prouver qui l'envoie. Trois besoins :

1. un jeton volé doit servir **le moins longtemps possible** ;
2. une déconnexion ou un changement de mot de passe doit couper l'accès **tout de suite** ;
3. le joueur ne doit pas ressaisir son mot de passe au milieu d'une partie.

## Décision

**Des jetons opaques**, envoyés dans l'en-tête `Authorization: Bearer <jeton>`. « Opaque » veut dire que le jeton est une suite aléatoire de 256 bits, sans aucune information dedans. Lui seul ne dit rien : le serveur doit le chercher dans la table `auth_token`.

### Deux jetons, parce qu'ils ne courent pas le même risque

|  | Jeton d'accès (`ACCESS`) | Jeton de renouvellement (`REFRESH`) |
| -- | -- | -- |
| Durée | 15 minutes | 7 jours |
| Envoyé | À **chaque** requête | Seulement à `/auth/refresh` |
| Rôle | Prouver l'identité | Obtenir une nouvelle paire de jetons |
| S'il est volé | Utilisable 15 minutes au plus | Ne sert qu'une fois ; sa réutilisation déclenche l'alerte |

Un seul jeton de 7 jours voyagerait à chaque requête : volé, il servirait 7 jours. Un seul jeton de 15 minutes obligerait le joueur à se reconnecter toutes les 15 minutes.

### La base ne garde que l'empreinte

Le jeton brut est envoyé une seule fois au joueur. La base n'enregistre que son empreinte SHA-256 (`token_hash`). Si la base fuit, le voleur n'a que des empreintes : il ne peut pas retrouver les jetons.

À chaque requête, le serveur calcule l'empreinte du jeton reçu et la cherche. Le jeton est valide si `revoked_at IS NULL AND expires_at > now()`.

SHA-256 suffit ici, alors qu'un mot de passe demande `password_hash()` : un mot de passe peut se deviner, pas une suite aléatoire de 256 bits.

### Annuler un jeton et détecter un vol

* `revoked_at` est la date à laquelle le jeton est annulé **avant** son expiration : déconnexion, mot de passe changé, jeton de renouvellement déjà utilisé.
* Un jeton `REFRESH` déjà utilisé qui revient signale une copie. **Tous** les jetons du joueur sont alors révoqués, et la tentative est inscrite dans `security_log`.
* C'est pour cela que les lignes restent 7 jours après leur expiration : un jeton effacé trop tôt serait seulement « inconnu », et le vol passerait inaperçu.

### Où se fait le contrôle

Dans **un middleware, après le routeur** (A2.1). C'est la route qui dit si elle est publique : avant le routeur, même la page de connexion demanderait un jeton.

**Règle d'or** : le middleware appartient au framework et ne connaît qu'une interface, par exemple `TokenVerifier`. La requête SQL sur `auth_token` est dans l'application.

## Alternatives écartées

| Option | Pourquoi elle est écartée |
| -- | -- |
| **JWT** (jeton signé qui contient l'identité et l'expiration) | Le serveur le vérifie sans lire la base. Après une déconnexion, il reste donc valable jusqu'à son expiration. Pour l'annuler, il faut une liste de jetons interdits en base, et on perd son avantage. Sans bibliothèque tierce, il faudrait aussi écrire et défendre la signature |
| **Session PHP** (`$_SESSION`) | Oblige le serveur à garder un état pour chaque joueur. Par défaut, PHP verrouille le fichier de session : les requêtes d'un même joueur passeraient l'une après l'autre |
| **Un seul jeton de longue durée** | Volé, il servirait 7 jours |

## Où le navigateur garde les jetons

* **Jeton d'accès** : dans une variable JavaScript, jamais écrit sur le disque.
* **Jeton de renouvellement** : dans un **cookie** posé par le serveur, `HttpOnly; Secure; SameSite=Strict; Path=/api/v1/auth`.

| Attribut du cookie | Ce qu'il fait |
| -- | -- |
| `HttpOnly` | JavaScript ne peut pas lire le cookie : une faille XSS ne peut pas voler le jeton |
| `Secure` | Le cookie ne part qu'en HTTPS (les navigateurs font en général une exception pour `localhost`, à vérifier sur Safari) |
| `SameSite=Strict` | Le cookie ne part pas quand la requête vient d'un autre site (protection CSRF) |
| `Path=/api/v1/auth` | Le cookie ne part que vers les routes d'authentification, pas vers celles du jeu |

Quand la page est rechargée, la variable est vide : le client appelle `/auth/refresh` au démarrage pour retrouver un jeton d'accès.

**Limite assumée** : une faille XSS ne peut pas voler le jeton, mais elle peut agir à la place du joueur tant que la page est ouverte. L'échappement des données affichées (B3) reste donc indispensable.

Alternatives écartées :

* `sessionStorage` : le contrat ne changeait pas, mais une faille XSS peut lire le jeton, et fermer l'onglet déconnecte.
* `localStorage` : l'OWASP déconseille d'y mettre un identifiant de session, car tout script de la page peut le lire.

## Conséquences

* **Positives** : déconnexion immédiate, vol de jeton de renouvellement détectable, rien d'utilisable dans une fuite de la base, chaque ligne s'explique à l'oral.
* **Négatives** :
  * une lecture de la base à chaque requête, y compris pour `/state` chaque seconde : elle passe par l'index `UNIQUE` de `token_hash` ;
  * **fausse alerte de vol** : si deux renouvellements partent ensemble (deux onglets) ou si la réponse se perd en 3G, le deuxième essai présente un jeton déjà utilisé et le joueur est déconnecté. Le client HTTP ne doit donc lancer qu'un renouvellement à la fois ; en cas de réponse perdue, le joueur se reconnecte.
* **Contrat d'API** : modifié en v0.7.0, `refresh_token` a quitté le corps JSON.
* **À faire** : autoriser les cookies dans CORS, avec une origine précise et jamais `*`.
* **À tester (Q1)** : jeton expiré, jeton révoqué, jeton `REFRESH` utilisé deux fois, jeton `REFRESH` présenté sur une route du jeu.

## Sources (veille, consultées le 29/12/2026)

1. [OWASP : JSON Web Token](<https://cheatsheetseries.owasp.org/cheatsheets/JSON_Web_Token_Cheat_Sheet.html>) (difficulté de la révocation et de la déconnexion)
2. [OWASP : sécurité HTML5](<https://cheatsheetseries.owasp.org/cheatsheets/HTML5_Security_Cheat_Sheet.html>) (stockage dans le navigateur)
3. [RFC 9700 : bonnes pratiques OAuth 2.0](<https://datatracker.ietf.org/doc/rfc9700/>) (rotation des jetons de renouvellement)
