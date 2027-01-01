# A3 - Modèle de données et contrat d'API

> [!IMPORTANT]
> **Revue du 11/12/2026, corrections intégrées dans ce document** : 
>
> (1) le vote se fait par la lettre, l'identifiant `proposition.id` n'est jamais exposé (R1) ; 
>
> (2) un joueur n'a qu'une partie active, garanti par la base ; 
>
> (3) anonymisation du compte compatible avec les contraintes ; 
>
> (4) heures de fin de l'écriture et du vote figées dans `manche` ; 
>
> (5) 3 tables ajoutées (`appel_ia`, `signalement_question`, `cle_idempotence`) et une colonne `statut_moderation` ; 
>
> (6) section Index ; 
>
> (7) table renommée pour être lisible : `gain_points` → `gain`. États alignés sur A1.4 (version du 11/12).

> [!NOTE]
> **SGBD : PostgreSQL 16** (à tracer dans l'ADR A2) : `SELECT … FOR UPDATE`, index uniques partiels (`WHERE nature = 'MENSONGE'`), index sur expression (doublons normalisés), `CHECK` complets, types `ENUM`, `citext`, `jsonb` pour le journal d'événements. **18 tables en 3FN**, aucun total stocké : tous les cumuls (scores, classement) sont des **vues**. Sources dans le dépôt : `conception/schema.sql` (MLD physique) et `conception/openapi.yaml` (contrat OpenAPI 3.0.3, 35 opérations).

Source : [Notion — A3](<https://app.notion.com/p/4290ff68d41c817c8df3c393abfaea77>)

# Sommaire

Le dossier A3 est découpé en pages (19/12/2026), comme A1. Le contenu a été déplacé tel quel.

| Page | Contenu | État |
| -- | -- | -- |
| [A3.1 - Modèle conceptuel (MCD)](a3-1-mcd.md) | MCD Merise en anglais, règles de gestion RG1 à RG5, vues par cas d'usage | À jour ([DAM-28](https://linear.app/damaristudio/issue/DAM-28/finir-le-mcd-en-anglais)) |
| [A3.2 - Modèle logique (MLD) et 3FN](a3-2-mld.md) | 18 tables, vérification 1FN / 2FN / 3FN | À traduire ([DAM-29](https://linear.app/damaristudio/issue/DAM-29/ecrire-le-mld-en-3fn-et-le-dictionnaire-des-donnees)) |
| [A3.3 - Dictionnaire des données](a3-3-dictionnaire-des-donnees.md) | Types, contraintes, valeurs par défaut, validation | À traduire ([DAM-29](https://linear.app/damaristudio/issue/DAM-29/ecrire-le-mld-en-3fn-et-le-dictionnaire-des-donnees)) |
| [A3.4 - Index](a3-4-index.md) | Index justifiés par les requêtes (B2) | À traduire |
| [A3.5 - Registre des données personnelles (RGPD)](<https://linear.app/damaristudio/document/a35-registre-des-donnees-personnelles-rgpd-0be321ab7076>) | Finalités, durées, destinataires, services tiers | À traduire (noms de champs) |
| [A3.6 - Gestion des actions concurrentes](a3-6-actions-concurrentes.md) | Verrou pessimiste, version, idempotence, alternatives écartées | À traduire (SQL d'exemple) |
| [A3.7 - Contrat d'API (OpenAPI 3)](<https://linear.app/damaristudio/document/a37-contrat-dapi-openapi-3-b7dc610c9f89>) | 35 opérations, format d'erreur, codes HTTP, exemple d'état | À jour (v0.3.0) |
