# CinéTech — Atelier TMA (Tierce Maintenance Applicative)

Application Symfony de catalogue de films, reprise en maintenance : correction du module Legacy,
sécurisation de l'administration (v1.0.1) et ajout de la **Watchlist** (v1.1.0).

## Versions

| Version | Contenu |
| :--- | :--- |
| v1.0.1 | Verrouillage `ROLE_ADMIN`, suppression de film en POST + CSRF, contraintes `#[Assert]`, recherche en QueryBuilder (sans N+1), tests du module Legacy |
| v1.1.0 | Watchlist : suivi personnel des films (statut automatique, taux de complétion, notes), anti-IDOR |

## Prérequis

- PHP 8.4 ou plus, extensions `pdo_mysql`, `intl`, `mbstring`, `xml`, `ctype`, `iconv`
- Composer 2
- MySQL 8 (ou MariaDB) démarré sur `127.0.0.1:3306`
- (Windows) Laragon convient : « Démarrer tout » lance MySQL

## Installation

```bash
git clone https://github.com/Overn-clo/Atelier-TMA-Cin-tech-legacy.git
cd Atelier-TMA-Cin-tech-legacy
composer install
```

Créez un fichier `.env.local` (non versionné) pour votre configuration locale :

```dotenv
APP_ENV=dev
APP_SECRET=remplacez-par-une-chaine-aleatoire
DATABASE_URL="mysql://root:@127.0.0.1:3306/cinetech?serverVersion=8.0.30&charset=utf8mb4"
```

Adaptez l'utilisateur, le mot de passe et la version du serveur à votre machine.

## Base de données

```bash
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate -n
php bin/console doctrine:fixtures:load -n
```

## Lancer l'application

```bash
symfony serve
# ou : php -S 127.0.0.1:8000 -t public
```

Puis ouvrir http://127.0.0.1:8000 .

## Comptes de test

Après chargement des fixtures :

| Email | Mot de passe | Rôle |
| :--- | :--- | :--- |
| `admin@cinetech.fr` | `Admin123!` | `ROLE_ADMIN` |
| `user@cinetech.fr` | `User123!` | `ROLE_USER` |

## Routes principales

| Route | Accès | Rôle |
| :--- | :--- | :--- |
| `/catalogue`, `/catalogue/{id}` | Public | Catalogue et fiche film (recherche `?search=`) |
| `/catalogue/{id}/delete` | `ROLE_ADMIN`, POST + CSRF | Supprimer un film |
| `/category/**` | `ROLE_ADMIN` | Gestion des catégories |
| `/watchlist/**` | `ROLE_USER` (propriétaire uniquement) | Watchlist personnelle |
| `/legacy/rapport` | Public | Rapport du module Legacy |

## Tests

La base de test est créée à part (suffixe `_test`) :

```bash
php bin/console doctrine:database:create --env=test --if-not-exists
php bin/console doctrine:migrations:migrate --env=test -n
php bin/phpunit
```

## Sécurité (vérifications OWASP)

- **XSS** : Twig échappe les sorties par défaut ; aucune utilisation de `|raw`. Test : `WatchlistControllerTest::testNoteIsEscapedAgainstXss`.
- **CSRF** : toute suppression se fait en POST avec jeton ; un GET renvoie HTTP 405.
- **Contrôle d'accès** : `#[IsGranted('ROLE_ADMIN')]` sur l'administration, `ROLE_USER` sur la Watchlist ; HTTP 403 sinon.
- **Anti-IDOR** : un utilisateur ne peut ni modifier ni supprimer l'élément d'un autre en changeant l'identifiant dans l'URL (HTTP 403).
- **Dépendances** : `composer audit`.

## Workflow Git

Gitflow : branches `feature/*` et `fix/*` vers `develop` par pull request (avec `Closes #N`), relecture par le coéquipier, puis fusion de `develop` vers `main` et étiquette SemVer (`v1.0.1`, `v1.1.0`).
